<?php

namespace App\Services\Api;

use App\Models\Episode;

class EpisodeService
{
    // Crear un episodio
    public function createEpisode(array $data)
    {
        return Episode::create($data);
    }

    // Actualizar un episodio
    public function updateEpisode(int $episode_id, array $data)
    {
        $episode = Episode::findOrFail($episode_id);
        $episode->update($data);
        return $episode;
    }

    // Eliminar un episodio
    public function deleteEpisode(int $episode_id)
    {
        $episode = Episode::findOrFail($episode_id);
        $episode->delete();
    }

    // Obtener un episodio por su ID
    public function getEpisodeById(int $episode_id)
    {
        return Episode::findOrFail($episode_id);
    }

    // Obtener episodios por título
    public function getEpisodesByTitle(string $title)
    {
        return Episode::where('title', 'LIKE', "%$title%")->get();
    }

    // Obtener todos los episodios
    public function getAllEpisodes()
    {
        return Episode::all();
    }

    // Obtener episodios asociados a un curso
    public function getEpisodesByCourseId(int $course_id)
    {
        return Episode::where('course_id', $course_id)->get();
    }

    // Alias for getEpisodesByCourseId for compatibility
    public function getEpisodesByCourse($course_id)
    {
        return $this->getEpisodesByCourseId($course_id);
    }

    // Alias for getEpisodeById for compatibility
    public function getEpisode($episode_id)
    {
        return $this->getEpisodeById($episode_id);
    }
}
