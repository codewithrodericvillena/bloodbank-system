<?php

return [

    /*
    | The first clinic admin account, created by `php artisan db:seed`.
    | Set these in .env (never commit real credentials).
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Clinic Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
