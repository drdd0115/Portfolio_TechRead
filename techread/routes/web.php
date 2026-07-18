<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

// Route::middleware(['auth', 'verified'])->group(function () {
Route::middleware(['auth'])->group(function () {
    // React側のルーティングで画面を切り替えるため、主要画面は同じBladeを返す
    Route::view('/', 'app')->name('home');
    Route::view('/articles', 'app')->name('articles.index');
    Route::view('/articles/{article}', 'app')->name('article.show');
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth'])->prefix('api')->group(function () {
    // MVPで必要な記事一覧・詳細・ユーザー別状態更新・feed取得のAPI
    Route::get('/articles', [ArticleController::class, 'index'])
        ->name('api.articles.index');

    Route::get('/articles/{article}', [ArticleController::class, 'show'])
        ->name('api.articles.show');

    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('api.categories.index');

    Route::patch('/articles/{article}/user-state', [ArticleController::class, 'updateUserState'])
        ->name('api.articles.user-state.update');

    Route::post('/articles/fetch', [ArticleController::class, 'fetch']);
});

require __DIR__.'/settings.php';
