<?php

namespace App\Http\Requests\Article;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 記事一覧APIの検索条件を検証するRequest。
 *
 * Controllerにバリデーションを置かず、URLクエリとして受け取れる値をここで制限する。
 */
class ArticleIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // 記事一覧はログインユーザーごとの状態を含むため、認証済みユーザーだけ許可する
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
            'keyword' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:m_categories,id'],
            // MVPでは画面に出していないが、APIとしては今後のステータス絞り込みに備える
            'status' => [
                'nullable',
                Rule::in(['unselected', 'accepted', 'pending', 'rejected']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
