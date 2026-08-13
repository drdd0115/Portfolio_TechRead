<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'max:20', Password::default()];
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'max:20', 'current_password'];
    }

    /**
     * 確認用パスワードの入力形式と一致を検証するルールを返す。
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function passwordConfirmationRules(): array
    {
        return [
            'required',
            'string',
            'max:20',
            'same:password',
        ];
    }
}
