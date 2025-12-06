<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix untuk semua route RACB (Role, Access Control Base)
    |
    */
    'route_prefix' => env('RACB_ROUTE_PREFIX', 'racb'),

    /*
    |--------------------------------------------------------------------------
    | Builder Route Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix untuk route generator/builder
    |
    */
    'builder_prefix' => env('RACB_BUILDER_PREFIX', 'builder'),

    /*
    |--------------------------------------------------------------------------
    | Menu Cache Time
    |--------------------------------------------------------------------------
    |
    | Waktu cache untuk menu (dalam menit)
    |
    */
    'menu_cache_time' => env('RACB_MENU_CACHE_TIME', 60),

    /*
    |--------------------------------------------------------------------------
    | Administrator Role Name
    |--------------------------------------------------------------------------
    |
    | Nama role untuk administrator (super admin)
    |
    */
    'administrator_role' => env('RACB_ADMINISTRATOR_ROLE', 'administrator'),

    /*
    |--------------------------------------------------------------------------
    | Admin Role Name
    |--------------------------------------------------------------------------
    |
    | Nama role untuk admin (dengan batasan tertentu)
    |
    */
    'admin_role' => env('RACB_ADMIN_ROLE', 'admin'),

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | Model User yang digunakan oleh aplikasi
    |
    */
    'user_model' => env('RACB_USER_MODEL', \App\Models\User::class),
];

