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

// 公開日の開始・終了境界を含み、範囲外の記事が混ざる回帰を防ぐ
it('filters articles by published date range', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $beforeRange = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-22 23:59:59+09:00',
    ]);

    $startBoundary = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-23 00:00:00+09:00',
    ]);

    $endBoundary = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-29 23:59:59+09:00',
    ]);

    $afterRange = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-30 00:00:00+09:00',
    ]);

    $response = $this->actingAs($user)
        ->getJson(
            '/api/articles?published_from=2026-07-23'
                .'&published_to=2026-07-29'
        )
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $articleIds = collect($response->json('data'))
        ->pluck('id');

    expect($articleIds)
        ->toContain($startBoundary->id, $endBoundary->id)
        ->not->toContain($beforeRange->id, $afterRange->id);
});

// 開始日だけでも検索でき、指定日の0時を境界に含むことを保証する
it('filters articles from published date', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-23 00:00:00+09:00',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-22 23:59:59+09:00',
    ]);

    $this->actingAs($user)
        ->getJson('/api/articles?published_from=2026-07-23')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// 終了日だけでも検索でき、指定日の終端までを対象に含むことを保証する
it('filters articles until published date', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-29 23:59:59+09:00',
    ]);

    Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-30 00:00:00+09:00',
    ]);

    $this->actingAs($user)
        ->getJson('/api/articles?published_to=2026-07-29')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// 開始日より前の終了日を拒否し、利用者に矛盾した検索結果を返さないようにする
it('rejects reversed published date range', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(
            '/api/articles?published_from=2026-07-29'
                .'&published_to=2026-07-23'
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('published_to');
});

// APIで解釈が分かれないよう、公開日はISO形式の日付だけを受け付ける
it('rejects invalid published date format', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/articles?published_from=2026/07/23')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('published_from');
});

// 複数条件をAND検索し、どちらか一方だけを満たす記事が混ざらないことを保証する
it('filters articles by status and published date', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    $matched = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-25 12:00:00+09:00',
    ]);

    $wrongStatus = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-25 12:00:00+09:00',
    ]);

    $outsideRange = Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => '2026-07-01 12:00:00+09:00',
    ]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $matched->id,
        'status' => 'accepted',
    ]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $wrongStatus->id,
        'status' => 'pending',
    ]);

    UserArticle::factory()->create([
        'user_id' => $user->id,
        'article_id' => $outsideRange->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($user)
        ->getJson(
            '/api/articles?status=accepted'
                .'&published_from=2026-07-23'
                .'&published_to=2026-07-29'
        )
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matched->id);
});

// 公開日が不明な記事を日付検索へ混ぜない仕様を保証する
it('excludes articles without published date from date filter', function () {
    $user = User::factory()->create();
    $source = ArticleSource::factory()->create();

    Article::factory()->create([
        'source_id' => $source->id,
        'published_at' => null,
    ]);

    $this->actingAs($user)
        ->getJson('/api/articles?published_from=2026-07-23')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

// 取得対象にならない未来日を開始日に指定できない仕様を保証する
it('rejects future published from date', function () {
    $user = User::factory()->create();
    $tomorrow = now()->addDay()->toDateString();

    $this->actingAs($user)
        ->getJson("/api/articles?published_from={$tomorrow}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('published_from');
});

// 取得対象にならない未来日を終了日に指定できない仕様を保証する
it('rejects future published to date', function () {
    $user = User::factory()->create();
    $tomorrow = now()->addDay()->toDateString();

    $this->actingAs($user)
        ->getJson("/api/articles?published_to={$tomorrow}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('published_to');
});
