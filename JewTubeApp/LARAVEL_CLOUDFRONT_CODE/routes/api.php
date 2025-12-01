<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Course routes
    Route::prefix('courses')->group(function () {
        Route::get('/fetch', [CourseController::class, 'fetchCourses']);
        Route::get('/categories', [CategoryController::class, 'fetchCategories']);
    });
    
    // Episode routes
    Route::prefix('episodes')->group(function () {
        Route::get('/fetch/{courseId}', [CourseController::class, 'fetchEpisodes']);
        Route::post('/generateVideoUrl', [CourseController::class, 'generateVideoUrl']);
    });
    
    // Trailer route
    Route::post('/generateTrailerUrl', [CourseController::class, 'generateTrailerUrl']);
    
    // Admin only routes
    Route::middleware('admin')->group(function () {
        Route::post('/courses/migrate-urls', [CourseController::class, 'migrateUrls']);
    });
});