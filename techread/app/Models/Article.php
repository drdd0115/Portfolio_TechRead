<?php

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 取得した技術記事を表すModel。
 *
 * 記事本体は取得元・カテゴリ・ユーザー別状態と関連して画面に表示される。
 */
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    protected $table = 't_articles';

    protected $fillable = [
        'source_id',
        'title',
        'summary',
        'url',
        'published_at',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * 記事の取得元を取得する。
     *
     * @return BelongsTo<ArticleSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ArticleSource::class, 'source_id');
    }

    /**
     * 記事に設定されたカテゴリを取得する。
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        // 記事とカテゴリは多対多のため、中間テーブルを明示して紐づける
        return $this->belongsToMany(
            Category::class,
            'rel_article_categories',
            'article_id',
            'category_id'
        )->withPivot('created_at');
    }

    /**
     * ユーザーごとの記事状態を取得する。
     *
     * @return HasMany<UserArticle, $this>
     */
    public function userArticles(): HasMany
    {
        // ステータスやメモは記事本体ではなく、ユーザーごとの状態として管理する
        return $this->hasMany(UserArticle::class, 'article_id');
    }
}
