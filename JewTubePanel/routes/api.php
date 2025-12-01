<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CookiesSyncController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\EpisodeController;
use App\Http\Controllers\Api\NormalUserController;
use App\Http\Controllers\Api\PaymentsController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TestUploadController;
use App\Http\Controllers\Api\UserManagementController;
use Illuminate\Support\Facades\Route;

// V1 API Controllers for Flutter Mobile App
use App\Http\Controllers\Api\V1\VideoController as V1VideoController;
use App\Http\Controllers\Api\V1\ChannelController as V1ChannelController;
use App\Http\Controllers\Api\V1\CategoryController as V1CategoryController;
use App\Http\Controllers\Api\V1\CommentController as V1CommentController;
use App\Http\Controllers\Api\V1\WatchHistoryController as V1WatchHistoryController;
use App\Http\Controllers\Api\V1\ReportController as V1ReportController;
use App\Http\Controllers\Api\V1\AdController as V1AdController;
use App\Http\Controllers\Api\V1\UserController as V1UserController;

/*
|--------------------------------------------------------------------------
| Public Health Check Endpoints (No Auth Required)
|--------------------------------------------------------------------------
*/
Route::prefix("v1")
    ->name("api.v1.public.")
    ->group(function () {
        // Health check - no auth required
        Route::get("/health", function () {
            return response()->json([
                "success" => true,
                "message" => "API is healthy",
                "data" => [
                    "status" => "ok",
                    "timestamp" => now()->toISOString(),
                    "version" => "v1",
                ],
            ]);
        })->name("health");

        // Public categories - no auth required for listing
        Route::get("/public/categories", [
            V1CategoryController::class,
            "index",
        ])->name("categories");

        // Public videos - no auth required for listing
        Route::get("/public/videos", [V1VideoController::class, "index"])->name(
            "videos",
        );
        Route::get("/public/videos/trending", [
            V1VideoController::class,
            "trending",
        ])->name("videos.trending");

        // Public channels - no auth required for listing
        Route::get("/public/channels", [
            V1ChannelController::class,
            "index",
        ])->name("channels");
    });

