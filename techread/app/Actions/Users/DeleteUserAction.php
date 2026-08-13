<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class DeleteUserAction
{
    /**
     * ユーザーとユーザー固有の関連データを削除する。
     */
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            Password::deleteToken($user);
            $user->delete();
        });
    }
}
