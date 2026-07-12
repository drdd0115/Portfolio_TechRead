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
        $query = Article::query()
            ->with([
                'source',
                'categories',
                'userArticles' => fn ($query) => $query->where('user_id', $user->id),
            ]);

        if (! empty($filters['keyword'])) {
            $keyword = $filters['keyword'];

            $query->where(function ($query) use ($keyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere('summary', 'like', "%{$keyword}%");
            });
        }

        if (! empty($filters['category_id'])) {
            $categoryId = $filters['category_id'];

            $query->whereHas('categories', function ($query) use ($categoryId) {
                $query->where('m_categories.id', $categoryId);
            });
        }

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

        $query->whereHas('userArticles', function ($query) use ($user, $status) {
            $query->where('user_id', $user->id)
                ->where('status', $status);
        });
    }
}
