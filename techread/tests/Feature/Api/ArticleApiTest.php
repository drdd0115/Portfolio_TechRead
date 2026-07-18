<?php

use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\Category;
use App\Models\User;
use App\Models\UserArticle;

// 記事APIはログインユーザーごとの状態を返すため、認証有無を最初に確認する
// ログイン
it('requires authentication to list articles', function () {
    $this->getJson('/api/articles')
        ->assertUnauthorized();
});

// 一覧レスポンスに、取得元・カテゴリ・ユーザー別状態が含まれることを確認する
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

// キーワード検索はタイトル一致の基本ケースを押さえる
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

// カテゴリ絞り込みは中間テーブルの紐づきが検索条件に反映されることを確認する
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

// 画面では未表示でも、APIとして将来利用するステータス絞り込みを保護する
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

// 詳細APIでも一覧と同じ関連情報が返ることを確認する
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

// statusだけの更新でmemoを消さないことを保証する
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

// memoだけの更新でstatusを変えないことを保証する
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

// 何も更新しないPATCHを許可しないことを確認する
// 空リクエスト
it('rejects empty user state update payload', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [])
        ->assertUnprocessable();
});

// APIで許可していないステータス値を保存させない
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

// 詳細APIも認証必須であることを確認する
it('requires authentication to show an article', function () {
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->getJson("/api/articles/{$article->id}")
        ->assertUnauthorized();
});

// ユーザー別状態の更新は未ログインでは実行できない
it('requires authentication to update user state', function () {
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->patchJson("/api/articles/{$article->id}/user-state", [
        'status' => 'accepted',
    ])->assertUnauthorized();
});

// 初回更新時にt_user_articlesのレコードが作成されることを確認する
it('creates user article state when updating for the first time', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [
            'status' => 'accepted',
            'memo' => 'あとで使いたい',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_status', 'accepted')
        ->assertJsonPath('data.memo', 'あとで使いたい');

    $this->assertDatabaseHas('t_user_articles', [
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'accepted',
        'memo' => 'あとで使いたい',
    ]);
});

// 未判断へ戻した場合は意思決定日時を保持しない
it('clears decided at when status is changed to unselected', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'accepted',
        'decided_at' => now(),
    ]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [
            'status' => 'unselected',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_status', 'unselected');

    $this->assertDatabaseHas('t_user_articles', [
        'user_id' => $user->id,
        'article_id' => $article->id,
        'status' => 'unselected',
        'decided_at' => null,
    ]);
});

// 不正な一覧検索条件をバリデーションで止める
it('rejects invalid article list filters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/articles?page=0')
        ->assertUnprocessable();

    $this->actingAs($user)
        ->getJson('/api/articles?category_id=999999')
        ->assertUnprocessable();

    $this->actingAs($user)
        ->getJson('/api/articles?status=invalid')
        ->assertUnprocessable();
});
