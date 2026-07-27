<?php

namespace App\Jobs;

use App\Actions\Articles\FetchArticlesAction;
use App\Enums\ArticleFetchStatus;
use App\Models\ArticleFetchRun;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 設定済みfeedから記事を取得し、DBへ保存するJob。
 *
 * 外部通信をHTTPリクエストから切り離し、
 * キューワーカー上で実行する。
 */
#[UniqueFor(300)]
class FetchArticlesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * 一時的なfeed通信失敗から復旧できるよう、最大3回まで試行する。
     */
    public int $tries = 3;

    /**
     * 外部通信でワーカーを占有し続けないよう、60秒でタイムアウトさせる。
     */
    public int $timeout = 60;

    public function __construct(public readonly string $articleFetchRunId) {}

    /**
     * 実行結果を永続化し、画面がJobの完了を判定できるようにする。
     */
    public function handle(FetchArticlesAction $action): void
    {
        $run = ArticleFetchRun::query()->findOrFail(
            $this->articleFetchRunId
        );

        $run->update([
            'status' => ArticleFetchStatus::Processing,
            // リトライ時に最初の開始日時を上書きしない
            'started_at' => $run->started_at ?? now(),
        ]);

        // 例外は握りつぶさず、Laravelのリトライ処理へ渡す
        $result = $action();

        $run->update([
            'status' => ArticleFetchStatus::Succeeded,
            'created_count' => $result['created_count'],
            'updated_count' => $result['updated_count'],
            'finished_at' => now(),
        ]);

        Log::info('Article feed fetch completed', [
            'article_fetch_run_id' => $run->id,
            'created_count' => $result['created_count'],
            'updated_count' => $result['updated_count'],
        ]);
    }

    /**
     * 取得元全体を1つの処理として重複登録を防ぐ。
     */
    public function uniqueId(): string
    {
        return 'all-feeds';
    }

    /**
     * すべてのリトライに失敗したときだけ、最終失敗として記録する。
     */
    public function failed(Throwable $exception): void
    {
        $run = ArticleFetchRun::query()->find(
            $this->articleFetchRunId
        );

        if ($run !== null) {
            $run->update([
                'status' => ArticleFetchStatus::Failed,
                'finished_at' => now(),
            ]);
        }

        Log::error('Article feed fetch job failed', [
            'article_fetch_run_id' => $this->articleFetchRunId,
            'message' => $exception->getMessage(),
        ]);
    }
}
