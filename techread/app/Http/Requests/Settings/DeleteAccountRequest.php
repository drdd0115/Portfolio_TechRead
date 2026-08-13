<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * ログインユーザーだけがアカウントを削除できる。
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * アカウント削除時の入力内容を検証する。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['password' => $this->currentPasswordRules()];
    }
}
