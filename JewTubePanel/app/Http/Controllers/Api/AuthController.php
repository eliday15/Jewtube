<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{

    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function login(Request $request)
    {
        // Verificar si ya está autenticado
        if (!$this->authService->checkNotLoggedIn()) {
            return redirect('/dashboard');
        }
        
        // Validar los datos del formulario
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Intentar autenticar al usuario
        if (Auth::attempt($request->only('email', 'password'))) {
            $redirect = $request->input('redirect');
            return redirect($redirect ?? '/dashboard'); // Redirigir al dashboard u otra página
        }

        // Si falla la autenticación, devolver con errores
        return redirect()->back()->withErrors([
            'email' => __('messages.incorrect_password'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        
        return redirect('/login');
    }
}
