<?php

namespace App\Enums;

/**
 * 記事取得処理の実行状態。
 */
enum ArticleFetchStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /**
     * キューワーカーによる処理が継続中か判定する。
     */
    public function isActive(): bool
    {
        return match ($this) {
            self::Queued, self::Processing => true,
            self::Succeeded, self::Failed => false,
        };
    }

    /**
     * ポーリングを終了できる状態か判定する。
     */
    public function isTerminal(): bool
    {
        return ! $this->isActive();
    }
}
