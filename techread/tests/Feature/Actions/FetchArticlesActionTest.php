<?php

use App\Actions\Articles\FetchArticlesAction;
use App\Models\Article;
use App\Services\Feeds\ArticleFeedClient;
use App\Services\Feeds\ArticleFeedItem;

// 外部feedに依存せず、取得結果をアプリのテーブルへ保存できることを保証する
it('stores fetched articles', function () {
    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')
            ->once()
            ->andReturn([
                new ArticleFeedItem(
                    title: 'Laravel API設計入門',
                    summary: 'LaravelでAPIを設計する記事です。',
                    url: 'https://example.com/laravel-api',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['Laravel', 'PHP'],
                ),
            ]);
    });

    $result = app(FetchArticlesAction::class)();

    expect($result)->toBe([
        'created_count' => 1,
        'updated_count' => 0,
    ]);

    $this->assertDatabaseHas('t_articles', [
        'url' => 'https://example.com/laravel-api',
        'title' => 'Laravel API設計入門',
    ]);

    $this->assertDatabaseHas('m_article_sources', [
        'name' => 'Qiita',
    ]);

    $this->assertDatabaseHas('m_categories', [
        'name' => 'Laravel',
    ]);
});

// 記事数にかかわらず、feedの途中で保存処理が打ち切られないことを保証する
it('stores all fetched feed articles', function () {

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')
            ->once()
            ->andReturn([
                new ArticleFeedItem(
                    title: 'Laravel API設計入門',
                    summary: 'LaravelでAPIを設計する記事です。',
                    url: 'https://example.com/laravel-api',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['Laravel'],
                ),
                new ArticleFeedItem(
                    title: 'React Query入門',
                    summary: 'React Queryの記事です。',
                    url: 'https://example.com/react-query',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['React'],
                ),
            ]);
    });

    $result = app(FetchArticlesAction::class)();

    expect($result)->toBe([
        'created_count' => 2,
        'updated_count' => 0,
    ]);

    $this->assertDatabaseHas('t_articles', [
        'url' => 'https://example.com/laravel-api',
        'title' => 'Laravel API設計入門',
    ]);

    $this->assertDatabaseHas('t_articles', [
        'url' => 'https://example.com/react-query',
        'title' => 'React Query入門',
    ]);

    $this->assertDatabaseCount('t_articles', 2);
});

// feedが空でも例外にせず、保存件数を0件として扱う
it('returns zero counts when feed has no articles', function () {

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')->once()->andReturn([]);
    });

    $result = app(FetchArticlesAction::class)();

    expect($result)->toBe([
        'created_count' => 0,
        'updated_count' => 0,
    ]);

    $this->assertDatabaseCount('t_articles', 0);
});

// 作成件数と更新件数を混同し、完了通知が誤る回帰を防ぐ
it('increments updated count when existing article content changes', function () {

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')
            ->once()
            ->andReturn([
                new ArticleFeedItem(
                    title: 'Laravel API設計入門',
                    summary: '古い概要です。',
                    url: 'https://example.com/laravel-api',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['Laravel'],
                ),
            ]);

        $mock->shouldReceive('fetch')
            ->once()
            ->andReturn([
                new ArticleFeedItem(
                    title: 'Laravel API設計入門 改訂版',
                    summary: '新しい概要です。',
                    url: 'https://example.com/laravel-api',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['Laravel'],
                ),
            ]);
    });

    $action = app(FetchArticlesAction::class);

    $firstResult = $action();
    $secondResult = $action();

    expect($firstResult)->toBe([
        'created_count' => 1,
        'updated_count' => 0,
    ]);

    expect($secondResult)->toBe([
        'created_count' => 0,
        'updated_count' => 1,
    ]);

    $this->assertDatabaseHas('t_articles', [
        'url' => 'https://example.com/laravel-api',
        'title' => 'Laravel API設計入門 改訂版',
        'summary' => '新しい概要です。',
    ]);

    expect(Article::where('url', 'https://example.com/laravel-api')->count())->toBe(1);

    $this->assertDatabaseCount('t_articles', 1);
});

// 同じ記事を繰り返し取得しても、URL単位で1件だけ保持する
it('does not duplicate articles with same url', function () {
    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')
            ->twice()
            ->andReturn([
                new ArticleFeedItem(
                    title: 'Laravel API設計入門',
                    summary: 'LaravelでAPIを設計する記事です。',
                    url: 'https://example.com/laravel-api',
                    publishedAt: now(),
                    sourceName: 'Qiita',
                    sourceBaseUrl: 'https://qiita.com',
                    categories: ['Laravel', 'PHP'],
                ),
            ]);
    });

    $action = app(FetchArticlesAction::class);

    $action();
    $action();

    expect(
        Article::where(
            'url',
            'https://example.com/laravel-api'
        )->count()
    )->toBe(1);
});
