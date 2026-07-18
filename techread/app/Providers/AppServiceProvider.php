<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

use App\Services\Feeds\ArticleFeedClient;
use App\Services\Feeds\FeedSource;
use App\Services\Feeds\GenericFeedClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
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
