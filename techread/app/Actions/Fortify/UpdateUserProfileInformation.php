<?php

namespace App\Actions\Fortify;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    use ProfileValidationRules;

    /**
     * ログインユーザーのプロフィール情報を更新する。
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $validated = Validator::make(
            $input,
            $this->profileRules($user->id),
        )->validate();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        // 将来のメール確認機能に備え、アドレス変更時は確認状態を引き継がない
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }
}
