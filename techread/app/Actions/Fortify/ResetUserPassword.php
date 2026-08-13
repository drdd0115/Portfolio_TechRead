<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * 再設定用の入力を検証し、ユーザーのパスワードを更新する。
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
            'password_confirmation' => $this->passwordConfirmationRules(),
        ])->validate();

        // Fortifyが特定したユーザーへ、検証済みのパスワードだけを設定する
        $user->forceFill([
            'password' => $input['password'],
        ])->save();
    }
}
