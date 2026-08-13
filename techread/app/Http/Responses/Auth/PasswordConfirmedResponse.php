<?php

namespace App\Http\Responses\Auth;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    /**
     * パスワード確認後の遷移先を返却する。
     */
    public function toResponse($request): Response
    {
        // パスワード確認を要求した画面へ戻し、直接表示時は記事一覧へ移動する
        $redirectResponse = redirect()->intended(route('articles.index', absolute: false));

        if ($request->wantsJson()) {
            return new JsonResponse([
                'confirmed' => true,
                'redirect_to' => $redirectResponse->getTargetUrl(),
            ], 201);
        }

        return $redirectResponse;
    }
}
