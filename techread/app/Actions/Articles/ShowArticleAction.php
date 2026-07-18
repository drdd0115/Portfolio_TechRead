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
        // 詳細画面では記事本体に加えて、取得元・カテゴリ・ユーザー別状態を表示する
        return $article->load([
            'source',
            'categories',
            'userArticles' => fn ($query) => $query->where('user_id', $user->id),
        ]);
    }
}
