<?php

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\User;
use App\Models\UserArticle;

class UpdateArticleUserStateAction
{
    public function __construct()
    {
    }

    /**
     * ログインユーザーの記事状態を更新する。
     *
     * @param array{
     *     status?: 'unselected'|'accepted'|'pending'|'rejected',
     *     memo?: string|null
     * } $validated
     */
    public function handle(Article $article, User $user, array $validated): Article
    {
        // 初めて状態を保存する記事でも、以降は同じレコードを更新できるように作成しておく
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

        // statusだけ更新する場合に、既存memoを上書きしないよう送信項目だけ反映する
        if (array_key_exists('status', $validated)) {
            $status = $validated['status'];

            $updates['status'] = $status;
            $updates['decided_at'] = $status === 'unselected' ? null : now();
        }

        // memoだけ更新する場合に、既存statusを維持できるよう送信項目だけ反映する
        if (array_key_exists('memo', $validated)) {
            $updates['memo'] = $validated['memo'];
        }

        $userArticle->update($updates);

        // 更新後のレスポンスでも画面表示に必要な関連情報を揃えて返す
        return $article->load([
            'source',
            'categories',
            'userArticles' => fn ($query) => $query->where('user_id', $user->id),
        ]);
    }
}
