<?php

namespace App\Actions\Articles;

use App\Services\Articles\ArticleFetchService;

class FetchArticlesAction
{
    public function __construct(
        private ArticleFetchService $articleFetchService,
    ) {}

    /**
     * 設定済みfeedから記事を取得する。
     *
     * @return array{
     *     created_count: int,
     *     updated_count: int
     * }
     */
    public function __invoke(): array
    {
        // 取得処理の実装詳細をServiceへ委譲し、Actionはユースケースの入口に限定する
        return $this->articleFetchService->fetch();
    }
}
