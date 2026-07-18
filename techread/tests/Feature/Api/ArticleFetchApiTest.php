<?php

use App\Models\Article;
use App\Models\User;
use App\Services\Feeds\ArticleFeedClient;
use App\Services\Feeds\ArticleFeedItem;

// 外部feedに依存しないよう、ArticleFeedClientをmockして取得結果を固定する
it('fetches articles for authenticated user', function () {
    $user = User::factory()->create();

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')->andReturn([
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

    $this->actingAs($user)
        ->postJson('/api/articles/fetch')
        ->assertOk()
        ->assertJsonStructure([
            'message',
            'created_count',
            'updated_count',
        ])
        ->assertJsonPath('created_count', 1)
        ->assertJsonPath('updated_count', 0);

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

// URLを一意キーとして扱い、同じ記事が複数回保存されないことを確認する
it('does not duplicate articles with same url', function () {
    $user = User::factory()->create();

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')->twice()->andReturn([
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

    $this->actingAs($user)->postJson('/api/articles/fetch');
    $this->actingAs($user)->postJson('/api/articles/fetch');

    expect(Article::where('url', 'https://example.com/laravel-api')->count())->toBe(1);
});

// 記事取得APIもログインユーザーのみ実行できる
it('requires authentication to fetch articles', function () {
    $this->postJson('/api/articles/fetch')
        ->assertUnauthorized();
});

// feed内の複数記事をすべて保存することを確認する
it('stores all fetched feed articles', function () {
    $user = User::factory()->create();

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')->andReturn([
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

    $this->actingAs($user)
        ->postJson('/api/articles/fetch')
        ->assertOk()
        ->assertJsonPath('created_count', 2)
        ->assertJsonPath('updated_count', 0);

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

// 取得できる記事がない場合でも、画面側が扱いやすい成功レスポンスを返す
it('returns ok when feed has no articles', function () {
    $user = User::factory()->create();

    $this->mock(ArticleFeedClient::class, function ($mock) {
        $mock->shouldReceive('fetch')->andReturn([]);
    });

    $this->actingAs($user)
        ->postJson('/api/articles/fetch')
        ->assertOk()
        ->assertJsonPath('created_count', 0)
        ->assertJsonPath('updated_count', 0);

    $this->assertDatabaseCount('t_articles', 0);
});

// 既存記事の内容が変わった場合は更新件数として数える
it('increments updated count when existing article content changes', function () {
    $user = User::factory()->create();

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

    $this->actingAs($user)
        ->postJson('/api/articles/fetch')
        ->assertOk()
        ->assertJsonPath('created_count', 1)
        ->assertJsonPath('updated_count', 0);

    $this->actingAs($user)
        ->postJson('/api/articles/fetch')
        ->assertOk()
        ->assertJsonPath('created_count', 0)
        ->assertJsonPath('updated_count', 1);

    $this->assertDatabaseHas('t_articles', [
        'url' => 'https://example.com/laravel-api',
        'title' => 'Laravel API設計入門 改訂版',
        'summary' => '新しい概要です。',
    ]);

    expect(Article::where('url', 'https://example.com/laravel-api')->count())->toBe(1);

    $this->assertDatabaseCount('t_articles', 1);
});
