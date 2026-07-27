<?php

namespace App\Http\Resources;

use App\Models\ArticleFetchRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ArticleFetchRun
 */
class ArticleFetchRunResource extends JsonResource
{
    /**
     * 実行者情報や内部エラーを公開せず、画面に必要な状態だけ返す。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'created_count' => $this->created_count,
            'updated_count' => $this->updated_count,
            'started_at' => $this->started_at?->toISOString(),
            'finished_at' => $this->finished_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
