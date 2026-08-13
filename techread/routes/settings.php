<?php

use Illuminate\Support\Facades\Route;

// 設定画面はユーザー固有情報を扱うため、認証済みユーザーだけにReact共通Viewを返す
Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::view('settings/profile', 'app')
        ->name('profile.edit');

    Route::view('settings/security', 'app')
        ->name('security.edit');
});
