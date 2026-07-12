<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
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
            'user_status' => $userArticle?->status ?? 'unselected',
            'memo' => $userArticle?->memo,
        ];
    }
}
