<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListArticlesAction
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(array $filters, User $user): LengthAwarePaginator
    {
        // 一覧表示に必要な関連情報を先読みし、N+1クエリを避ける
        $query = Article::query()
            ->with([
                'source',
                'categories',
                'userArticles' => fn ($query) => $query->where('user_id', $user->id),
            ]);

        // キーワードはタイトルと概要のどちらかに一致すれば対象にする
        if (! empty($filters['keyword'])) {
            $keyword = $filters['keyword'];

            $query->where(function ($query) use ($keyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere('summary', 'like', "%{$keyword}%");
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

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    private function applyStatusFilter($query, string $status, User $user): void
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
}
