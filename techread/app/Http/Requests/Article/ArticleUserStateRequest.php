<?php

namespace App\Http\Requests\Article;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * 記事詳細画面から送信されるユーザー別状態更新を検証するRequest。
 *
 * statusだけ更新、memoだけ更新のどちらも許可するため、項目単位で任意入力にしている。
 */
class ArticleUserStateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // ユーザーごとの状態更新なので、未ログインユーザーからの更新は許可しない
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'sometimes',
                'required',
                Rule::in(['unselected', 'accepted', 'pending', 'rejected']),
            ],
            'memo' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        // PATCHで空リクエストを受けると何も変更されないため、最低1項目は必須にする
        $validator->after(function (Validator $validator) {
            if (! $this->hasAny(['status', 'memo'])) {
                $validator->errors()->add(
                    'payload',
                    'status または memoのどちらかは必須です。'
                );
            }
        });
    }
}
