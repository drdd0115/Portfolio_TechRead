<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthenticatedUserResource;
use Illuminate\Http\Request;

class AuthenticatedUserController extends Controller
{
    /**
     * ログインユーザーの設定画面用情報を取得する。
     */
    public function __invoke(Request $request): AuthenticatedUserResource
    {
        return new AuthenticatedUserResource(
            $request->user(),
        );
    }
}
