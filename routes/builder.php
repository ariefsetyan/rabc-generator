<?php

use Illuminate\Support\Facades\Route;
use Arpro\RabcGenerator\Http\Controllers\Builder\BuilderController;

Route::get('/basic', [BuilderController::class, 'form'])->name('builder.form');
Route::post('/basic/create', [BuilderController::class, 'generate'])->name('builder.create');
Route::get('/', [BuilderController::class, 'formjs'])->name('generate.form');
Route::post('/create', [BuilderController::class, 'generatejs'])->name('generate.create');

