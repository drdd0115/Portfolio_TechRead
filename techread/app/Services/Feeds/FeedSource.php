<?php

namespace App\Services\Feeds;

/**
 * feed取得元の設定値をまとめて扱うDTO。
 *
 * URLや初期カテゴリをconfigから受け取り、GenericFeedClientへ渡すために使用する。
 */
class FeedSource
{
    /**
     * @param  array<int, string>  $defaultCategories
     */
    public function __construct(
        public readonly string $name,
        public readonly string $feedUrl,
        public readonly ?string $baseUrl = null,
        public readonly array $defaultCategories = [],
    ) {}
}
