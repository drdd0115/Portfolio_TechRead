<?php

namespace App\Actions\Fortify;

use App\Actions\Fortify\Concerns\ThrowsInvalidCredentialsException;
use Laravel\Fortify\Actions\AttemptToAuthenticate as FortifyAttemptToAuthenticate;

/**
 * Fortifyの認証処理を拡張し、認証失敗をcredentialsエラーへ統一する。
 *
 * メールアドレスとパスワードのどちらが不正かを外部から推測されないようにする。
 */
class AttemptToAuthenticate extends FortifyAttemptToAuthenticate
{
    use ThrowsInvalidCredentialsException;
}
