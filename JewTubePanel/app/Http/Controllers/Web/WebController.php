<?php

namespace App\Http\Controllers\Web;

use App\Models\PlatformUser;
use App\Services\Api\EpisodeService;
use App\Services\Api\CategoryService;
use App\Services\Api\CourseService;
use App\Services\AuthService;
use App\Services\Web\WebService;
use App\Services\Api\S3Service;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class WebController
{
    protected $authService;
    protected $webService;
    protected $coursesService;
    protected $categoryService;
    protected $episodeService;
    protected $s3Service;

    public function __construct(
        AuthService $authService,
        WebService $webService,
        CourseService $coursesService,
        CategoryService $categoryService,
        EpisodeService $episodeService,
        S3Service $s3Service,
    ) {
        $this->authService = $authService;
        $this->webService = $webService;
        $this->coursesService = $coursesService;
        $this->categoryService = $categoryService;
        $this->episodeService = $episodeService;
        $this->s3Service = $s3Service;
    }

    public function index(Request $request)
    {
        // Verificar si no está autenticado (using 'admin' guard to match AdminAuthController)
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        // Get only the data needed for statistics (without loading all episodes)
        $allCourses = $this->coursesService->getAllCoursesWithoutEpisodes();
        $allCategories = $this->categoryService->getAllCategories();

        // Calculate statistics - Now using MySQL instead of Firebase
        $totalUsers = PlatformUser::count();
        $displayUsers = $totalUsers;
        $totalCourses = $allCourses->count();
        $totalCategories = $allCategories->count();

        // Calculate total episodes efficiently using SQL count
        $totalEpisodes = \App\Models\Episode::count();

        // Get purchase data from SQL database
        // Note: Purchase data is stored in SQL (normal_user_course pivot table) even though main user data is in Firebase
        $purchases = \DB::table("normal_user_course")
            ->join(
                "normal_users",
                "normal_user_course.normal_user_id",
                "=",
                "normal_users.id",
            )
            ->join("courses", "normal_user_course.course_id", "=", "courses.id")
            ->select(
                "normal_users.email as user_email",
                "courses.id as course_id",
                "courses.title as course_title",
                "courses.price as course_price",
                "normal_user_course.purchase_date",
            )
            ->get();

        $totalEarnings = 0;
        $recentActivity = [];
        $monthlyEarnings = [];
        $topCourses = [];
        $courseStats = [];

        // Process purchase data
        foreach ($purchases as $purchase) {
            // Calculate total earnings
            $totalEarnings += $purchase->course_price;

            // Track course purchases for statistics
            if (!isset($courseStats[$purchase->course_id])) {
                $courseStats[$purchase->course_id] = [
                    "title" => $purchase->course_title,
                    "purchases" => 0,
                    "revenue" => 0,
                ];
            }
            $courseStats[$purchase->course_id]["purchases"]++;
            $courseStats[$purchase->course_id]["revenue"] +=
                $purchase->course_price;

            // Track monthly earnings
            if ($purchase->purchase_date) {
                $month = date("Y-m", strtotime($purchase->purchase_date));
                if (!isset($monthlyEarnings[$month])) {
                    $monthlyEarnings[$month] = 0;
                }
                $monthlyEarnings[$month] += $purchase->course_price;
            }

            // Collect for recent activity
            $recentActivity[] = [
                "date" => $purchase->purchase_date,
                "message" =>
                    $purchase->user_email .
                    " purchased " .
                    $purchase->course_title,
                "timestamp" => strtotime($purchase->purchase_date ?? "now"),
                "user_email" => $purchase->user_email,
            ];
        }

        // Sort recent activity by date
        usort($recentActivity, function ($a, $b) {
            return $b["timestamp"] - $a["timestamp"];
        });

        // Get only the messages for recent activity (limit to 10)
        $recentActivity = array_slice(
            array_column($recentActivity, "message"),
            0,
            10,
        );

        // Get top 5 courses by revenue
        usort($courseStats, function ($a, $b) {
            return $b["revenue"] - $a["revenue"];
        });
        $topCourses = array_slice($courseStats, 0, 5);

        // Get last 6 months of earnings
        $last6Months = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date("Y-m", strtotime("-$i months"));
            $last6Months[$month] = $monthlyEarnings[$month] ?? 0;
        }

        // Calculate growth rate (current month vs previous month)
        $currentMonth = date("Y-m");
        $previousMonth = date("Y-m", strtotime("-1 month"));
        $currentMonthEarnings = $monthlyEarnings[$currentMonth] ?? 0;
        $previousMonthEarnings = $monthlyEarnings[$previousMonth] ?? 0;

        $growthRate = 0;
        if ($previousMonthEarnings > 0) {
            $growthRate =
                (($currentMonthEarnings - $previousMonthEarnings) /
                    $previousMonthEarnings) *
                100;
        }

        // Get recent courses (last 5)
        $recentCourses = $allCourses->sortByDesc("created_at")->take(5);

        // Get YouTube videos statistics
        $youtubeVideos = \App\Models\YoutubeVideo::orderBy(
            "published_at",
            "desc",
        )
            ->take(5)
            ->get();
        $totalYoutubeVideos = \App\Models\YoutubeVideo::count();

        return view("web.index")->with([
            "totalUsers" => $displayUsers,
            "totalCourses" => $totalCourses,
            "totalEpisodes" => $totalEpisodes,
            "totalCategories" => $totalCategories,
            "totalEarnings" => $totalEarnings,
            "recentActivity" => $recentActivity,
            "topCourses" => $topCourses,
            "monthlyEarnings" => $last6Months,
            "growthRate" => round($growthRate, 1),
            "currentMonthEarnings" => $currentMonthEarnings,
            "recentCourses" => $recentCourses,
            "youtubeVideos" => $youtubeVideos,
            "totalYoutubeVideos" => $totalYoutubeVideos,
        ]);
    }

    public function users(Request $request)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        // Obtener usuarios desde MySQL (migrado de Firebase)
        $search = $request->input("search");
        $perPage = $request->input("perPage", 15);

        $query = PlatformUser::query();

        // Aplicar búsqueda si el término existe
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where("display_name", "like", "%{$search}%")
                    ->orWhere("email", "like", "%{$search}%")
                    ->orWhere("first_name", "like", "%{$search}%")
                    ->orWhere("last_name", "like", "%{$search}%");
            });
        }

        // Paginación nativa de Eloquent
        $users = $query->orderBy("created_at", "desc")->paginate($perPage);

        // Retornar la vista con los datos paginados
        return view("web.users", [
            "users" => $users,
            "perPage" => $perPage,
            "search" => $search,
        ]);
    }

    public function categories(Request $request)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $courses = $this->coursesService->getAllCoursesWithoutEpisodes();

        // Obtener todos los cursos con episodios
        $categories = $this->categoryService->getAllCategories()->toArray();

        // Aplicar búsqueda si el término existe
        $search = $request->input("search");
        if ($search) {
            $categories = array_filter($categories, function ($category) use (
                $search,
            ) {
                return stripos($category["name"], $search) !== false;
            });
        }

        // Configurar paginación
        $collection = collect($categories);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = $request->input("perPage", 10); // Elementos por página (por defecto: 10)
        $paginatedItems = $collection
            ->slice(($currentPage - 1) * $perPage, $perPage)
            ->values();

        $categories = new LengthAwarePaginator(
            $paginatedItems,
            $collection->count(),
            $perPage,
            $currentPage,
            ["path" => request()->url(), "query" => request()->query()],
        );

        // Retornar la vista con los datos paginados
        return view("web.categories", [
            "courses" => $courses,
            "categories" => $categories,
            "perPage" => $perPage,
            "search" => $search,
        ]);
    }

    public function newCategory(Request $request)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        return view("web.categories.new");
    }

    public function category(Request $request, $id)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $category = $this->categoryService->getCategoryById($id);
        return view("web.categories.show", ["category" => $category]);
    }

    public function courses(Request $request)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        // Obtener todos los cursos con episodios
        $courses = $this->coursesService
            ->getAllCoursesWithEpisodes()
            ->toArray();

        // Aplicar búsqueda si el término existe
        $search = $request->input("search");
        if ($search) {
            $courses = array_filter($courses, function ($course) use ($search) {
                return stripos($course["title"], $search) !== false ||
                    stripos($course["description"], $search) !== false;
            });
        }

        // Configurar paginación
        $collection = collect($courses);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = $request->input("perPage", 10); // Elementos por página (por defecto: 10)
        $paginatedItems = $collection
            ->slice(($currentPage - 1) * $perPage, $perPage)
            ->values();

        $courses = new LengthAwarePaginator(
            $paginatedItems,
            $collection->count(),
            $perPage,
            $currentPage,
            ["path" => request()->url(), "query" => request()->query()],
        );

        // Retornar la vista con los datos paginados
        return view("web.courses", [
            "courses" => $courses,
            "perPage" => $perPage,
            "search" => $search,
        ]);
    }

    public function newCourse(Request $request)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $categories = $this->categoryService->getAllCategories();

        return view("web.courses.new", ["categories" => $categories]);
    }

    public function course(Request $request, $id)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $course = $this->coursesService->getCourseWithEpisodes($id);
        $categories = $this->categoryService->getAllCategories();

        // Create a temporary thumbnail URL for the episode
        $episodes = $course->episodes;
        foreach ($episodes as $episode) {
            $thumbnail_path = $episode->thumbnail_path;
            $image = $this->s3Service->generateTemporaryUrl(
                $thumbnail_path,
                "15 seconds",
            );
            $episode->image = $image;
        }

        return view("web.courses.show", [
            "course" => $course,
            "categories" => $categories,
        ]);
    }

    public function newEpisode(Request $request, $courseId)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $course = $this->coursesService->getCourseWithEpisodes($courseId);

        return view("web.episodes.new", ["course" => $course]);
    }

    public function episode(Request $request, $id)
    {
        // Verificar si el usuario no está autenticado
        if ($this->authService->checkNotLoggedIn("admin")) {
            $realtiveUrl = $this->authService->getRedirectUrl(
                url()->current(),
                $request->getQueryString(),
            );
            return redirect("/login?redirect=" . urlencode($realtiveUrl));
        }

        $episode = $this->episodeService->getEpisodeById($id);
        return view("web.episodes.show", ["episode" => $episode]);
    }

    /*
    Payments
    */
    public function paySuccess(Request $request)
    {
        $sessionId = $request->query("session_id");

        return view("web.payments.success", ["sessionId" => $sessionId]);
    }

    public function payCancel(Request $request)
    {
        $sessionId = $request->query("session_id");

        return view("web.payments.cancel", ["sessionId" => $sessionId]);
    }
}
