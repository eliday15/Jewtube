<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\NormalUser;
use App\Services\Api\CategoryService;
use App\Services\Api\S3Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    protected $categoryService;
    protected $s3Service;
    public function __construct(CategoryService $categoryService, S3Service $s3Service)
    {
        $this->categoryService = $categoryService;
        $this->s3Service = $s3Service;
    }

    public function newCategory(Request $request)
    {
        // Validar los datos del formulario
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'enabled' => 'required|boolean',
        ]);
        $data['id'] = uniqid();

        // Verificar que la categoría no exista
        if ($this->categoryService->getCategoryByName($data['name'])) {
            return back()->with(['error' => 'La categoría ya existe']);
        }

        // Crear la categoría
        $category = $this->categoryService->createCategory($data);

        // Clear cache after creating category
        self::clearCategoriesCache();

        return back()->with(['success' => 'Categoría creada correctamente', 'category' => $category]);
    }

    /*
    Update a category
    */
    public function updateCategory(int $id, Request $request)
    {
        try {
            // Validar solo los campos presentes en la solicitud
            $data = $request->validate([
                'name' => 'sometimes|string|max:255',
                'enabled' => 'sometimes|boolean',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        // Actualizar solo los campos presentes
        try {
            $category = $this->categoryService->updateCategory($id, $data);

            // Clear cache after updating category
            self::clearCategoriesCache();

            return back()->with(['success' => 'Category updated successfully', 'category' => $category]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return back()->with(['error' => 'Error updating category']);
        }
    }

    /*
    Delete a category
    */
    public function deleteCategory(int $id)
    {
        try {
            // Delete the trailer file from S3 and all episodes
            $courses = $this->categoryService->getCoursesByCategory($id);
            foreach ($courses as $course) {
                $deleted = $this->s3Service->deleteFile(filePath: $course->thumbnail_path);
                $deleted = $this->s3Service->deleteFile(filePath: $course->inside_thumbnail_path);
                $deleted = $this->s3Service->deleteFile(filePath: $course->trailer_path);
                foreach ($course->episodes as $episode) {
                    $deleted = $this->s3Service->deleteFile(filePath: $episode->video_path);
                    $deleted = $this->s3Service->deleteFile($episode->thumbnail_path);
                }
            }

            $this->categoryService->deleteCategory($id);

            // Clear cache after deleting category
            self::clearCategoriesCache();

            return back()->with(['success' => 'Category deleted successfully']);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return back()->with(['error' => 'Error deleting category']);
        }
    }

    /*
    Fetch all categories - OPTIMIZED (instant from MySQL)
    */
    public function fetchAllCategories()
    {
        try {
            // Cache categories for 1 hour (MySQL query is fast)
            $categories = Cache::remember('categories_enabled_v2', 3600, function () {
                return \App\Models\CourseCategory::where('enabled', true)
                    ->get()
                    ->toArray();
            });

            return response()->json(['success' => true, 'categories' => $categories]);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json(['error' => 'Error fetching categories'], 500);
        }
    }

    /*
    Clear categories cache (call when categories are updated)
    */
    public static function clearCategoriesCache()
    {
        Cache::forget('categories_enabled_v2');
    }
}
