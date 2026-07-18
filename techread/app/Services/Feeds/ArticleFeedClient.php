<?php

namespace App\Services\Feeds;

/**
 * 記事取得元を差し替え可能にするためのインターフェース。
 *
 * MVPではGenericFeedClientを使い、将来的にQiita専用Clientなどへ差し替えられる形にしている。
 */
interface ArticleFeedClient
{
    /**
     * @return array<int, ArticleFeedItem>
     */
    public function fetch(): array;
}
