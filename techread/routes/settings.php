<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::view('settings/profile', 'app')
        ->name('profile.edit');

    Route::view('settings/security', 'app')
        ->name('security.edit');
});
