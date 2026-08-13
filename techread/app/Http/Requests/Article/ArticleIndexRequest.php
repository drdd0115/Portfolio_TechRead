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
    public function authorize(): bool
    {
        // 記事一覧はログインユーザーごとの状態を含むため、認証済みユーザーだけ許可する
        return $this->user() !== null;
    }

    /**
     * 記事一覧で受け付ける検索条件を定義する。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:m_categories,id'],
            'status' => [
                'nullable',
                Rule::in(['unselected', 'accepted', 'pending', 'rejected']),
            ],
            'published_from' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'published_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:published_from',
                'before_or_equal:today',
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * 前後の空白によって意図した記事を検索できなくなることを防ぐ。
     */
    protected function prepareForValidation(): void
    {
        $keyword = $this->input('keyword');

        if (is_string($keyword)) {
            $this->merge([
                'keyword' => trim($keyword),
            ]);
        }
    }
}
