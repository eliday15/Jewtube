<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Kreait\Firebase\Exception\AuthException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('platform.auth.login');
    }

    public function showRegister()
    {
        return view('platform.auth.register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'idToken' => 'required|string',
        ]);

        try {
            // Attempt to authenticate with Firebase ID token
            $credentials = ['idToken' => $request->idToken];

            if (Auth::guard('platform')->attempt($credentials)) {
                $request->session()->regenerate();

                return response()->json([
                    'success' => true,
                    'message' => 'Login successful',
                    'redirect' => route('platform.home')
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Authentication failed'
            ], 401);

        } catch (AuthException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Firebase token'
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
        }

        return redirect()->route('platform.home');
    }

    public function user(Request $request)
    {
        $user = Auth::guard('platform')->user();

        if ($user) {
            return response()->json([
                'success' => true,
                'user' => $user->toArray()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Not authenticated'
        ], 401);
    }
}