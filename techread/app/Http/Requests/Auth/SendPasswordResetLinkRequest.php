<?php

namespace App\Http\Requests\Auth;

use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\SendPasswordResetLinkRequest as FortifySendPasswordResetLinkRequest;

class SendPasswordResetLinkRequest extends FortifySendPasswordResetLinkRequest
{
    /**
     * パスワード再設定メールの送信先を検証する。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            Fortify::email() => [
                'required',
                'string',
                'email:rfc,strict',
                'max:150',
            ],
        ];
    }
}
