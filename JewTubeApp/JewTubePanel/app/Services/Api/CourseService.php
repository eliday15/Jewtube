<?php

namespace App\Services\Api;

use App\Models\Category;
use App\Models\Course;
use App\Models\Episode;

class CourseService
{
    // Crear un curso
    public function createCourse(array $data)
    {
        return Course::create($data);
    }

    // Actualizar un curso
    public function updateCourse(int $course_id, array $data)
    {
        $course = Course::findOrFail($course_id);
        $course->update($data);
        return $course;
    }

    // Eliminar un curso
    public function deleteCourse(int $course_id)
    {
        $course = Course::findOrFail($course_id);
        $course->delete();
    }

    // Agregar un episodio a un curso
    public function addEpisode(int $course_id, array $data)
    {
        $course = Course::findOrFail($course_id);
        return $course->episodes()->create($data);
    }

    // Eliminar un episodio de un curso
    public function deleteEpisode(int $episodeId)
    {
        $episode = Episode::find($episodeId);
        $episode->delete();
    }

    public function getCourseWithoutEpisodes(int $course_id)
    {
        return Course::find($course_id);
    }

    // Obtener un curso con sus episodios
    public function getCourseWithEpisodes(int $course_id)
    {
        $course = Course::findOrFail($course_id);
        $course->episodes = $course->orderedEpisodes(); // Usamos el método custom del modelo
        return $course;
    }

    public function getAllCoursesWithoutEpisodes()
    {
        return Course::get();
    }

    // Obtener todos los cursos con sus episodios
    public function getAllCoursesWithEpisodes()
    {
        $courses = Course::all();
        foreach ($courses as $course) {
            $course->episodes = $course->orderedEpisodes(); // Ordenamos episodios en cada curso
        }
        return $courses;
    }

    // Get all courses (alias for getAllCoursesWithoutEpisodes)
    public function getAllCourses()
    {
        return $this->getAllCoursesWithoutEpisodes();
    }
}
