<?php

namespace App\Services\Feeds;

use Carbon\CarbonInterface;

/**
 * feedから取り出した記事1件分の値を受け渡しするDTO。
 *
 * 保存処理がRSS / Atomなど取得元の形式に依存しないよう、共通の形へ揃える。
 */
class ArticleFeedItem
{
    /**
     * @param  array<int, string>  $categories
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $summary,
        public readonly string $url,
        public readonly ?CarbonInterface $publishedAt,
        public readonly string $sourceName,
        public readonly ?string $sourceBaseUrl,
        public readonly array $categories,
    ) {}
}
