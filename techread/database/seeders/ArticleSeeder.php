<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\Category;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        // 先に投入済みの取得元・カテゴリを使って、表示確認用の記事を作成する
        $qiita = ArticleSource::query()->where('name', 'Qiita')->first();
        $zenn = ArticleSource::query()->where('name', 'Zenn')->first();

        $php = Category::query()->where('name', 'PHP')->first();
        $laravel = Category::query()->where('name', 'Laravel')->first();
        $react = Category::query()->where('name', 'React')->first();
        $typescript = Category::query()->where('name', 'TypeScript')->first();
        $docker = Category::query()->where('name', 'Docker')->first();

        if (! $qiita || ! $zenn) {
            return;
        }

        $articles = [
            [
                'source_id' => $qiita->id,
                'title' => 'LaravelでAPIを設計するときの基本方針',
                'summary' => 'Laravelで記事一覧APIや詳細APIを作るときに意識したい設計の基本をまとめた記事です。',
                'url' => 'https://qiita.com/example/items/laravel-api-design',
                'published_at' => now()->subDays(1),
                'categories' => [$php?->id, $laravel?->id, $typescript?->id],
            ],
            [
                'source_id' => $zenn->id,
                'title' => 'React Queryで一覧画面を扱いやすくする',
                'summary' => 'React Queryを使って一覧取得、ローディング、エラー表示を整理する方法を紹介します。',
                'url' => 'https://zenn.dev/example/articles/react-query-list',
                'published_at' => now()->subDays(2),
                'categories' => [$react?->id, $typescript?->id],
            ],
            [
                'source_id' => $qiita->id,
                'title' => 'DockerでLaravel開発環境を整える',
                'summary' => 'LaravelアプリをDocker上で動かすための基本構成と注意点をまとめます。',
                'url' => 'https://qiita.com/example/items/docker-laravel-env',
                'published_at' => now()->subDays(3),
                'categories' => [$docker?->id, $laravel?->id],
            ],
        ];

        foreach ($articles as $articleData) {
            $categoryIds = array_values(array_filter($articleData['categories']));
            unset($articleData['categories']);

            // URLをキーにして再実行時の重複を防ぎ、カテゴリ紐づけも最新化する
            $article = Article::updateOrCreate(
                ['url' => $articleData['url']],
                $articleData + ['fetched_at' => now()]
            );

            $article->categories()->sync($categoryIds);
        }
    }
}
