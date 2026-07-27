<?php

use App\Actions\Articles\FetchArticlesAction;
use App\Actions\Articles\StartArticleFetchAction;
use App\Enums\ArticleFetchStatus;
use App\Jobs\FetchArticlesJob;
use App\Models\ArticleFetchRun;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;

it('stores successful fetch result in run status', function () {
    $run = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Queued,
    ]);

    $action = $this->mock(
        FetchArticlesAction::class,
        function (MockInterface $mock): void {
            $mock->shouldReceive('__invoke')
                ->once()
                ->andReturn([
                    'created_count' => 2,
                    'updated_count' => 1,
                ]);
        }
    );

    $job = new FetchArticlesJob($run->id);

    $job->handle($action);

    $run->refresh();

    expect($run->status)->toBe(ArticleFetchStatus::Succeeded)
        ->and($run->created_count)->toBe(2)
        ->and($run->updated_count)->toBe(1)
        ->and($run->started_at)->not->toBeNull()
        ->and($run->finished_at)->not->toBeNull();
});

it('stores failed status after final job failure', function () {
    $run = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Processing,
        'started_at' => now(),
    ]);

    $job = new FetchArticlesJob($run->id);

    $job->failed(new RuntimeException('Feed request failed.'));

    $run->refresh();

    expect($run->status)->toBe(ArticleFetchStatus::Failed)
        ->and($run->finished_at)->not->toBeNull();
});

it('reuses active fetch run instead of queuing duplicate job', function () {
    Queue::fake();

    $user = User::factory()->create();
    $action = app(StartArticleFetchAction::class);

    $firstRun = $action->handle($user);
    $secondRun = $action->handle($user);

    expect($secondRun->id)->toBe($firstRun->id);

    Queue::assertPushed(FetchArticlesJob::class, 1);
});
