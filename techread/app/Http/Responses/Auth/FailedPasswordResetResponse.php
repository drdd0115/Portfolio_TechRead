<?php

namespace App\Http\Responses\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FailedPasswordResetResponseContract;
use Symfony\Component\HttpFoundation\Response;

class FailedPasswordResetResponse implements FailedPasswordResetResponseContract
{
    /**
     * 無効な再設定情報をトークンエラーとして返す。
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $message = (string) trans(Password::INVALID_TOKEN);

        return $request->wantsJson()
            ? new JsonResponse([
                'message' => $message,
                'errors' => ['token' => [$message]],
            ], 422)
            : back()
                ->withInput($request->only('email'))
                ->withErrors(['token' => $message]);
    }
}
