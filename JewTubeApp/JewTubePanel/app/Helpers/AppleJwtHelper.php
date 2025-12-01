<?php

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Carbon\Carbon;

class AppleJwtHelper
{
    public static function generateToken()
    {
        $keyId = env('APPLE_KEY_ID'); // ID de la clave
        $teamId = env('APPLE_TEAM_ID'); // Issuer ID (Team ID)
        $keyPath = storage_path('app/apple/'.env('APPLE_KEY_NAME').'.p8'); // Ruta del archivo .p8

        $privateKey = file_get_contents($keyPath);

        $payload = [
            'iss' => $teamId,
            'iat' => Carbon::now()->timestamp,
            'exp' => Carbon::now()->addMinutes(20)->timestamp,
            'aud' => 'appstoreconnect-v1',
        ];

        return JWT::encode($payload, $privateKey, 'ES256', $keyId);
    }
}
