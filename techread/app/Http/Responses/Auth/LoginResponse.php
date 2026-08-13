<?php

namespace App\Http\Responses\Auth;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    /**
     * ログイン成功後のレスポンスを返却する。
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            // React側で遷移を制御するため、JSONリクエストにはリダイレクトを返さない
            return response()->noContent();
        }

        return redirect()->intended(
            route('articles.index', absolute: false),
        );
    }
}
