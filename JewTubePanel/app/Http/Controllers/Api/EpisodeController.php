<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use App\Services\Api\EpisodeService;
use App\Services\Api\S3Service;
use App\Services\Api\VideoService;
use App\Services\Api\CourseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class EpisodeController extends Controller
{
    protected $episodeService;
    protected $s3Service;
    protected $videoService;
    protected $courseService;

    /**
     * CloudFront base URL for direct access
     */
    private const CLOUDFRONT_URL = "https://dpaskz9rj5m2w.cloudfront.net";

    public function __construct(
        EpisodeService $episodeService,
        S3Service $s3Service,
        VideoService $videoService,
        CourseService $courseService,
    ) {
        $this->episodeService = $episodeService;
        $this->s3Service = $s3Service;
        $this->videoService = $videoService;
        $this->courseService = $courseService;
    }

    public function newEpisode(Request $request)
    {
        try {
            $data = $request->validate([
                "title" => "required|string|max:255",
                "thumbnail" =>
                    "required|file|mimes:jpg,jpeg,png,gif,webp|max:2097152", // 2GB
                "video" => "required|file|mimes:mp4,mov,avi,wmv|max:2097152", // 2GB in KB
                "description" => "nullable|string",
                "course_id" => "required|string",
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $thumbnailUploaded = false;
        if ($request->hasFile("thumbnail")) {
            $file = $request->file("thumbnail");
            $filePath =
                "episodes/thumbnails/" .
                uniqid() .
                "." .
                $file->getClientOriginalExtension();

            // Subir el archivo al bucket S3
            $thumbnailUploaded = $this->s3Service->uploadFile($filePath, $file);

            // Construir manualmente la URL pública
            $data["thumbnail"] = [];
            $data["thumbnail_path"] = $filePath;
        }

        $videoUploaded = false;
        if ($request->hasFile("video")) {
            $file = $request->file("video");
            $filePath =
                "episodes/videos/" .
                uniqid() .
                "." .
                $file->getClientOriginalExtension();

            // Subir el archivo al bucket S3
            $videoUploaded = $this->s3Service->uploadFile($filePath, $file);

            // Construir manualmente la URL pública
            $data["video"] = [];
            $data["video_path"] = $filePath;

            $duration = $this->videoService->getVideoDuration($file);
            $data["duration"] = $duration;
        }

        // Check if uploads were successful
        $thumbnailUploaded = $thumbnailUploaded ?? false;
        $videoUploaded = $videoUploaded ?? false;

        if ($thumbnailUploaded && $videoUploaded) {
            try {
                $episode = $this->episodeService->createEpisode($data);

                $course = $this->courseService->getCourseWithoutEpisodes(
                    $data["course_id"],
                );
                $currentOrder = $course->episode_order
                    ? json_decode($course->episode_order)
                    : [];
                $currentOrder[] = $episode->id;
                $course->episode_order = json_encode($currentOrder);
                $course->save();

                return redirect()
                    ->route("web.episodes.index", [
                        "course" => $data["course_id"],
                    ])
                    ->with("success", "Episode created successfully!");
            } catch (\Exception $e) {
                \Log::error("Error creating episode: " . $e->getMessage());
                return back()
                    ->with(
                        "error",
                        "Error creating episode: " . $e->getMessage(),
                    )
                    ->withInput();
            }
        }

        // Determine which file failed
        $errorMessage = "Error uploading files: ";
        if (!$thumbnailUploaded) {
            $errorMessage .= "Thumbnail upload failed. ";
        }
        if (!$videoUploaded) {
            $errorMessage .= "Video upload failed.";
        }

        return back()->with("error", $errorMessage)->withInput();
    }

    /*
    Generate a temporary thumbnail URL
    */
    public function generateThumbnailUrl()
    {
        $data = request()->validate([
            "thumbnail_path" => "required|string",
        ]);

        $thumbnailPath = $data["thumbnail_path"];
        $temporaryUrl = $this->s3Service->generateTemporaryUrl($thumbnailPath);

        return response()->json(["url" => $temporaryUrl]);
    }

    /*
    Generate a temporary episode URL
    */
    public function generateEpisodeUrl()
    {
        try {
            $data = request()->validate([
                "episode_path" => "required|string",
                "time" => "sometimes|string",
            ]);

            $episodePath = $data["episode_path"];
            $time = $data["time"] ?? "5 minutes";

            // Checar cache
            $cacheKey = "s3-url-" . $episodePath;
            $cachedUrl = Cache::get($cacheKey);

            if ($cachedUrl) {
                return response()->json(["url" => $cachedUrl]);
            }

            $temporaryUrl = $this->s3Service->generateTemporaryUrl(
                $episodePath,
                $time,
            );

            if (!$temporaryUrl) {
                \Log::error("Failed to generate S3 URL for: " . $episodePath);
                return response()->json(
                    ["error" => "Failed to generate episode URL"],
                    500
                );
            }

            // Guardar en cache
            $parsedTime = $this->s3Service->parseTimeToMinutes($time);
            Cache::put(
                $cacheKey,
                $temporaryUrl,
                now()->addMinutes($parsedTime - 1),
            ); // 1 minuto menos para evitar problemas

            return response()->json(["url" => $temporaryUrl]);
        } catch (\Exception $e) {
            \Log::error("Error generating episode URL: " . $e->getMessage());
            return response()->json(
                ["error" => "Error generating episode URL: " . $e->getMessage()],
                500
            );
        }
    }

    /*
    Update a episode
    */
    public function updateEpisode(int $id, Request $request)
    {
        try {
            // Validar solo los campos presentes en la solicitud
            $data = $request->validate([
                "title" => "nullable|string|max:255",
                "thumbnail" =>
                    "nullable|file|mimes:jpg,jpeg,png,gif|max:2097152", // 2GB
                "video" => "nullable|file|mimes:mp4,mov,avi,wmv|max:2097152", // 2GB
                "description" => "nullable|string",
            ]);
        } catch (ValidationException $e) {
            return response()->json(["error" => $e->getMessage()], 400);
        }

        // Actualizar solo los campos presentes
        try {
            $episode = $this->episodeService->getEpisodeById($id);

            // Check if thumbnail changed, delete old one and upload new one
            if ($request->hasFile("thumbnail")) {
                $deleted = $this->s3Service->deleteFile(
                    $episode->thumbnail_path,
                );

                $file = $request->file("thumbnail");
                $filePath =
                    "episodes/thumbnails/" .
                    uniqid() .
                    "." .
                    $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $uploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL pública
                $data["thumbnail"] = [];
                $data["thumbnail_path"] = $filePath;
            }

            // Check if video changed, delete old one and upload new one
            if ($request->hasFile("video")) {
                $deleted = $this->s3Service->deleteFile($episode->video_path);

                $file = $request->file("video");
                $filePath =
                    "episodes/videos/" .
                    uniqid() .
                    "." .
                    $file->getClientOriginalExtension();

                // Subir el archivo al bucket S3
                $uploaded = $this->s3Service->uploadFile($filePath, $file);

                // Construir manualmente la URL pública
                $data["video"] = [];
                $data["video_path"] = $filePath;
            }

            $episode = $this->episodeService->updateEpisode($id, $data);

            return back()->with([
                "success" => "Episode updated successfully",
                "episode" => $episode,
            ]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return back()->with(["error" => "Error updating episode"]);
        }
    }

    public function updateOrder(Request $request, int $courseId)
    {
        try {
            // Validar el array de IDs de episodios
            $data = $request->validate([
                "episode_order" => "required|array",
                "episode_order.*" => "exists:episodes,id", // Verifica que los IDs existan en la tabla episodes
            ]);

            // Obtener el curso
            $course = $this->courseService->getCourseWithoutEpisodes($courseId);

            if (!$course) {
                return response()->json(["error" => "Course not found"], 404);
            }

            // Actualizar el orden de los episodios
            $course->episode_order = json_encode($data["episode_order"]);
            $course->save();

            return response()->json([
                "success" => "Episode order updated successfully",
            ]);
        } catch (ValidationException $e) {
            return response()->json(["error" => $e->getMessage()], 400);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json(
                ["error" => "Error updating episode order"],
                500,
            );
        }
    }

    /*
    Delete a episode
    */
    public function deleteEpisode(int $id)
    {
        try {
            // Get the episode before deletion
            $episode = $this->episodeService->getEpisodeById($id);

            // Remove episode from course's episode_order
            if ($episode->course_id) {
                $course = $this->courseService->getCourseWithoutEpisodes(
                    $episode->course_id,
                );
                if ($course && $course->episode_order) {
                    $currentOrder =
                        json_decode($course->episode_order, true) ?? [];
                    $currentOrder = array_values(
                        array_diff($currentOrder, [$id]),
                    );
                    $course->episode_order = json_encode($currentOrder);
                    $course->save();
                }
            }

            // Only delete from S3 if paths exist
            if ($episode->video_path) {
                $this->s3Service->deleteFile(filePath: $episode->video_path);
            }
            if ($episode->thumbnail_path) {
                $this->s3Service->deleteFile(
                    filePath: $episode->thumbnail_path,
                );
            }

            $this->episodeService->deleteEpisode($id);

            return response()->json([
                "success" => true,
                "message" => "Episode deleted successfully",
            ]);
        } catch (\Exception $e) {
            \Log::error("Error deleting episode: " . $e->getMessage());
            return response()->json(
                [
                    "success" => false,
                    "message" => "Error deleting episode: " . $e->getMessage(),
                ],
                500,
            );
        }
    }

    /*
    Fetch episodes by course - OPTIMIZED with CloudFront (instant)
    */
    public function fetchEpisodesByCourse(int $courseId)
    {
        try {
            // Cache episodes for 1 hour
            $cacheKey = "episodes_course_{$courseId}_v2";
            $episodes = Cache::remember($cacheKey, 3600, function () use (
                $courseId,
            ) {
                $episodes = $this->episodeService->getEpisodesByCourseId(
                    $courseId,
                );

                // Add CloudFront URLs directly (instant - no S3 signing)
                return $episodes
                    ->map(function ($episode) {
                        $episode->thumbnail_url =
                            self::CLOUDFRONT_URL .
                            "/" .
                            $episode->thumbnail_path;
                        return $episode;
                    })
                    ->toArray();
            });

            return response()->json(["episodes" => $episodes]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json(
                ["error" => "Error fetching episodes"],
                500,
            );
        }
    }

    /*
    Generate episode video temporary URL
    */
    public function generateVideoUrl()
    {
        try {
            $data = request()->validate([
                "email" => "required|string|email",
                "course_id" => "required|string",
                "episode_id" => "required|string",
            ]);

            $normalUser = NormalUser::where("email", $data["email"])->first();
            if (!$normalUser) {
                return response()->json(["error" => "User not found"], 404);
            }

            // Check purchased
            if (!$normalUser->courses->contains($data["course_id"])) {
                return response()->json(
                    ["error" => "Course not purchased"],
                    403,
                );
            }

            $episode = $this->episodeService->getEpisodeById(
                $data["episode_id"],
            );

            $cacheKey = "s3-url-" . $episode->video_path;
            $cachedUrl = Cache::get($cacheKey);
            if ($cachedUrl) {
                return response()->json(["url" => $cachedUrl]);
            }

            $url = $this->s3Service->generateTemporaryUrl($episode->video_path);
            Cache::put(
                $cacheKey,
                $url,
                now()->addMilliseconds($episode->duration - 1000),
            );
            return response()->json(["url" => $url]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json(
                ["error" => "Error generating video URL"],
                500,
            );
        }
    }
}
