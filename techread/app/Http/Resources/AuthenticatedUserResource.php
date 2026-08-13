<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ログインユーザー情報を設定画面向けの形式へ変換する。
 *
 * @mixin User
 */
class AuthenticatedUserResource extends JsonResource
{
    /**
     * 設定画面で必要な公開可能項目だけを返却する。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
        ];
    }
}
