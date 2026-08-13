<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * ログインユーザーのパスワードを更新する。
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $validated = Validator::make(
            $input,
            [
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
                'password_confirmation' => $this->passwordConfirmationRules(),
            ],
        )->validate();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();
    }
}
