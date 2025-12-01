<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Episode;
use App\Models\VideoAccess;
use App\Services\CloudFrontService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CourseController extends Controller
{
    private CloudFrontService $cloudFront;
    
    public function __construct(CloudFrontService $cloudFront)
    {
        $this->cloudFront = $cloudFront;
    }
    
    /**
     * Fetch all courses with CloudFront URLs
     */
    public function fetchCourses(Request $request)
    {
        try {
            $courses = Course::where('enabled', true)
                ->orderBy('sort_order', 'asc')
                ->get();
            
            // Transform courses with CloudFront URLs
            $courses->transform(function ($course) use ($request) {
                // Convert thumbnail URL to CloudFront
                if ($course->thumbnail_path) {
                    $course->thumbnailUrl = $this->cloudFront->getCourseThumbnailUrl($course->thumbnail_path);
                }
                
                // Convert trailer URL to CloudFront if exists
                if ($course->trailer_path) {
                    $course->trailerUrl = $this->cloudFront->getTrailerUrl($course->trailer_path);
                }
                
                // Check if user has purchased the course
                $user = Auth::user();
                if ($user) {
                    $course->purchased = $user->purchases()
                        ->where('course_id', $course->id)
                        ->exists();
                }
                
                return $course;
            });
            
            return response()->json([
                'success' => true,
                'courses' => $courses
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error fetching courses: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching courses'
            ], 500);
        }
    }
    
    /**
     * Fetch episodes for a specific course
     */
    public function fetchEpisodes($courseId)
    {
        try {
            // Verify user has access to this course
            $user = Auth::user();
            $course = Course::findOrFail($courseId);
            
            if (!$course->is_free && !$user->hasPurchased($courseId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Please purchase this course.'
                ], 403);
            }
            
            $episodes = Episode::where('course_id', $courseId)
                ->where('enabled', true)
                ->orderBy('episode_number', 'asc')
                ->get();
            
            // Transform episodes with CloudFront URLs
            $episodes->transform(function ($episode) {
                // Generate CloudFront URL for thumbnail
                if ($episode->thumbnail_path) {
                    $episode->thumbnailUrl = $this->cloudFront->getEpisodeThumbnailUrl($episode->thumbnail_path);
                }
                
                // Don't include video URL here - it should be generated on-demand
                unset($episode->video_path);
                
                return $episode;
            });
            
            return response()->json([
                'success' => true,
                'episodes' => $episodes
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error fetching episodes: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching episodes'
            ], 500);
        }
    }
    
    /**
     * Generate video URL for streaming or download
     */
    public function generateVideoUrl(Request $request)
    {
        $request->validate([
            'course_id' => 'required|integer',
            'episode_id' => 'required|integer',
            'for_download' => 'boolean'
        ]);
        
        try {
            $user = Auth::user();
            $courseId = $request->input('course_id');
            $episodeId = $request->input('episode_id');
            $forDownload = $request->input('for_download', false);
            
            // Verify user has access
            $course = Course::findOrFail($courseId);
            if (!$course->is_free && !$user->hasPurchased($courseId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Please purchase this course.'
                ], 403);
            }
            
            // Get episode
            $episode = Episode::where('id', $episodeId)
                ->where('course_id', $courseId)
                ->where('enabled', true)
                ->firstOrFail();
            
            // Generate CloudFront URL
            $url = $this->cloudFront->getVideoUrl($episode->video_path, $forDownload);
            
            // Log access
            VideoAccess::create([
                'user_id' => $user->id,
                'episode_id' => $episodeId,
                'course_id' => $courseId,
                'access_type' => $forDownload ? 'download' : 'stream',
                'ip_address' => $request->ip(),
                'accessed_at' => now()
            ]);
            
            return response()->json([
                'success' => true,
                'url' => $url
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error generating video URL: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error generating video URL'
            ], 500);
        }
    }
    
    /**
     * Generate trailer URL
     */
    public function generateTrailerUrl(Request $request)
    {
        $request->validate([
            'course_id' => 'required|integer'
        ]);
        
        try {
            $courseId = $request->input('course_id');
            $course = Course::findOrFail($courseId);
            
            if (!$course->trailer_path) {
                return response()->json([
                    'success' => false,
                    'message' => 'No trailer available for this course'
                ], 404);
            }
            
            // Generate CloudFront URL for trailer
            $url = $this->cloudFront->getTrailerUrl($course->trailer_path);
            
            return response()->json([
                'success' => true,
                'url' => $url
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error generating trailer URL: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error generating trailer URL'
            ], 500);
        }
    }
    
    /**
     * Migrate old S3 URLs to CloudFront
     */
    public function migrateUrls()
    {
        try {
            $migrated = 0;
            
            // Migrate course thumbnails
            $courses = Course::whereNotNull('thumbnail_path')->get();
            foreach ($courses as $course) {
                if ($this->cloudFront->needsMigration($course->thumbnail_path)) {
                    $course->thumbnail_path = $this->cloudFront->convertS3UrlToCloudFront($course->thumbnail_path);
                    $course->save();
                    $migrated++;
                }
            }
            
            // Migrate episode thumbnails
            $episodes = Episode::whereNotNull('thumbnail_path')->get();
            foreach ($episodes as $episode) {
                if ($this->cloudFront->needsMigration($episode->thumbnail_path)) {
                    $episode->thumbnail_path = $this->cloudFront->convertS3UrlToCloudFront($episode->thumbnail_path);
                    $episode->save();
                    $migrated++;
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => "Successfully migrated {$migrated} URLs to CloudFront"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error migrating URLs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error migrating URLs'
            ], 500);
        }
    }
}