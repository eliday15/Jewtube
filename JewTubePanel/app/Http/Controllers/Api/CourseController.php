<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use App\Services\Api\CategoryService;
use App\Services\Api\CourseService;
use App\Services\Api\S3Service;
use App\Services\Api\SettingService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class CourseController extends Controller
{
    protected $categoryService;
    protected $courseService;
    protected $s3Service;
    protected $settingService;
    public function __construct(CategoryService $categoryService, CourseService $courseService, S3Service $s3Service, SettingService $settingService)

    {
        $this->categoryService = $categoryService;
        $this->courseService = $courseService;
        $this->s3Service = $s3Service;
        $this->settingService = $settingService;
    }

    public function newCourse(Request $request)
    {
        try {
            $data = $request->validate([
                'title' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'thumbnail' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:2097152', // 2GB
                'inside_thumbnail' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:2097152', // 2GB
                'trailer' => 'required|file|mimes:mp4,mov,avi,wmv|max:2097152', // 2GB
                'description' => 'nullable|string',
                'category_id' => 'required|string',
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        
        // Handle the active checkbox (not in validation since it may not be sent if unchecked)
        $data['active'] = $request->has('active') ? 1 : 0;

        // Subir el archivo al bucket de S3
        if ($request->hasFile('trailer')) {
            $file = $request->file('trailer');
            $filePath = 'courses/trailers/' . uniqid() . '.' . $file->getClientOriginalExtension();

            // Subir el archivo al bucket S3
            $trailerUploaded = $this->s3Service->uploadFile($filePath, $file);

            // Construir manualmente la URL pública
            $data['trailer'] = [];
            $data['trailer_path'] = $filePath;
        }

        // Subir el archivo al bucket de S3
        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filePath = 'courses/thumbnails/' . uniqid() . '.' . $file->getClientOriginalExtension();

            // Subir el archivo al bucket S3
            $thumbnailUploaded = $this->s3Service->uploadFile($filePath, $file);

            // Construir manualmente la URL pública
            $data['thumbnail'] = [];
            $data['thumbnail_path'] = $filePath;
        }

        // Subir el archivo al bucket de S3
        if ($request->hasFile('inside_thumbnail')) {
            $file = $request->file('inside_thumbnail');
            $filePath = 'courses/inside_thumbnails/' . uniqid() . '.' . $file->getClientOriginalExtension();

            // Subir el archivo al bucket S3
            $insideThumbnailUploaded = $this->s3Service->uploadFile($filePath, $file);

            // Construir manualmente la URL pública
            $data['inside_thumbnail'] = [];
            $data['inside_thumbnail_path'] = $filePath;
        }

        // Check if all files were uploaded successfully
        $trailerUploaded = $trailerUploaded ?? false;
        $thumbnailUploaded = $thumbnailUploaded ?? false;
        $insideThumbnailUploaded = $insideThumbnailUploaded ?? false;

        if ($trailerUploaded && $thumbnailUploaded && $insideThumbnailUploaded) {
            try {
                // Crear el curso
                $course = $this->courseService->createCourse($data);
                
                return redirect('/courses')->with('success', 'Course created successfully!');
            } catch (\Exception $e) {
                \Log::error('Error creating course: ' . $e->getMessage());
                return back()->with('error', 'Error creating course: ' . $e->getMessage())->withInput();
            }
        }

        // Determine which file failed
        $errorMessage = 'Error uploading files: ';
        if (!$trailerUploaded) $errorMessage .= 'Trailer upload failed. ';
        if (!$thumbnailUploaded) $errorMessage .= 'Thumbnail upload failed. ';
        if (!$insideThumbnailUploaded) $errorMessage .= 'Inside thumbnail upload failed.';
        
        return back()->with('error', $errorMessage)->withInput();
    }

    /*
    Generate a thumbnail URL - OPTIMIZED with CloudFront (instant)
    */
    public function generateThumbnailUrl()
    {
        $data = request()->validate([
            'thumbnail_path' => 'required|string',
        ]);

        // Use CloudFront URL directly (instant)
        $thumbnailUrl = self::CLOUDFRONT_URL . '/' . $data['thumbnail_path'];
        return response()->json(['url' => $thumbnailUrl]);
    }

    /*
    Generate an inside thumbnail URL - OPTIMIZED with CloudFront (instant)
    */
    public function generateInsideThumbnailUrl()
    {
        $data = request()->validate([
            'inside_thumbnail_path' => 'required|string',
        ]);

        // Use CloudFront URL directly (instant)
        $insideThumbnailUrl = self::CLOUDFRONT_URL . '/' . $data['inside_thumbnail_path'];
        return response()->json(['url' => $insideThumbnailUrl]);
    }

    /*
    Generate a temporary trailer URL - OPTIMIZED with CloudFront (instant)
    */
    public function generateTrailerUrl()
    {
        try {
            $data = request()->validate([
                'trailer_path' => 'required|string',
                'time' => 'sometimes|string',
            ]);

            $trailerPath = $data['trailer_path'];

            // Use CloudFront URL directly (instant - no S3 signing needed)
            $trailerUrl = self::CLOUDFRONT_URL . '/' . $trailerPath;

            return response()->json(['url' => $trailerUrl]);
        } catch (Exception $e) {
            error_log($e);
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /*
    Update a course
    */
    public function updateCourse(int $id, Request $request)
    {
        try {
            // Validar solo los campos presentes en la solicitud
            $data = $request->validate([
                'title' => 'sometimes|string|max:255',
                'price' => 'sometimes|numeric',
                'thumbnail' => 'sometimes|file|mimes:jpg,jpeg,png,gif|max:2097152', // 2GB
                'inside_thumbnail' => 'sometimes|file|mimes:jpg,jpeg,png,gif|max:2097152', // 2GB
                'trailer' => 'sometimes|file|mimes:mp4,mov,avi,wmv|max:2097152', // 2GB
                'description' => 'nullable|string',
                'published' => 'sometimes|boolean',
                'category_id' => 'sometimes|string',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        // Actualizar solo los campos presentes
        try {
            $course = $this->courseService->getCourseWithoutEpisodes($id);

            // Check if trailer changed, delete old one and upload new one
            if ($request->hasFile('trailer')) {
                $deleted = $this->s3Service->deleteFile($course->trailer_path);

                $file = $request->file('trailer');
                $filePath = 'courses/trailers/' . uniqid() . '.' . $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $trailerUploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL pública
                $data['trailer'] = [];
                $data['trailer_path'] = $filePath;
            }

            // Check if thumbnail changed, delete old one and upload new one
            if ($request->hasFile('thumbnail')) {
                $deleted = $this->s3Service->deleteFile($course->thumbnail_path);

                $file = $request->file('thumbnail');
                $filePath = 'courses/thumbnails/' . uniqid() . '.' . $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $thumbnailUploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL pública
                $data['thumbnail'] = [];
                $data['thumbnail_path'] = $filePath;
            }

            // Check if inside_thumbnail changed, delete old one and upload new one
            if ($request->hasFile('inside_thumbnail')) {
                $deleted = $this->s3Service->deleteFile($course->inside_thumbnail_path);

                $file = $request->file('inside_thumbnail');
                $filePath = 'courses/inside_thumbnails/' . uniqid() . '.' . $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $insideThumbnailUploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL pública
                $data['inside_thumbnail'] = [];
                $data['inside_thumbnail_path'] = $filePath;
            }

            $course = $this->courseService->updateCourse($id, $data);

            return back()->with(['success' => 'Course updated successfully', 'course' => $course]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return back()->with(['error' => 'Error updating course']);
        }
    }

    /*
    Delete a course
    */
    public function deleteCourse(int $id)
    {
        try {
            // Delete the trailer file from S3 and all episodes
            $course = $this->courseService->getCourseWithEpisodes($id);
            $deleted = $this->s3Service->deleteFile(filePath: $course->thumbnail_path);
            $deleted = $this->s3Service->deleteFile(filePath: $course->inside_thumbnail_path);
            $deleted = $this->s3Service->deleteFile($course->trailer_path);
            foreach ($course->episodes as $episode) {
                $deleted = $this->s3Service->deleteFile(filePath: $episode->video_path);
                $deleted = $this->s3Service->deleteFile($episode->inside_thumbnail_path);
                $deleted = $this->s3Service->deleteFile($episode->thumbnail_path);
            }

            $this->courseService->deleteCourse($id);
            return back()->with(['success' => 'Course deleted successfully']);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return back()->with(['error' => 'Error deleting course']);
        }
    }

    /**
     * CloudFront base URL for direct access (no signing needed for public content)
     */
    private const CLOUDFRONT_URL = 'https://dpaskz9rj5m2w.cloudfront.net';

    /*
    Fetch all courses - OPTIMIZED with direct CloudFront URLs (instant)
    */
    public function fetchAllCourses()
    {
        try {
            $data = request()->validate([
                'email' => ['required', 'email'],
                'page' => ['sometimes', 'integer', 'min:1'],
                'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            ]);

            $page = $data['page'] ?? 1;
            $perPage = $data['per_page'] ?? 20;

            // Cache courses for 1 hour (no S3 signing needed - uses CloudFront)
            $cacheKey = 'courses_cloudfront_v2';
            $allCourses = Cache::remember($cacheKey, 3600, function () {
                // Get enabled category IDs first (single query)
                $enabledCategoryIds = \App\Models\CourseCategory::where('enabled', true)
                    ->pluck('id')
                    ->toArray();

                // Get published courses in enabled categories
                $courses = \App\Models\Course::where('published', 1)
                    ->where('active', 1)
                    ->whereIn('category_id', $enabledCategoryIds)
                    ->get();

                // Add CloudFront URLs directly (instant - no API calls)
                return $courses->map(function ($course) {
                    $course->thumbnail_url = self::CLOUDFRONT_URL . '/' . $course->thumbnail_path;
                    $course->inside_thumbnail_url = self::CLOUDFRONT_URL . '/' . $course->inside_thumbnail_path;
                    return $course;
                })->toArray();
            });

            // Get purchased course IDs (only if user exists)
            $purchasedCourseIds = [];
            $email = $data['email'];

            // Check MySQL first for faster lookup
            $purchasedCourseIds = Cache::remember("purchased_courses_{$email}", 300, function () use ($email) {
                return \DB::table('normal_user_course')
                    ->join('users', 'normal_user_course.normal_user_id', '=', 'users.id')
                    ->where('users.email', $email)
                    ->pluck('course_id')
                    ->toArray();
            });

            // Add purchased status
            foreach ($allCourses as &$course) {
                $course['purchased'] = in_array($course['id'], $purchasedCourseIds) ? 1 : 0;
            }

            // Apply pagination
            $total = count($allCourses);
            $offset = ($page - 1) * $perPage;
            $paginatedCourses = array_slice($allCourses, $offset, $perPage);

            return response()->json([
                'courses' => $paginatedCourses,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage),
                    'has_more' => ($offset + $perPage) < $total,
                ],
            ]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json(['error' => 'Error fetching courses: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Clear courses cache (call when courses are updated)
     */
    public static function clearCoursesCache()
    {
        Cache::forget('courses_cloudfront_v2');
    }
}
