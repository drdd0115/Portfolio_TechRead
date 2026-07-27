<?php

namespace App\Models;

use App\Enums\ArticleFetchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 記事取得処理の実行状態と結果を保持するModel。
 *
 * @property string $id
 * @property int|null $requested_by
 * @property ArticleFetchStatus $status
 * @property int $created_count
 * @property int $updated_count
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ArticleFetchRun extends Model
{
    use HasUlids, MassPrunable;

    protected $table = 't_article_fetch_runs';

    protected $fillable = [
        'requested_by',
        'status',
        'created_count',
        'updated_count',
        'started_at',
        'finished_at',
    ];

    /**
     * DBの文字列をEnumや日時へ変換する。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ArticleFetchStatus::class,
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    private const RETENTION_DAYS = 30;

    /**
     * 完了済みの履歴だけを30日後に削除する。
     *
     * 実行中のレコードはJobの更新先として必要なため、削除対象に含めない。
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereIn('status', [
                ArticleFetchStatus::Succeeded->value,
                ArticleFetchStatus::Failed->value,
            ])
            ->whereNotNull('finished_at')
            ->where('finished_at', '<=', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * 記事取得を実行したユーザーを取得する。
     *
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
