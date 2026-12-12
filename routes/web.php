<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

/*
| Sitio público: SOLO lectura (GET). Los visitantes no pueden modificar nada.
*/
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/buscar', SearchController::class)->name('search');
    Route::get('/temas/{topic}', [TopicController::class, 'show'])->name('topics.show');
    Route::get('/aprende/{post}', [PostController::class, 'show'])->name('posts.show');
});

/*
| Acceso del administrador. No hay registro público.
*/
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::resource('temas', Admin\TopicController::class)->except('show')->parameters(['temas' => 'topic'])->names('topics');
    Route::resource('publicaciones', Admin\PostController::class)->except('show')->parameters(['publicaciones' => 'post'])->names('posts');
    Route::post('/imagenes', Admin\ImageUploadController::class)->middleware('throttle:30,1')->name('images.store');
});
