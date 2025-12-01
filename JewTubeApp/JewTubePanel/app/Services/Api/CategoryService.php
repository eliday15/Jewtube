<?php

namespace App\Services\Api;

use App\Models\Category;
use App\Models\Course;

class CategoryService
{
    // Crear una categoría
    public function createCategory(array $data)
    {
        return Category::create($data);
    }

    // Actualizar una categoría
    public function updateCategory(int $category_id, array $data)
    {
        $category = Category::findOrFail($category_id);
        $category->update($data);
        return $category;
    }

    // Eliminar una categoría
    public function deleteCategory(int $category_id)
    {
        $category = Category::findOrFail($category_id);
        $category->delete();
    }

    // Obtener una categoría por su ID
    public function getCategoryById(int $category_id)
    {
        return Category::find($category_id);
    }

    // Obtener categoría por nombre
    public function getCategoryByName(string $categoryName)
    {
        return Category::where('name', $categoryName)->first();
    }

    // Obtener cursos de una categoría
    public function getCoursesByCategory(int $category_id)
    {
        return Course::where('category_id', $category_id)->get();
    }

    // Obtener todas las categorías
    public function getAllCategories()
    {
        return Category::all();
    }
}
