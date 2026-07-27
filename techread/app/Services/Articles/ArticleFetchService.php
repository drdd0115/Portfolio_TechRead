<?php

namespace App\Services\Articles;

use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\Category;
use App\Services\Feeds\ArticleFeedClient;

/**
 * feedから取得した記事データをアプリのテーブル構造へ保存する。
 *
 * 取得方法はArticleFeedClientに任せ、このServiceは取得元・記事・カテゴリの
 * 永続化と件数集計に集中する。
 */
class ArticleFetchService
{
    public function __construct(
        private ArticleFeedClient $feedClient,
    ) {}

    /**
     * feed記事を取得し、新規作成数と更新数を返す。
     *
     * @return array{
     *     created_count: int,
     *     updated_count: int
     * }
     */
    public function fetch(): array
    {
        $createdCount = 0;
        $updatedCount = 0;

        foreach ($this->feedClient->fetch() as $item) {
            // 取得元はfeedごとに再利用するため、名前をキーにして重複登録を避ける
            $source = ArticleSource::firstOrCreate(
                ['name' => $item->sourceName],
                ['base_url' => $item->sourceBaseUrl],
            );

            // 記事URLを一意な識別子として扱い、同じ記事の重複保存を防ぐ
            $article = Article::firstOrNew([
                'url' => $item->url,
            ]);

            $article->fill([
                'source_id' => $source->id,
                'title' => $item->title,
                'summary' => $item->summary,
                'published_at' => $item->publishedAt,
            ]);

            $isNew = ! $article->exists;
            $isChanged = $article->isDirty();
            $article->fetched_at = now();
            $article->save();

            // レスポンスでは新規作成と内容更新を分けて画面に伝える
            if ($isNew) {
                $createdCount++;
            } elseif ($isChanged) {
                $updatedCount++;
            }

            // カテゴリは記事と多対多の関係なので、中間テーブルをsyncで最新状態に揃える
            $categoryIds = collect($item->categories)
                ->map(function (string $categoryName) {
                    return Category::firstOrCreate([
                        'name' => $categoryName,
                    ])->id;
                })
                ->all();
            $article->categories()->sync($categoryIds);
        }

        return [
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
        ];
    }
}
