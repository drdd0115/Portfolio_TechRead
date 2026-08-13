<?php

namespace App\Http\Requests\Auth;

use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class LoginRequest extends FortifyLoginRequest
{
    /**
     * ログイン情報の入力形式を検証する。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            Fortify::username() => [
                'required',
                'string',
                'email:rfc,strict',
                'max:150',
            ],
            'password' => [
                'required',
                'string',
                'max:20',
            ],
            'remember' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
