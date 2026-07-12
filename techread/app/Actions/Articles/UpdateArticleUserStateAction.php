<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;
use App\Models\UserArticle;

class UpdateArticleUserStateAction
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(Article $article, User $user, array $validated): Article
    {
        $userArticle = UserArticle::firstOrCreate(
            [
                'user_id' => $user->id,
                'article_id' => $article->id,
            ],
            [
                'status' => 'unselected',
                'memo' => null,
                'decided_at' => null,
            ]
        );

        $updates = [];

        if (array_key_exists('status', $validated)) {
            $status = $validated['status'];

            $updates['status'] = $status;
            $updates['decided_at'] = $status === 'unselected' ? null : now();
        }

        if (array_key_exists('memo', $validated)) {
            $updates['memo'] = $validated['memo'];
        }

        $userArticle->update($updates);

        return $article->load([
            'source',
            'categories',
            'userArticles' => fn ($query) => $query->where('user_id', $user->id),
        ]);
    }
}
