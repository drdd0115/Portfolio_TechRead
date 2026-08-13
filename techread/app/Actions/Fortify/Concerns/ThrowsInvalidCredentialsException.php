<?php

namespace App\Actions\Fortify\Concerns;

use Illuminate\Validation\ValidationException;

trait ThrowsInvalidCredentialsException
{
    /**
     * 認証失敗を入力項目とは独立したエラーとして返す。
     *
     * メールアドレスの存在を推測されないよう、認証失敗には共通文言を使用する。
     *
     * @throws ValidationException
     */
    protected function throwFailedAuthenticationException($request): void
    {
        $this->limiter->increment($request);

        throw ValidationException::withMessages([
            'credentials' => [trans('auth.failed')],
        ]);
    }
}
