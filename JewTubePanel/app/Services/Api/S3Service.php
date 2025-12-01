<?php

namespace App\Services\Api;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use FFMpeg\FFMpeg;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class S3Service
{
    private $s3Client;
    private $bucket;

    public function __construct()
    {
        // Use AWS_VIDEOS credentials for video/avatar uploads
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => env('AWS_VIDEOS_DEFAULT_REGION', env('AWS_DEFAULT_REGION')),
            'credentials' => [
                'key' => env('AWS_VIDEOS_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID')),
                'secret' => env('AWS_VIDEOS_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY')),
            ],
        ]);

        // Use videos bucket for media content
        $this->bucket = env('AWS_VIDEOS_BUCKET', env('AWS_BUCKET'));
    }

    public function uploadFile($file, $path, $contentType = null)
    {
        try {
            // Handle both file uploads and raw content
            if (is_string($file)) {
                // Raw content
                $content = $file;
            } else {
                // File upload (UploadedFile instance)
                $content = file_get_contents($file->getRealPath());
            }

            // Use direct S3 putObject for faster uploads (especially for small files like avatars)
            // Note: No ACL needed - bucket uses CloudFront for public access
            $params = [
                'Bucket' => $this->bucket,
                'Key' => $path,
                'Body' => $content,
            ];

            if ($contentType) {
                $params['ContentType'] = $contentType;
            }

            $result = $this->s3Client->putObject($params);

            if ($result) {
                // Return CloudFront URL
                $cdnUrl = env('AWS_VIDEOS_CUSTOM_URL');
                return rtrim($cdnUrl, '/') . '/' . $path;
            }

            throw new \Exception('Failed to upload to S3');
        } catch (AwsException $e) {
            \Log::error('S3 upload failed (AWS): ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getAwsErrorMessage());
        } catch (\Exception $e) {
            \Log::error('S3 upload failed: ' . $e->getMessage());
            throw new \Exception('Failed to upload file to S3: ' . $e->getMessage());
        }
    }

    public function deleteFile($filePath)
    {
        try {
            // Use s3_videos disk for video content (CloudFront-enabled bucket)
            return Storage::disk('s3_videos')->delete($filePath);
        } catch (\Exception $e) {
            \Log::error('S3 delete failed: ' . $e->getMessage());
            // Don't throw exception on delete, just log and return false
            return false;
        }
    }

    // Método para generar un enlace temporal
    public function generateTemporaryUrl(string $key, string $expiration = '5 minutes'): ?string
    {
        try {
            $cmd = $this->s3Client->getCommand('GetObject', [
                'Bucket' => $this->bucket,
                'Key' => $key,
            ]);

            $request = $this->s3Client->createPresignedRequest($cmd, $expiration);
            $url = (string) $request->getUri();

            return $url;
        } catch (AwsException $e) {
            // Manejo de errores
            logger()->error('Error generando enlace temporal: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Convierte una cadena de tiempo en minutos.
     *
     * @param string $timeString Cadena de tiempo (e.g., '5 minutes', '2 hours').
     * @param int $maxMinutes Tiempo máximo permitido en minutos (opcional).
     * @return int|null Tiempo en minutos, o null si la cadena es inválida.
     * @throws InvalidArgumentException Si la cadena es inválida o excede el tiempo máximo.
     */
    function parseTimeToMinutes(string $timeString, int $maxMinutes = 1440): int
    {
        // Dividir la cadena en número y unidad
        $parsedTime = explode(' ', strtolower($timeString));

        // Validar formato correcto
        if (count($parsedTime) !== 2 || !is_numeric($parsedTime[0])) {
            throw new InvalidArgumentException('Invalid time format. ' . $timeString);
        }

        $timeValue = (int)$parsedTime[0];
        $timeUnit = $parsedTime[1];

        // Convertir a minutos según la unidad
        switch ($timeUnit) {
            case 'minute':
            case 'minutes':
                $timeInMinutes = $timeValue;
                break;
            case 'hour':
            case 'hours':
                $timeInMinutes = $timeValue * 60;
                break;
            case 'day':
            case 'days':
                $timeInMinutes = $timeValue * 1440; // 24 * 60
                break;
            default:
                throw new InvalidArgumentException('Invalid time unit.');
        }

        // Validar contra el máximo permitido
        if ($timeInMinutes > $maxMinutes) {
            throw new InvalidArgumentException('Time exceeds maximum allowed duration.');
        }

        return $timeInMinutes;
    }
}
