<?php

namespace App\Actions\Articles;

use App\Services\Articles\ArticleFetchService;

class FetchArticlesAction
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private ArticleFetchService $articleFetchService,
        )
    {
    }

    public function __invoke(): array
    {
        // Controllerから呼び出す単位をActionにして、取得元の実装詳細を隠蔽する
        return $this->articleFetchService->fetch();
    }
}
