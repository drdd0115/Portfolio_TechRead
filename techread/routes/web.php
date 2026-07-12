<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

// Route::middleware(['auth', 'verified'])->group(function () {
Route::middleware(['auth'])->group(function () {
    Route::view('/', 'app')->name('home');
    Route::view('/articles', 'app')->name('articles.index');
    Route::view('/articles/{article}', 'app')->name('article.show');
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index'])
        ->name('api.articles.index');

    Route::get('/articles/{article}', [ArticleController::class, 'show'])
        ->name('api.articles.show');

    Route::patch('/articles/{article}/user-state', [ArticleController::class, 'updateUserState'])
        ->name('api.articles.user-state.update');

    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('api.categories.index');
});

require __DIR__.'/settings.php';