Route::name("api.")
    ->middleware(["api", "web"])
    ->group(function () {
        /*
    Login routes
    */
        Route::post("login", [AuthController::class, "login"])->name("login");
        Route::post("logout", [AuthController::class, "logout"])->name(
            "logout",
        );

        /*
    Cookies sync route (no auth required, uses secret header)
    */
        Route::post("sync-cookies", [
            CookiesSyncController::class,
            "syncCookies",
        ])
            ->name("sync-cookies")
            ->withoutMiddleware(["web"]);

        /*
    Setting routes
    */
        Route::prefix("settings")
            ->name("settings.")
            ->group(function () {
                Route::post("editMainBanner", [
                    SettingController::class,
                    "editMainBanner",
                ])->name("editMainBanner");

                Route::get("fetchMainBanner", [
                    SettingController::class,
                    "fetchMainBanner",
                ])->name("fetchMainBanner");
            });

        /*
    Category routes
    */
        Route::prefix("categories")
            ->name("categories.")
            ->group(function () {
                Route::post("new", [
                    CategoryController::class,
                    "newCategory",
                ])->name("new");
                Route::post("update/{id}", [
                    CategoryController::class,
                    "updateCategory",
                ])->name("update");
                Route::post("delete/{id}", [
                    CategoryController::class,
                    "deleteCategory",
                ])->name("delete");

                Route::get("fetch", [
                    CategoryController::class,
                    "fetchAllCategories",
                ])->name("categories");
            });

        /*
    Course routes
    */
        Route::prefix("courses")
            ->name("courses.")
            ->group(function () {
                Route::post("new", [
                    CourseController::class,
                    "newCourse",
                ])->name("new");
                Route::post("generateThumbnailUrl", [
                    CourseController::class,
                    "generateThumbnailUrl",
                ])->name("generateThumbnailUrl");
                Route::post("generateInsideThumbnailUrl", [
                    CourseController::class,
                    "generateInsideThumbnailUrl",
                ])->name("generateInsideThumbnailUrl");
                Route::post("generateTrailerUrl", [
                    CourseController::class,
                    "generateTrailerUrl",
                ])->name("generateTrailerUrl");
                Route::post("update/{id}", [
                    CourseController::class,
                    "updateCourse",
                ])->name("update");
                Route::post("delete/{id}", [
                    CourseController::class,
                    "deleteCourse",
                ])->name("delete");

                Route::get("fetch", [
                    CourseController::class,
                    "fetchAllCourses",
                ])->name("courses");
            });

        /*
    Episode routes
    */
        Route::prefix("episodes")
            ->name("episodes.")
            ->group(function () {
                Route::post("new", [
                    EpisodeController::class,
                    "newEpisode",
                ])->name("new");
                Route::post("generateThumbnailUrl", [
                    EpisodeController::class,
                    "generateThumbnailUrl",
                ])->name("generateThumbnailUrl");
                Route::post("generateEpisodeUrl", [
                    EpisodeController::class,
                    "generateEpisodeUrl",
                ])->name("generateEpisodeUrl");
                Route::post("update/{id}", [
                    EpisodeController::class,
                    "updateEpisode",
                ])->name("update");
                Route::post("updateOrder/{id}", [
                    EpisodeController::class,
                    "updateOrder",
                ])->name("updateOrder");
                Route::post("delete/{id}", [
                    EpisodeController::class,
                    "deleteEpisode",
                ])->name("delete");

                Route::get("fetch/{id}", [
                    EpisodeController::class,
                    "fetchEpisodesByCourse",
                ])->name("fetch");
                Route::get("generateVideoUrl", [
                    EpisodeController::class,
                    "generateVideoUrl",
                ])->name("generateVideoUrl");
            });

        /*
    Normal user routes
    */
        Route::prefix("normalUsers")
            ->name("normal-users.")
            ->group(function () {
                Route::post("getCoins", [
                    NormalUserController::class,
                    "getUserCoins",
                ])->name("getCoins");
            });

        /*
    Payment routes
    */
        Route::prefix("payments")
            ->name("payments.")
            ->group(function () {
                Route::post("createPaymentIntent", [
                    PaymentsController::class,
                    "createPaymentIntent",
                ])->name("createPaymentIntent");
                Route::post("createCheckoutSession", [
                    PaymentsController::class,
                    "createCheckoutSession",
                ])->name("createCheckoutSession");
                Route::post("verifyPayment", [
                    PaymentsController::class,
                    "verifyPayment",
                ])->name("verifyPayment");
                Route::post("verifyCheckoutSessionPayment", [
                    PaymentsController::class,
                    "verifyCheckoutSessionPayment",
                ])->name("verifyCheckoutSessionPayment");
                Route::post("verifyFreePayment", [
                    PaymentsController::class,
                    "verifyFreePayment",
                ])->name("verifyFreePayment");
            });

        /*
    User Management routes
    */
        Route::prefix("users")
            ->name("users.")
            ->group(function () {
                Route::get("{uid}", [
                    UserManagementController::class,
                    "getUser",
                ])->name("get");
                Route::post("{uid}/update", [
                    UserManagementController::class,
                    "updateUser",
                ])->name("update");
                Route::delete("{uid}", [
                    UserManagementController::class,
                    "deleteUser",
                ])->name("delete");
                Route::post("{uid}/toggle-status", [
                    UserManagementController::class,
                    "toggleUserStatus",
                ])->name("toggle-status");
            });

        /*
    Test upload routes (for debugging)
    */
        Route::prefix("test")
            ->name("test.")
            ->group(function () {
                Route::get("limits", [
                    TestUploadController::class,
                    "testLimits",
                ])->name("limits");
                Route::post("upload", [
                    TestUploadController::class,
                    "testUpload",
                ])->name("upload");
            });
    });

/*
|--------------------------------------------------------------------------
| Mobile API V1 Routes (Flutter App)
|--------------------------------------------------------------------------
|
| These routes use Firebase ID token authentication for the mobile app
| All routes are protected by the AuthenticateFirebaseToken middleware
|
*/

