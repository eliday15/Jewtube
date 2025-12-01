<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\Api\CourseService;
use App\Services\Api\FirebaseAuthService;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    protected $authService;
    protected $courseService;
    protected $firebaseAuthService;

    public function __construct(
        AuthService $authService,
        CourseService $courseService,
        FirebaseAuthService $firebaseAuthService
    ) {
        $this->authService = $authService;
        $this->courseService = $courseService;
        $this->firebaseAuthService = $firebaseAuthService;
    }

    /**
     * Display revenue analytics page
     */
    public function revenue(Request $request)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        // Get date range filter
        $range = $request->get('range', '30days');
        
        // Calculate date ranges
        $endDate = now();
        switch ($range) {
            case '7days':
                $startDate = now()->subDays(7);
                break;
            case '30days':
                $startDate = now()->subDays(30);
                break;
            case '90days':
                $startDate = now()->subDays(90);
                break;
            case 'year':
                $startDate = now()->subYear();
                break;
            default:
                $startDate = now()->subDays(30);
        }
        
        // Mock revenue data
        $totalRevenue = 45678.90;
        $monthlyRevenue = 12345.67;
        $averageOrderValue = 89.50;
        $totalTransactions = 512;
        
        // Generate daily revenue data for chart
        $dailyRevenue = [];
        $currentDate = clone $startDate;
        while ($currentDate <= $endDate) {
            $dailyRevenue[] = [
                'date' => $currentDate->format('Y-m-d'),
                'revenue' => rand(300, 1500),
                'transactions' => rand(5, 20)
            ];
            $currentDate->addDay();
        }
        
        // Top performing courses
        $courses = $this->courseService->getAllCourses();
        $topCourses = $courses->take(5)->map(function ($course) {
            return (object)[
                'id' => $course->id,
                'title' => $course->title,
                'revenue' => rand(1000, 5000),
                'sales' => rand(10, 50),
                'price' => $course->price
            ];
        });
        
        // Revenue by category
        $revenueByCategory = [
            ['category' => 'Web Development', 'revenue' => 15234],
            ['category' => 'Mobile Development', 'revenue' => 12456],
            ['category' => 'Data Science', 'revenue' => 8932],
            ['category' => 'Design', 'revenue' => 6234],
            ['category' => 'Marketing', 'revenue' => 3822]
        ];
        
        return view('web.analytics.revenue', compact(
            'range',
            'totalRevenue',
            'monthlyRevenue',
            'averageOrderValue',
            'totalTransactions',
            'dailyRevenue',
            'topCourses',
            'revenueByCategory'
        ));
    }

    /**
     * Display reports page
     */
    public function reports(Request $request)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        // Get report type
        $reportType = $request->get('type', 'overview');
        
        // User statistics
        $totalUsers = $this->firebaseAuthService->getUserCount();
        $activeUsers = rand(100, 300);
        $newUsersThisMonth = rand(20, 50);
        $userRetentionRate = 78.5;
        
        // Course statistics
        $courses = $this->courseService->getAllCourses();
        $totalCourses = $courses->count();
        $totalEnrollments = rand(500, 1000);
        $completionRate = 65.3;
        $averageRating = 4.5;
        
        // Engagement metrics
        $engagementMetrics = [
            'avgSessionDuration' => '12:45',
            'pagesPerSession' => 5.3,
            'bounceRate' => 32.1,
            'videoWatchTime' => '4:32:15'
        ];
        
        // User growth data for chart
        $userGrowth = [];
        for ($i = 11; $i >= 0; $i--) {
            $userGrowth[] = [
                'month' => now()->subMonths($i)->format('M Y'),
                'users' => rand(50, 200),
                'revenue' => rand(3000, 8000)
            ];
        }
        
        // Popular content
        $popularContent = $courses->take(10)->map(function ($course) {
            return (object)[
                'title' => $course->title,
                'views' => rand(100, 1000),
                'enrollment' => rand(20, 100),
                'completion' => rand(40, 90)
            ];
        });
        
        return view('web.analytics.reports', compact(
            'reportType',
            'totalUsers',
            'activeUsers',
            'newUsersThisMonth',
            'userRetentionRate',
            'totalCourses',
            'totalEnrollments',
            'completionRate',
            'averageRating',
            'engagementMetrics',
            'userGrowth',
            'popularContent'
        ));
    }
}