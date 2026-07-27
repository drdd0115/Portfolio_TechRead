<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 記事に付与するカテゴリを表すModel。
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'm_categories';

    protected $fillable = [
        'name',
    ];

    /**
     * カテゴリに紐づく記事を取得する。
     *
     * @return BelongsToMany<Article, $this>
     */
    public function articles(): BelongsToMany
    {
        // カテゴリから記事一覧を参照できるよう、記事側と同じ中間テーブルを使う
        return $this->belongsToMany(
            Article::class,
            'rel_article_categories',
            'category_id',
            'article_id'
        )->withPivot('created_at');
    }
}
