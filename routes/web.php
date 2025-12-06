<?php

use Illuminate\Support\Facades\Route;
use Arpro\RabcGenerator\Http\Controllers\UsersController;
use Arpro\RabcGenerator\Http\Controllers\MenusController;
use Arpro\RabcGenerator\Http\Controllers\RolesController;
use Arpro\RabcGenerator\Http\Controllers\PermissionsController;
use Arpro\RabcGenerator\Http\Controllers\AksesRoleController;

// RACB Routes - User Management
Route::resource('users', UsersController::class);

// RACB Routes - Menu Management
Route::resource('menus', MenusController::class);

// RACB Routes - Role Management
Route::resource('roles', RolesController::class);

// RACB Routes - Permission Management
Route::resource('permissions', PermissionsController::class);

// RACB Routes - Role Access Management
Route::prefix('akses-roles')->group(function () {
    Route::get('/', [AksesRoleController::class, 'index'])->name('aksesRole.index');
    Route::get('get_data/{id}', [AksesRoleController::class, 'get_data'])->name('aksesRole.data');
    Route::put('/update/{id}', [AksesRoleController::class, 'update'])->name('aksesRole.update');
});

