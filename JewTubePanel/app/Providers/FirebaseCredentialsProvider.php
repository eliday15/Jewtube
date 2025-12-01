<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * FirebaseCredentialsProvider
 *
 * This provider ensures Firebase credentials are properly loaded before
 * the kreait/laravel-firebase package initializes. It supports both:
 * 1. JSON credentials from environment variable (Docker/Coolify)
 * 2. Traditional file path (local development)
 *
 * This runs BEFORE FirebaseServiceProvider to ensure credentials are available.
 */
class FirebaseCredentialsProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * This method runs very early in the Laravel bootstrap process,
     * before most other service providers.
     */
    public function register()
    {
        // Create a temporary file with credentials if JSON env var is set
        // This ensures kreait package can load credentials even in Docker environments
        // Try multiple methods to get the env var (Coolify literal mode compatibility)
        $credentialsJson = env('FIREBASE_CREDENTIALS_JSON')
            ?? getenv('FIREBASE_CREDENTIALS_JSON')
            ?? $_ENV['FIREBASE_CREDENTIALS_JSON']
            ?? $_SERVER['FIREBASE_CREDENTIALS_JSON']
            ?? null;

        if ($credentialsJson) {
            $decoded = json_decode($credentialsJson, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                // Validate essential fields
                if (!isset($decoded['type']) || !isset($decoded['project_id']) || !isset($decoded['private_key'])) {
                    \Illuminate\Support\Facades\Log::error('Firebase credentials JSON missing required fields', [
                        'has_type' => isset($decoded['type']),
                        'has_project_id' => isset($decoded['project_id']),
                        'has_private_key' => isset($decoded['private_key']),
                    ]);
                    return;
                }

                // When set as "literal" in Coolify, the JSON should already have proper formatting
                // Only convert if we detect double-escaped newlines (\\n instead of \n)
                if (isset($decoded['private_key'])) {
                    $pk = $decoded['private_key'];

                    // Check if private key has the correct format
                    $hasBegin = strpos($pk, '-----BEGIN PRIVATE KEY-----') !== false;
                    $hasEnd = strpos($pk, '-----END PRIVATE KEY-----') !== false;
                    $hasActualNewlines = strpos($pk, "\n") !== false;
                    $hasEscapedNewlines = strpos($pk, '\\n') !== false;

                    \Illuminate\Support\Facades\Log::info('Private key format analysis', [
                        'has_begin_marker' => $hasBegin,
                        'has_end_marker' => $hasEnd,
                        'has_actual_newlines' => $hasActualNewlines,
                        'has_escaped_newlines' => $hasEscapedNewlines,
                        'first_50_chars' => substr($pk, 0, 50),
                    ]);

                    // Only try to fix if we detect escaped newlines and missing actual newlines
                    if ($hasEscapedNewlines && !$hasActualNewlines) {
                        $decoded['private_key'] = str_replace('\\n', "\n", $decoded['private_key']);
                        \Illuminate\Support\Facades\Log::info('Converted escaped newlines to actual newlines');
                    }

                    // Validate after potential conversion
                    if (!$hasBegin || !$hasEnd) {
                        \Illuminate\Support\Facades\Log::error('Private key missing BEGIN/END markers', [
                            'has_begin' => $hasBegin,
                            'has_end' => $hasEnd,
                            'key_preview' => substr($pk, 0, 100),
                        ]);
                    }
                }

                // Use Laravel's storage directory instead of /tmp for better permissions
                // storage/app is writable by the web server
                $storagePath = storage_path('app/firebase');

                // Ensure the firebase directory exists
                if (!is_dir($storagePath)) {
                    $created = @mkdir($storagePath, 0755, true);
                    if (!$created) {
                        \Illuminate\Support\Facades\Log::error('Failed to create Firebase storage directory', [
                            'path' => $storagePath,
                            'writable' => is_writable(dirname($storagePath)),
                        ]);
                        return;
                    }
                }

                // Verify directory is writable
                if (!is_writable($storagePath)) {
                    \Illuminate\Support\Facades\Log::error('Firebase storage directory is not writable', [
                        'path' => $storagePath,
                        'permissions' => substr(sprintf('%o', fileperms($storagePath)), -4),
                    ]);
                    return;
                }

                $tempPath = $storagePath . '/credentials_' . md5($credentialsJson) . '.json';

                // Write credentials to temp file with error handling
                try {
                    // Use JSON_UNESCAPED_SLASHES to ensure paths aren't escaped
                    // Use JSON_PRETTY_PRINT for readability (Firebase SDK doesn't care)
                    $jsonContent = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

                    $bytesWritten = file_put_contents($tempPath, $jsonContent);

                    if ($bytesWritten === false) {
                        throw new \Exception('file_put_contents returned false');
                    }

                    // Verify file was written successfully
                    if (!file_exists($tempPath)) {
                        throw new \Exception('File does not exist after writing');
                    }

                    // Verify file contains valid JSON
                    $verify = json_decode(file_get_contents($tempPath), true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw new \Exception('Written file contains invalid JSON: ' . json_last_error_msg());
                    }

                    // Override the environment variable to point to temp file
                    // This ensures kreait package can find the credentials
                    putenv("FIREBASE_CREDENTIALS={$tempPath}");
                    $_ENV['FIREBASE_CREDENTIALS'] = $tempPath;
                    $_SERVER['FIREBASE_CREDENTIALS'] = $tempPath;

                    // Also set GOOGLE_APPLICATION_CREDENTIALS as fallback
                    putenv("GOOGLE_APPLICATION_CREDENTIALS={$tempPath}");
                    $_ENV['GOOGLE_APPLICATION_CREDENTIALS'] = $tempPath;
                    $_SERVER['GOOGLE_APPLICATION_CREDENTIALS'] = $tempPath;

                    \Illuminate\Support\Facades\Log::info('Firebase credentials loaded from JSON env var', [
                        'temp_path' => $tempPath,
                        'bytes_written' => $bytesWritten,
                        'project_id' => $decoded['project_id'] ?? 'unknown',
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to write Firebase credentials file', [
                        'error' => $e->getMessage(),
                        'path' => $tempPath,
                        'directory_exists' => is_dir($storagePath),
                        'directory_writable' => is_writable($storagePath),
                    ]);
                }
            } else {
                \Illuminate\Support\Facades\Log::error('Failed to parse FIREBASE_CREDENTIALS_JSON', [
                    'error' => json_last_error_msg(),
                    'json_error_code' => json_last_error(),
                    'first_100_chars' => substr($credentialsJson, 0, 100),
                ]);
            }
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot()
    {
        //
    }
}