Route::prefix("v1")
    ->name("api.v1.")
    ->middleware(["api", "App\Http\Middleware\AuthenticateFirebaseToken"])
    ->group(function () {
        /*
    |--------------------------------------------------------------------------
    | Video Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("videos")
            ->name("videos.")
            ->group(function () {
                // Public video endpoints
                Route::get("/", [V1VideoController::class, "index"])->name(
                    "index",
                );
                Route::get("/trending", [
                    V1VideoController::class,
                    "trending",
                ])->name("trending");
                Route::get("/search", [
                    V1VideoController::class,
                    "search",
                ])->name("search");
                Route::get("/{id}", [V1VideoController::class, "show"])->name(
                    "show",
                );

                // Category-specific videos
                Route::get("/category/{categoryId}", [
                    V1VideoController::class,
                    "byCategory",
                ])->name("byCategory");

                // Video interactions (require auth)
                Route::post("/{id}/view", [
                    V1VideoController::class,
                    "incrementView",
                ])->name("incrementView");
                Route::post("/{id}/like", [
                    V1VideoController::class,
                    "toggleLike",
                ])->name("toggleLike");
                Route::get("/{id}/like-status", [
                    V1VideoController::class,
                    "getLikeStatus",
                ])->name("likeStatus");

                // User-specific video lists
                Route::get("/liked/me", [
                    V1VideoController::class,
                    "likedVideos",
                ])->name("liked");
                Route::get("/history/me", [
                    V1VideoController::class,
                    "watchHistory",
                ])->name("history");

                // Video management (require auth & ownership)
                Route::post("/", [V1VideoController::class, "store"])->name(
                    "store",
                );
                Route::put("/{id}", [V1VideoController::class, "update"])->name(
                    "update",
                );
                Route::delete("/{id}", [
                    V1VideoController::class,
                    "destroy",
                ])->name("destroy");
                Route::patch("/{id}/status", [
                    V1VideoController::class,
                    "updateStatus",
                ])->name("updateStatus");

                // Audio conversion endpoint (require auth)
                Route::post("/{id}/download-audio", [
                    V1VideoController::class,
                    "downloadAudio",
                ])->name("downloadAudio");

                // Recommendation endpoints
                Route::get("/recommendations", [
                    V1VideoController::class,
                    "recommendations",
                ])->name("recommendations");
                Route::get("/{id}/related", [
                    V1VideoController::class,
                    "related",
                ])->name("related");
            });

        /*
    |--------------------------------------------------------------------------
    | Channel Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("channels")
            ->name("channels.")
            ->group(function () {
                // Public channel endpoints
                Route::get("/", [V1ChannelController::class, "index"])->name(
                    "index",
                );
                Route::get("/search", [
                    V1ChannelController::class,
                    "search",
                ])->name("search");

                // User-specific channel lists (MUST be before /{id} to avoid wildcard capture)
                Route::get("/me", [
                    V1ChannelController::class,
                    "myChannels",
                ])->name("myChannels");
                Route::get("/subscriptions/me", [
                    V1ChannelController::class,
                    "subscriptions",
                ])->name("subscriptions");
                Route::get("/feed/subscriptions", [
                    V1ChannelController::class,
                    "subscriptionFeed",
                ])->name("subscriptionFeed");

                // Wildcard routes (after specific routes)
                Route::get("/{id}", [V1ChannelController::class, "show"])->name(
                    "show",
                );
                Route::get("/{id}/videos", [
                    V1ChannelController::class,
                    "videos",
                ])->name("videos");

                // Channel interactions (require auth)
                Route::post("/{id}/subscribe", [
                    V1ChannelController::class,
                    "toggleSubscription",
                ])->name("subscribe");

                // Channel management (require auth & ownership)
                Route::post("/", [V1ChannelController::class, "store"])->name(
                    "store",
                );
                Route::put("/{id}", [
                    V1ChannelController::class,
                    "update",
                ])->name("update");
                Route::delete("/{id}", [
                    V1ChannelController::class,
                    "destroy",
                ])->name("destroy");
            });

        /*
    |--------------------------------------------------------------------------
    | Category Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("categories")
            ->name("categories.")
            ->group(function () {
                Route::get("/", [V1CategoryController::class, "index"])->name(
                    "index",
                );
                Route::get("/{id}", [
                    V1CategoryController::class,
                    "show",
                ])->name("show");
                Route::get("/{id}/videos", [
                    V1CategoryController::class,
                    "videos",
                ])->name("videos");
            });

        /*
    |--------------------------------------------------------------------------
    | Comment Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("comments")
            ->name("comments.")
            ->group(function () {
                // Get comments for a video
                Route::get("/video/{videoId}", [
                    V1CommentController::class,
                    "index",
                ])->name("index");

                // Create comment (requires auth)
                Route::post("/", [V1CommentController::class, "store"])->name(
                    "store",
                );

                // Create reply to comment (requires auth)
                Route::post("/{id}/reply", [
                    V1CommentController::class,
                    "reply",
                ])->name("reply");

                // Update comment (requires auth, owner only)
                Route::put("/{id}", [
                    V1CommentController::class,
                    "update",
                ])->name("update");

                // Delete comment (requires auth, owner only)
                Route::delete("/{id}", [
                    V1CommentController::class,
                    "destroy",
                ])->name("destroy");

                // Like/unlike comment (requires auth)
                Route::post("/{id}/like", [
                    V1CommentController::class,
                    "toggleLike",
                ])->name("toggleLike");

                // Get users who liked a comment
                Route::get("/{id}/likes", [
                    V1CommentController::class,
                    "likes",
                ])->name("likes");

                // Get replies for a comment
                Route::get("/{id}/replies", [
                    V1CommentController::class,
                    "replies",
                ])->name("replies");
            });

        /*
    |--------------------------------------------------------------------------
    | Watch History Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("watch-history")
            ->name("watch-history.")
            ->group(function () {
                // Get user's watch history (requires auth)
                Route::get("/", [
                    V1WatchHistoryController::class,
                    "index",
                ])->name("index");

                // Save watch progress (requires auth)
                Route::post("/", [
                    V1WatchHistoryController::class,
                    "store",
                ])->name("store");

                // Get watch position for a video (for resume) (requires auth)
                Route::get("/video/{videoId}", [
                    V1WatchHistoryController::class,
                    "show",
                ])->name("show");

                // Clear all watch history (requires auth)
                Route::delete("/", [
                    V1WatchHistoryController::class,
                    "destroyAll",
                ])->name("destroyAll");

                // Remove specific video from history (requires auth)
                Route::delete("/video/{videoId}", [
                    V1WatchHistoryController::class,
                    "destroy",
                ])->name("destroy");

                // Get recent watch history (requires auth)
                Route::get("/recent", [
                    V1WatchHistoryController::class,
                    "recent",
                ])->name("recent");

                // Get continue watching list (requires auth)
                Route::get("/continue", [
                    V1WatchHistoryController::class,
                    "continueWatching",
                ])->name("continue");
            });

        /*
    |--------------------------------------------------------------------------
    | Report Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("reports")
            ->name("reports.")
            ->group(function () {
                // Submit a report (requires auth)
                Route::post("/", [V1ReportController::class, "store"])->name(
                    "store",
                );

                // Get my reports (requires auth)
                Route::get("/my-reports", [
                    V1ReportController::class,
                    "myReports",
                ])->name("myReports");

                // Get report details (requires auth)
                Route::get("/{id}", [V1ReportController::class, "show"])->name(
                    "show",
                );

                // Get available report reasons (no auth required)
                Route::get("/reasons", [V1ReportController::class, "reasons"])
                    ->name("reasons")
                    ->withoutMiddleware([
                        "App\Http\Middleware\AuthenticateFirebaseToken",
                    ]);
            });

        /*
    |--------------------------------------------------------------------------
    | Admin Routes (Requires Admin Privileges)
    |--------------------------------------------------------------------------
    | Note: Add admin middleware in production
    */
        Route::prefix("admin")
            ->name("admin.")
            ->group(function () {
                // Admin Video Management
                Route::prefix("videos")
                    ->name("videos.")
                    ->group(function () {
                        Route::get("/pending", [
                            V1VideoController::class,
                            "getPendingVideos",
                        ])->name("pending");
                        Route::post("/{id}/approve", [
                            V1VideoController::class,
                            "approveVideo",
                        ])->name("approve");
                        Route::post("/{id}/reject", [
                            V1VideoController::class,
                            "rejectVideo",
                        ])->name("reject");
                    });

                // Admin Channel Management
                Route::prefix("channels")
                    ->name("channels.")
                    ->group(function () {
                        Route::get("/pending", [
                            V1ChannelController::class,
                            "getPendingChannels",
                        ])->name("pending");
                        Route::post("/{id}/approve", [
                            V1ChannelController::class,
                            "approveChannel",
                        ])->name("approve");
                        Route::post("/{id}/reject", [
                            V1ChannelController::class,
                            "rejectChannel",
                        ])->name("reject");
                        Route::delete("/{id}", [
                            V1ChannelController::class,
                            "deleteChannel",
                        ])->name("delete");
                    });

                // Admin Comment Management
                Route::prefix("comments")
                    ->name("comments.")
                    ->group(function () {
                        Route::get("/pending", [
                            V1CommentController::class,
                            "getPendingComments",
                        ])->name("pending");
                        Route::post("/{id}/approve", [
                            V1CommentController::class,
                            "approveComment",
                        ])->name("approve");
                        Route::post("/{id}/reject", [
                            V1CommentController::class,
                            "rejectComment",
                        ])->name("reject");
                        Route::delete("/{id}", [
                            V1CommentController::class,
                            "deleteComment",
                        ])->name("delete");
                    });

                // Admin Report Management
                Route::prefix("reports")
                    ->name("reports.")
                    ->group(function () {
                        Route::get("/all", [
                            V1ReportController::class,
                            "getAllReports",
                        ])->name("all");
                        Route::post("/{id}/resolve", [
                            V1ReportController::class,
                            "resolveReport",
                        ])->name("resolve");
                        Route::post("/{id}/dismiss", [
                            V1ReportController::class,
                            "dismissReport",
                        ])->name("dismiss");
                        Route::post("/{id}/delete-video", [
                            V1ReportController::class,
                            "deleteReportedVideo",
                        ])->name("deleteVideo");
                    });

                // Admin Ad Management
                Route::prefix("ads")
                    ->name("ads.")
                    ->group(function () {
                        Route::get("/all", [
                            V1AdController::class,
                            "getAllAds",
                        ])->name("all");
                        Route::post("/", [
                            V1AdController::class,
                            "store",
                        ])->name("store");
                        Route::put("/{id}", [
                            V1AdController::class,
                            "update",
                        ])->name("update");
                        Route::delete("/{id}", [
                            V1AdController::class,
                            "destroy",
                        ])->name("delete");
                        Route::get("/{id}/analytics", [
                            V1AdController::class,
                            "analytics",
                        ])->name("analytics");
                    });
            });

        // Public Ad Endpoints (for mobile app)
        Route::prefix("ads")
            ->name("ads.")
            ->group(function () {
                Route::get("/", [V1AdController::class, "index"])->name(
                    "index",
                );
                Route::get("/carousel", [
                    V1AdController::class,
                    "carousel",
                ])->name("carousel");
                Route::get("/videos", [V1AdController::class, "videos"])->name(
                    "videos",
                );
                Route::get("/images", [V1AdController::class, "images"])->name(
                    "images",
                );
                Route::get("/type/{type}", [
                    V1AdController::class,
                    "byType",
                ])->name("byType");
                Route::get("/{id}", [V1AdController::class, "show"])->name(
                    "show",
                );
                Route::post("/{id}/impression", [
                    V1AdController::class,
                    "recordImpression",
                ])->name("impression");
                Route::post("/{id}/click", [
                    V1AdController::class,
                    "recordClick",
                ])->name("click");
            });

        /*
    |--------------------------------------------------------------------------
    | User Profile Routes
    |--------------------------------------------------------------------------
    */
        Route::prefix("user")
            ->name("user.")
            ->group(function () {
                // Get current user profile (includes admin status)
                Route::get("/me", [V1UserController::class, "me"])->name("me");

                // Update current user profile
                Route::put("/me", [
                    V1UserController::class,
                    "updateProfile",
                ])->name("update");
            });
    });
