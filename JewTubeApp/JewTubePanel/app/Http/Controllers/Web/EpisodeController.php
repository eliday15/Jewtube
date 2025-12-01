<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Api\CourseService;
use App\Services\Api\EpisodeService;
use App\Services\Api\CategoryService;
use App\Services\AuthService;
use Illuminate\Http\Request;

class EpisodeController extends Controller
{
    protected $authService;
    protected $courseService;
    protected $episodeService;
    protected $categoryService;

    public function __construct(
        AuthService $authService,
        CourseService $courseService,
        EpisodeService $episodeService,
        CategoryService $categoryService
    ) {
        $this->authService = $authService;
        $this->courseService = $courseService;
        $this->episodeService = $episodeService;
        $this->categoryService = $categoryService;
    }

    /**
     * Display episodes listing page
     */
    public function index(Request $request)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        // Get all courses with their episodes
        $courses = $this->courseService->getAllCourses();
        $categories = $this->categoryService->getAllCategories();
        
        // Get filter parameters
        $courseId = $request->get('course');
        $search = $request->get('search', '');
        
        // Filter episodes by course if specified
        $episodes = collect();
        $selectedCourse = null;
        
        if ($courseId) {
            $selectedCourse = $courses->firstWhere('id', $courseId);
            if ($selectedCourse) {
                $episodes = $this->episodeService->getEpisodesByCourse($courseId);
            }
        } else {
            // Get all episodes from all courses
            foreach ($courses as $course) {
                $courseEpisodes = $this->episodeService->getEpisodesByCourse($course->id);
                foreach ($courseEpisodes as $episode) {
                    $episode->course = $course;
                    $episodes->push($episode);
                }
            }
        }
        
        // Apply search filter
        if ($search) {
            $episodes = $episodes->filter(function ($episode) use ($search) {
                return stripos($episode->title, $search) !== false ||
                       stripos($episode->description ?? '', $search) !== false;
            });
        }
        
        // Calculate statistics
        $totalEpisodes = $episodes->count();
        $totalDuration = $episodes->sum('duration');
        $averageDuration = $totalEpisodes > 0 ? $totalDuration / $totalEpisodes : 0;
        
        return view('web.episodes.index', compact(
            'episodes',
            'courses',
            'categories',
            'selectedCourse',
            'search',
            'totalEpisodes',
            'totalDuration',
            'averageDuration'
        ));
    }

    /**
     * Show form for creating new episode
     */
    public function create($courseId)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        $course = $this->courseService->getCourseWithoutEpisodes($courseId);
        
        if (!$course) {
            return redirect('/episodes')->with('error', 'Course not found');
        }
        
        $existingEpisodes = $this->episodeService->getEpisodesByCourse($courseId);
        
        return view('web.episodes.new', compact('course', 'existingEpisodes'));
    }

    /**
     * Show episode details
     */
    public function show($episodeId)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        $episode = $this->episodeService->getEpisode($episodeId);
        
        if (!$episode) {
            return redirect('/episodes')->with('error', 'Episode not found');
        }
        
        // Get the course this episode belongs to
        $courses = $this->courseService->getAllCourses();
        $course = $courses->first(function ($c) use ($episodeId) {
            $order = json_decode($c->episode_order ?? '[]', true);
            return in_array($episodeId, $order);
        });
        
        $episode->course = $course;
        
        return view('web.episodes.show', compact('episode', 'course'));
    }

    /**
     * Show edit form for episode
     */
    public function edit($episodeId)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        $episode = $this->episodeService->getEpisode($episodeId);
        
        if (!$episode) {
            return redirect('/episodes')->with('error', 'Episode not found');
        }
        
        // Get the course this episode belongs to
        $courses = $this->courseService->getAllCourses();
        $course = $courses->first(function ($c) use ($episodeId) {
            $order = json_decode($c->episode_order ?? '[]', true);
            return in_array($episodeId, $order);
        });
        
        $episode->course = $course;
        $existingEpisodes = $this->episodeService->getEpisodesByCourse($course->id);
        
        return view('web.episodes.edit', compact('episode', 'course', 'existingEpisodes'));
    }
}