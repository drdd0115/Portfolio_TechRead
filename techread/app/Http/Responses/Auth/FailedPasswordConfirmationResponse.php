<?php

namespace App\Http\Responses\Auth;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordConfirmationResponse as FailedPasswordConfirmationResponseContract;
use Symfony\Component\HttpFoundation\Response;

class FailedPasswordConfirmationResponse implements FailedPasswordConfirmationResponseContract
{
    /**
     * パスワード確認失敗を入力エラーとして返却する。
     *
     * @throws ValidationException
     */
    public function toResponse($request): Response
    {
        $message = (string) trans('auth.password');

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'password' => [$message],
            ]);
        }

        return back()->withErrors([
            'password' => $message,
        ]);
    }
}
