<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListArticlesAction
{
    public function __construct() {}

    /**
     * 検索条件に一致する記事をページ単位で取得する。
     *
     * @param array{
     *     keyword?: string|null,
     *     category_id?: int|null,
     *     status?: string|null,
     *     page?: int|null,
     *     published_from?: string|null,
     *     published_to?: string|null,
     * } $filters
     * @return LengthAwarePaginator<int, Article>
     */
    public function handle(array $filters, User $user): LengthAwarePaginator
    {
        // 一覧表示に必要な関連情報を先読みし、N+1クエリを避ける
        $query = Article::query()
            ->with([
                'source',
                'categories',
                'userArticles' => fn ($query) => $query->where('user_id', $user->id),
            ]);

        if (! empty($filters['keyword'])) {
            // LIKE特殊文字をワイルドカードとして解釈せず、入力された文字どおりに検索する
            $escapedKeyword = $this->escapeLike($filters['keyword']);
            $likeKeyword = "%{$escapedKeyword}%";

            $query->where(function (Builder $query) use ($likeKeyword) {
                $query->whereRaw(
                    "title LIKE ? ESCAPE '!'",
                    [$likeKeyword]
                )->orWhereRaw(
                    "summary LIKE ? ESCAPE '!'",
                    [$likeKeyword]
                );
            });
        }

        // カテゴリは中間テーブル経由で紐づく記事だけに絞り込む
        if (! empty($filters['category_id'])) {
            $categoryId = $filters['category_id'];

            $query->whereHas('categories', function ($query) use ($categoryId) {
                $query->where('m_categories.id', $categoryId);
            });
        }

        // ステータスはユーザーごとの記事状態を参照するため、専用メソッドで条件を分ける
        if (! empty($filters['status'])) {
            $this->applyStatusFilter($query, $filters['status'], $user);
        }

        $this->applyPublishedDateFilter($query, $filters);

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /**
     * ユーザーの記事ステータスで絞り込む。
     *
     * @param  Builder<Article>  $query
     */
    private function applyStatusFilter(Builder $query, string $status, User $user): void
    {
        // 未判断は「状態レコードがない記事」も含める必要がある
        if ($status === 'unselected') {
            $query->where(function ($query) use ($user) {
                $query->whereDoesntHave('userArticles', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->orWhereHas('userArticles', function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->where('status', 'unselected');
                });
            });

            return;
        }

        // 採用・保留・却下はログインユーザーが明示的に付けた状態のみを対象にする
        $query->whereHas('userArticles', function ($query) use ($user, $status) {
            $query->where('user_id', $user->id)
                ->where('status', $status);
        });
    }

    /**
     * LIKE検索の特殊文字を、通常の検索文字として扱える形式へ変換する。
     */
    private function escapeLike(string $value): string
    {
        return str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            $value
        );
    }

    /**
     * 記事の公開日時を指定された日付範囲で絞り込む。
     *
     * @param  Builder<Article>  $query
     * @param array{
     *     published_from?: string|null,
     *     published_to?: string|null
     * } $filters
     */
    private function applyPublishedDateFilter(Builder $query, array $filters): void
    {
        $timezone = config('app.timezone');

        if (! empty($filters['published_from'])) {
            $publishedFrom = CarbonImmutable::createFromFormat(
                'Y-m-d',
                $filters['published_from'],
                $timezone
            )->startOfDay();

            $query->where('published_at', '>=', $publishedFrom);
        }

        if (! empty($filters['published_to'])) {
            // 時刻精度に依存せず終了日全体を含めるため、翌日の開始時刻を排他的な上限にする
            $publishedToExclusive = CarbonImmutable::createFromFormat(
                'Y-m-d',
                $filters['published_to'],
                $timezone
            )->addDay()->startOfDay();

            $query->where('published_at', '<', $publishedToExclusive);
        }
    }
}
