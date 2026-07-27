<?php

namespace App\Http\Resources;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 記事APIのレスポンス形式をフロントエンド向けに整えるResource。
 *
 * DB構造をそのまま返さず、画面で必要な取得元・カテゴリ・ユーザー別状態をまとめる。
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    /**
     * 記事情報をAPIレスポンス用の配列へ変換する。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Action側でログインユーザーに絞ったuserArticlesを読み込んでいる前提で先頭を使う
        $userArticle = $this->userArticles->first();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'summary' => $this->summary,
            'url' => $this->url,
            'published_at' => $this->published_at,
            'fetched_at' => $this->fetched_at,
            'source' => [
                'id' => $this->source?->id,
                'name' => $this->source?->name,
            ],
            'categories' => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values(),
            // 状態レコードがまだない記事は、画面上では未判断として扱う
            'user_status' => $userArticle->status ?? 'unselected',
            'memo' => $userArticle?->memo,
        ];
    }
}
