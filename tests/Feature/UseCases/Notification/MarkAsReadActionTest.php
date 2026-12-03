<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Notification;

use App\Models\User;
use App\UseCases\Notification\MarkAsReadAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarkAsReadActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 未読通知を既読に変更
    public function test_marks_unread_notification_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        app(MarkAsReadAction::class)($notification);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    // No.2 既読通知を再度既読化
    public function test_does_not_change_read_at_when_notification_is_already_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $readAt = now()->subDay();

        $notification = $this->createNotification($student, $readAt);

        app(MarkAsReadAction::class)($notification);

        $this->assertEquals(
            $readAt->toDateTimeString(),
            $notification->fresh()->read_at->toDateTimeString(),
        );
    }

    private function createNotification(
        User $user,
        mixed $readAt = null,
    ): DatabaseNotification {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'chat_message_received',
            'data' => [
                'title' => 'テスト通知',
                'message' => 'テストメッセージ',
            ],
            'read_at' => $readAt,
        ]);
    }
}
