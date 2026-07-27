<?php

use App\Models\Article;
use App\Models\ArticleSource;
use App\Models\Category;
use App\Models\User;
use App\Models\UserArticle;

// ユーザー固有の状態を扱う記事APIへ、未認証ユーザーがアクセスできないことを保証する
it('requires authentication to list articles', function () {
    $this->getJson('/api/articles')
        ->assertUnauthorized();
});

// 画面表示に必要な関連情報を一覧APIのレスポンス契約として保証する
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

// 特殊文字を含む検索の前提として、通常のタイトル検索が維持されることを保証する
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

// 多対多の関連を検索条件へ正しく反映し、別カテゴリの記事が混ざる回帰を防ぐ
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

// 一覧と詳細で記事情報のレスポンス形式が不整合になる回帰を防ぐ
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

// 部分更新で未送信のメモを消さない業務ルールを保証する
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

// 部分更新で未送信のステータスを変えない業務ルールを保証する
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

// 意図しない空更新によって状態レコードだけが作成されることを防ぐ
it('rejects empty user state update payload', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->actingAs($user)
        ->patchJson("/api/articles/{$article->id}/user-state", [])
        ->assertUnprocessable();
});

// 定義外のステータスが保存され、画面側の状態判定が壊れることを防ぐ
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

// 記事詳細に含まれるユーザー固有情報を未認証ユーザーへ公開しない
it('requires authentication to show an article', function () {
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->getJson("/api/articles/{$article->id}")
        ->assertUnauthorized();
});

// 未認証ユーザーによる記事状態の作成・更新を防ぐ
it('requires authentication to update user state', function () {
    $source = ArticleSource::factory()->create();
    $article = Article::factory()->create(['source_id' => $source->id]);

    $this->patchJson("/api/articles/{$article->id}/user-state", [
        'status' => 'accepted',
    ])->assertUnauthorized();
});

// 初回操作でもユーザーと記事の状態を保存できることを保証する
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

// 未判断の記事に過去の意思決定日時が残らない業務ルールを保証する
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

// 不正な検索条件がクエリ処理へ渡り、予期しない結果を返すことを防ぐ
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

// %を任意文字列として解釈し、無関係な記事まで一致する回帰を防ぐ
it('treats percent sign as normal keyword text', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => '100% coverage guide',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => '100x coverage guide',
    ]);

    $query = http_build_query([
        'keyword' => '100%',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// _を任意の1文字として解釈し、無関係な記事まで一致する回帰を防ぐ
it('treats underscore as normal keyword text', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'a_b naming guide',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'axb naming guide',
    ]);

    $query = http_build_query([
        'keyword' => 'a_b',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// 独自のエスケープ文字を入力しても、通常の文字として検索できることを保証する
it('treats like escape character as normal keyword text', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'TypeScript! tips',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'TypeScript tips',
    ]);

    $query = http_build_query([
        'keyword' => 'TypeScript!',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// 複数の特殊文字を順に変換しても、生成済みのエスケープ表現を壊さないことを保証する
it('treats combined like special characters as normal text', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'rate!_100% guide',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'rate!x100y guide',
    ]);

    $query = http_build_query([
        'keyword' => '!_100%',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// タイトルと概要で特殊文字の検索結果が不整合になる回帰を防ぐ
it('searches escaped keyword in article summary', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'Testing guide',
        'summary' => '100% coverageを目指す記事です。',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'Other guide',
        'summary' => '100x coverageを目指す記事です。',
    ]);

    $query = http_build_query([
        'keyword' => '100%',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// フロントエンドを経由しないリクエストでも、検索文字数の上限を適用する
it('rejects keyword longer than 100 characters', function () {
    $user = User::factory()->create();

    $query = http_build_query([
        'keyword' => str_repeat('a', 101),
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('keyword');
});

// URLクエリの前後空白を検索条件へ含めず、入力どおりの記事を見失うことを防ぐ
it('trims surrounding spaces from keyword', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'Laravel API Design',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'title' => 'React Component Design',
    ]);

    $query = http_build_query([
        'keyword' => '  Laravel  ',
    ]);

    $this->actingAs($user)
        ->getJson("/api/articles?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});
