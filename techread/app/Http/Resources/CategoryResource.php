<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * カテゴリAPIのレスポンス形式を定義するResource。
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * カテゴリ情報をAPIレスポンス用の配列へ変換する。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
