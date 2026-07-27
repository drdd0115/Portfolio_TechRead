<?php

namespace App\Actions\Articles;

use App\Enums\ArticleFetchStatus;
use App\Jobs\FetchArticlesJob;
use App\Models\ArticleFetchRun;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

class StartArticleFetchAction
{
    /**
     * 実行中の処理を再利用し、記事取得Jobの重複登録を防ぐ。
     */
    public function handle(?User $user): ArticleFetchRun
    {
        return Cache::lock('article-fetch:start', 10)->block(
            3,
            function () use ($user): ArticleFetchRun {
                $activeRun = ArticleFetchRun::query()
                    ->whereIn('status', [
                        ArticleFetchStatus::Queued->value,
                        ArticleFetchStatus::Processing->value,
                    ])
                    ->latest()
                    ->first();

                if ($activeRun !== null) {
                    return $activeRun;
                }

                $run = ArticleFetchRun::query()->create([
                    'requested_by' => $user?->id,
                    'status' => ArticleFetchStatus::Queued,
                ]);

                try {
                    FetchArticlesJob::dispatch($run->id);
                } catch (Throwable $exception) {
                    // キュー登録自体に失敗した場合も、実行履歴を処理中のまま残さない
                    $run->update([
                        'status' => ArticleFetchStatus::Failed,
                        'finished_at' => now(),
                    ]);
                    throw $exception;
                }

                return $run;
            }
        );
    }
}
