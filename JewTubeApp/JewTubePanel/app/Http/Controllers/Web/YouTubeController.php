<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;

class YouTubeController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Display YouTube videos listing page
     */
    public function index(Request $request)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        // Mock data for YouTube videos
        $videos = collect([
            (object)[
                'id' => '1',
                'title' => 'Introduction to Laravel',
                'channel' => 'JewTube Official',
                'views' => 15234,
                'likes' => 523,
                'duration' => '12:45',
                'thumbnail' => 'https://via.placeholder.com/320x180',
                'published_at' => '2024-01-15',
                'status' => 'published'
            ],
            (object)[
                'id' => '2',
                'title' => 'Advanced PHP Techniques',
                'channel' => 'JewTube Official',
                'views' => 8923,
                'likes' => 342,
                'duration' => '18:30',
                'thumbnail' => 'https://via.placeholder.com/320x180',
                'published_at' => '2024-01-20',
                'status' => 'published'
            ],
            (object)[
                'id' => '3',
                'title' => 'Building RESTful APIs',
                'channel' => 'JewTube Official',
                'views' => 5632,
                'likes' => 189,
                'duration' => '25:15',
                'thumbnail' => 'https://via.placeholder.com/320x180',
                'published_at' => '2024-01-25',
                'status' => 'scheduled'
            ]
        ]);

        $search = $request->get('search', '');
        $status = $request->get('status', '');
        
        // Apply filters
        if ($search) {
            $videos = $videos->filter(function ($video) use ($search) {
                return stripos($video->title, $search) !== false ||
                       stripos($video->channel, $search) !== false;
            });
        }
        
        if ($status) {
            $videos = $videos->filter(function ($video) use ($status) {
                return $video->status === $status;
            });
        }
        
        // Calculate statistics
        $totalVideos = $videos->count();
        $totalViews = $videos->sum('views');
        $totalLikes = $videos->sum('likes');
        $avgViews = $totalVideos > 0 ? round($totalViews / $totalVideos) : 0;
        
        return view('web.youtube.index', compact(
            'videos',
            'search',
            'status',
            'totalVideos',
            'totalViews',
            'totalLikes',
            'avgViews'
        ));
    }

    /**
     * Show form for adding new YouTube video
     */
    public function create()
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        return view('web.youtube.create');
    }

    /**
     * Show YouTube video details
     */
    public function show($id)
    {
        if ($this->authService->checkNotLoggedIn()) {
            return redirect('/login');
        }

        // Mock video data
        $video = (object)[
            'id' => $id,
            'title' => 'Introduction to Laravel',
            'channel' => 'JewTube Official',
            'description' => 'Learn the basics of Laravel framework in this comprehensive tutorial.',
            'views' => 15234,
            'likes' => 523,
            'dislikes' => 12,
            'comments' => 89,
            'duration' => '12:45',
            'thumbnail' => 'https://via.placeholder.com/1280x720',
            'published_at' => '2024-01-15',
            'status' => 'published',
            'tags' => ['Laravel', 'PHP', 'Web Development'],
            'youtube_url' => 'https://youtube.com/watch?v=example'
        ];

        return view('web.youtube.show', compact('video'));
    }
}