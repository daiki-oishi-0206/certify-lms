<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * AIチャットのメッセージ送信者を表すEnum。
 */
enum AiChatMessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::User => '受講生',
            self::Assistant => 'AI',
        };
    }
}
