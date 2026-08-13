<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\ArticleFetchController;
use App\Http\Controllers\Api\AuthenticatedUserController;
use App\Http\Controllers\Api\AuthenticatedUserDeletionController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // React側のルーティングで画面を切り替えるため、主要画面は同じBladeを返す
    Route::view('/', 'app')->name('home');
    Route::view('/articles', 'app')->name('articles.index');
    Route::view('/articles/{article}', 'app')->name('article.show');
});

Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/user', AuthenticatedUserController::class)
        ->name('api.user.show');

    Route::delete('/user', AuthenticatedUserDeletionController::class)
        ->middleware('throttle:account-deletion')
        ->name('api.user.destroy');

    Route::get('/articles', [ArticleController::class, 'index'])
        ->name('api.articles.index');

    Route::get('/articles/{article}', [ArticleController::class, 'show'])
        ->name('api.articles.show');

    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('api.categories.index');

    Route::patch('/articles/{article}/user-state', [ArticleController::class, 'updateUserState'])
        ->name('api.articles.user-state.update');

    Route::post('/article-fetch-runs', [ArticleFetchController::class, 'store'])
        ->middleware('throttle:article-fetch')
        ->name('api.article-fetch-runs.store');

    Route::get('/article-fetch-runs/active', [ArticleFetchController::class, 'active'])
        ->middleware('throttle:article-fetch-status')
        ->name('api.article-fetch-runs.active');

    Route::get('/article-fetch-runs/{articleFetchRun}', [ArticleFetchController::class, 'show'])
        ->middleware('throttle:article-fetch-status')
        ->name('api.article-fetch-runs.show');
});

require __DIR__.'/settings.php';
