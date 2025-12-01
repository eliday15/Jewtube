<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthService
{

    /**
     * Check if the user is not logged in.
     *
     * @param string $guard
     * @return bool
     */
    public function checkNotLoggedIn($guard = 'web'): bool
    {
        return !Auth::guard($guard)->check();
    }

    public function getRedirectUrl($url, $queryString)
    {
        $relativeUrl = parse_url($url, PHP_URL_PATH); // Extrae solo la ruta relativa

        // Construir la URL relativa con los parámetros GET
        $redirectUrl = $relativeUrl;
        if ($queryString) {
            $redirectUrl .= '?' . $queryString; // Agregar los parámetros GET
        }

        return $redirectUrl;
    }
}
