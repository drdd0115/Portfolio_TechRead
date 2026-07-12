<?php

use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\Category;
use App\Models\User;
use App\Models\UserArticle;

// ログイン
it('requires authentication to list articles', function () {
    $this->getJson('/api/articles')
        ->assertUnauthorized();
});

// ログイン済み一覧取得
it('lists articles for authenticated user', function () {
    $user = User::factory()->create();

    $source = ArticleSource::factory()->create(['name' => 'Qiita']);
    $category = Category::factory()->create(['name' => 'Laravel']);

    $article = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'Laravel API Design',
    ]);

    $article->categories()->attach($category->id);

    $this->actingAs($user)
        ->getJson('/api/articles')
        ->assertOk()
        ->assertJsonPath('data.0.id', $article->id)
        ->assertJsonPath('data.0.source.name', 'Qiita')
        ->assertJsonPath('data.0.categories.0.name', 'Laravel')
        ->assertJsonPath('data.0.user_status', 'unselected');
});

// キーワード検索
it('filters articles by keyword', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'Laravel API Design',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'React Component Patterns',
    ]);

    $this->actingAs($user)
        ->getJson('/api/articles?keyword=Laravel')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// カテゴリ絞り込み
it('filters articles by category', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $laravel = Category::factory()->create(['name' => 'Laravel']);
    $react = Category::factory()->create(['name' => 'React']);

    $matched = Article::factory()->create(['source_id' => $source->id]);
    $matched->categories()->attach($laravel->id);

    $other = Article::factory()->create(['source_id' => $source->id]);
    $other->categories()->attach($react->id);

    $this->actingAs($user)
        ->getJson("/api/articles?category_id={$laravel->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// ステータス絞り込み
it('filters articles by status', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $acceptedArticle = Article::factory()->create(['source_id' => $source->id]);
    $unselectedArticle = Article::factory()->create(['source_id' => $source->id]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $acceptedArticle->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($user)
        ->getJson('/api/articles?status=accepted')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $acceptedArticle->id);
});

// 記事詳細
it('shows an article', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create(['name' => 'Zenn']);

    $article = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'React Query Guide',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles/{$article->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $article->id)
        ->assertJsonPath('data.title', 'React Query Guide')
        ->assertJsonPath('data.source.name', 'Zenn');
});

// 更新：status only
it('updates only status without deleting memo', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'pending',
        'memo' => 'keep this memo',
    ]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [
            'status' => 'accepted',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_status', 'accepted')
        ->assertJsonPath('data.memo', 'keep this memo');

    $this->assertDatabaseHas('t_user_articles', [
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'accepted',
        'memo' => 'keep this memo',
    ]);
});

// 更新：memo only
it('updates only memo without changing status', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'accepted',
        'memo' => 'old memo',
    ]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [
            'memo' => 'new memo',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_status', 'accepted')
        ->assertJsonPath('data.memo', 'new memo');
});

// 空リクエスト
it('rejects empty user state update payload', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [])
        ->assertUnprocessable();
});

// status不正
it('rejects invalid status', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [
            'status' => 'invalid',
        ])
        ->assertUnprocessable();
});
