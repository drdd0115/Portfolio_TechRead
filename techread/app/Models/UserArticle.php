<?php

namespace App\Models;

use Database\Factories\UserArticleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ユーザーごとの記事状態を表すModel。
 *
 * 記事自体は全ユーザー共通で保持し、ステータスやメモはこのテーブルで個別管理する。
 */
class UserArticle extends Model
{
    /** @use HasFactory<UserArticleFactory> */
    use HasFactory;

    protected $table = 't_user_articles';

    protected $fillable = [
        'user_id',
        'article_id',
        'memo',
        'is_favorite',
        'status',
        'read_status',
        'decided_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
            'decided_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    /**
     * 記事状態を所有するユーザーを取得する。
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 状態の対象記事を取得する。
     *
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
