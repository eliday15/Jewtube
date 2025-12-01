<?php

namespace App\Http\Controllers\Web;

use App\Services\AuthService;
use App\Services\Web\WebService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController
{
    
    protected $authService;
    protected $webService;

    public function __construct(AuthService $authService, WebService $webService)
    {
        $this->authService = $authService;
        $this->webService = $webService;
    }

    public function login(Request $request) {
        $notLoggedIn = $this->authService->checkNotLoggedIn('admin');
        if (!$notLoggedIn) return redirect('/dashboard');

        return view('login.login');
    }

}
