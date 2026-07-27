<?php

use App\Actions\Articles\StartArticleFetchAction;
use App\Enums\ArticleFetchStatus;
use App\Jobs\FetchArticlesJob;
use App\Models\ArticleFetchRun;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

it('creates fetch run and queues job for authenticated user', function () {
    Queue::fake();

    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson('/api/article-fetch-runs')
        ->assertAccepted()
        ->assertJsonPath('data.status', 'queued');

    $runId = $response->json('data.id');

    $this->assertDatabaseHas('t_article_fetch_runs', [
        'id' => $runId,
        'requested_by' => $user->id,
        'status' => ArticleFetchStatus::Queued->value,
    ]);

    Queue::assertPushed(
        FetchArticlesJob::class,
        fn (FetchArticlesJob $job): bool => $job->articleFetchRunId === $runId
    );
});

it('requires authentication to start article fetch', function () {
    Queue::fake();

    $this->postJson('/api/article-fetch-runs')
        ->assertUnauthorized();

    Queue::assertNothingPushed();

    $this->assertDatabaseCount('t_article_fetch_runs', 0);
});

it('returns article fetch run status to authenticated user', function () {
    $user = User::factory()->create();

    $run = ArticleFetchRun::query()->create([
        'requested_by' => $user->id,
        'status' => ArticleFetchStatus::Processing,
        'started_at' => now(),
    ]);

    $this->actingAs($user)
        ->getJson("/api/article-fetch-runs/{$run->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $run->id)
        ->assertJsonPath('data.status', 'processing')
        ->assertJsonMissingPath('data.requested_by');
});

it('returns active article fetch run after page reload', function () {
    $user = User::factory()->create();

    $run = ArticleFetchRun::query()->create([
        'requested_by' => $user->id,
        'status' => ArticleFetchStatus::Queued,
    ]);

    $this->actingAs($user)
        ->getJson('/api/article-fetch-runs/active')
        ->assertOk()
        ->assertJsonPath('data.id', $run->id)
        ->assertJsonPath('data.status', 'queued');
});

it('requires authentication to view article fetch run', function () {
    $run = ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Queued,
    ]);

    $this->getJson("/api/article-fetch-runs/{$run->id}")
        ->assertUnauthorized();
});

it('does not return completed run as active', function () {
    $user = User::factory()->create();

    ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Succeeded,
        'finished_at' => now(),
    ]);

    $this->actingAs($user)
        ->getJson('/api/article-fetch-runs/active')
        ->assertOk()
        ->assertJsonPath('data', null);
});

it('queues new run after previous run completed', function () {
    Queue::fake();

    $user = User::factory()->create();

    ArticleFetchRun::query()->create([
        'status' => ArticleFetchStatus::Succeeded,
        'finished_at' => now(),
    ]);

    $run = app(StartArticleFetchAction::class)->handle($user);

    expect($run->status)->toBe(ArticleFetchStatus::Queued);

    Queue::assertPushed(FetchArticlesJob::class, 1);
});
