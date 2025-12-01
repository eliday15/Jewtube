<?php

namespace App\Services\Api;

use FFMpeg\FFMpeg;

class VideoService
{
    public function getVideoDuration($filePath)
    {
        // Comando FFmpeg para obtener la duración en formato de horas:minutos:segundos
        $command = "ffmpeg -i $filePath 2>&1 | grep Duration | awk '{print $2}' | tr -d ,";
        $durationOutput = shell_exec($command);

        if ($durationOutput) {
            list($hours, $minutes, $seconds) = explode(':', $durationOutput);
            $totalSeconds = ($hours * 3600) + ($minutes * 60) + (float) $seconds;

            // Convertir a milisegundos
            return (int) ($totalSeconds * 1000);
        }

        throw new \Exception('No se pudo obtener la duración del video.');
    }
}
