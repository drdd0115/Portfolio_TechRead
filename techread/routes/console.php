<?php

use App\Models\ArticleFetchRun;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune', [
    '--model' => [ArticleFetchRun::class],
])
    ->dailyAt('03:00')
    ->withoutOverlapping(10);
