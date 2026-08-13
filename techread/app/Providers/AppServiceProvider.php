<?php

namespace App\Providers;

use App\Services\Feeds\ArticleFeedClient;
use App\Services\Feeds\FeedSource;
use App\Services\Feeds\GenericFeedClient;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ArticleFetchServiceはインターフェースだけを知り、実装はService Providerで差し替える
        $this->app->bind(ArticleFeedClient::class, function () {
            return new GenericFeedClient([
                new FeedSource(
                    name: 'Qiita',
                    feedUrl: config('feeds.sources.qiita.feed_url'),
                    baseUrl: 'https://qiita.com',
                    defaultCategories: ['Qiita'],
                ),
                new FeedSource(
                    name: 'Zenn',
                    feedUrl: config('feeds.sources.zenn.feed_url'),
                    baseUrl: 'https://zenn.dev',
                    defaultCategories: ['Zenn'],
                ),
            ]);
        });
    }

    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('article-fetch', function (Request $request) {
            // feed取得は全ユーザーで共通のため、アプリ全体の実行回数を制限する
            return Limit::perMinute(1)
                ->by('article-fetch');
        });

        RateLimiter::for('article-fetch-status', function (Request $request) {
            $identifier = $request->user()?->getAuthIdentifier()
                ?? $request->ip();

            // 3秒間隔のポーリングを許容しつつ、不自然な連続アクセスを抑える
            return Limit::perMinute(30)
                ->by('article-fetch-status:'.$identifier);
        });

        RateLimiter::for('account-deletion', function (Request $request) {
            $identifier = $request->user()?->getAuthIdentifier()
                ?? $request->ip();

            // パスワードの総当たりによる不正なアカウント削除を抑止する
            return Limit::perMinute(5)
                ->by('account-deletion:'.$identifier);
        });
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
