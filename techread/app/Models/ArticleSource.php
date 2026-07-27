<?php

namespace App\Models;

use Database\Factories\ArticleSourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 記事の取得元サイトを表すModel。
 */
class ArticleSource extends Model
{
    /** @use HasFactory<ArticleSourceFactory> */
    use HasFactory;

    protected $table = 'm_article_sources';

    protected $fillable = [
        'name',
        'base_url',
    ];

    /**
     * 取得元に紐づく記事を取得する。
     *
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'source_id');
    }
}
