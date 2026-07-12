<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;

class ShowArticleAction
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(Article $article, User $user): Article
    {
        return $article->load([
            'source',
            'categories',
            'userArticles' => fn ($query) => $query->where('user_id', $user->id),
        ]);
    }
}
