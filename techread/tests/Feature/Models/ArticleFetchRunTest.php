<?php

use App\Enums\ArticleFetchStatus;
use App\Models\ArticleFetchRun;

// 保存期間の境界と実行中レコードの保護を同時に保証する
it('prunes only completed article fetch runs older than 30 days', function () {
    $this->travelTo(now()->setDate(2026, 7, 28)->setTime(12, 0));

    $expiredSucceededRun = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Succeeded,
        'finished_at' => now()->subDays(31),
    ]);

    $expiredFailedRun = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Failed,
        'finished_at' => now()->subDays(30),
    ]);

    $recentRun = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Succeeded,
        'finished_at' => now()->subDays(29),
    ]);

    $processingRun = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Processing,
        'started_at' => now()->subDays(31),
    ]);

    $prunedCount = (new ArticleFetchRun)->pruneAll();

    expect($prunedCount)->toBe(2);

    $this->assertModelMissing($expiredSucceededRun);
    $this->assertModelMissing($expiredFailedRun);
    $this->assertModelExists($recentRun);
    $this->assertModelExists($processingRun);
});
