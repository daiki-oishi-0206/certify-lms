<?php

declare(strict_types=1);

namespace App\UseCases\QaBoard;

use App\Enums\NotificationType;
use App\Models\QaReply;
use App\Models\QaThread;
use App\Models\User;
use App\Notifications\BusinessNotification;
use Illuminate\Support\Facades\DB;

final class StoreReplyAction
{
    public function __invoke(QaThread $thread, User $user, string $body): QaReply
    {
        return DB::transaction(function () use ($thread, $user, $body) {
            $reply = $thread->replies()->create([
                'user_id' => $user->id,
                'body' => $body,
            ]);

            DB::afterCommit(function () use ($thread, $user): void {
                $recipient = $thread->user;

                // 質問者本人の回答なら通知しない
                if ($recipient === null || $recipient->id === $user->id) {
                    return;
                }

                // 受講中・卒業済みのユーザーだけ通知
                if (! in_array($recipient->status, [
                    \App\Enums\UserStatus::InProgress,
                    \App\Enums\UserStatus::Graduated,
                ], true)) {
                    return;
                }

                $recipient->notify(new BusinessNotification(
                    NotificationType::QaReplyReceived,
                    'Q&Aに回答が届きました',
                    'あなたの質問に回答が届きました。',
                    route('qa-board.show', $thread),
                ));
            });

            return $reply;
        });
    }
}
