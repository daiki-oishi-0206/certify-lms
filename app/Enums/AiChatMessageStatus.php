<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * AIチャットのメッセージ応答状態を表すEnum。
 */
enum AiChatMessageStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '応答待ち',
            self::Completed => '完了',
            self::Error => 'エラー',
        };
    }
}
