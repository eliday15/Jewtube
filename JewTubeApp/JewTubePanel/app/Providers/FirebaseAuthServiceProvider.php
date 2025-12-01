<?php

namespace App\Providers;

use App\Auth\FirebaseUserProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Kreait\Firebase\Contract\Auth as FirebaseAuth;

class FirebaseAuthServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Auth::provider('firebase', function ($app, array $config) {
            $firebaseAuth = $app->make(FirebaseAuth::class);
            return new FirebaseUserProvider($firebaseAuth, $config['model']);
        });
    }

    public function register()
    {
        //
    }
}