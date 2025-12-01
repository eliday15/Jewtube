<?php

return [
    App\Providers\FirebaseCredentialsProvider::class,  // Must load first to set up credentials
    App\Providers\AppServiceProvider::class,
    App\Providers\FirebaseAuthServiceProvider::class,
];
