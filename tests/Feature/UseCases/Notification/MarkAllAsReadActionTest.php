<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Notification;

use App\Models\User;
use App\UseCases\Notification\MarkAllAsReadAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarkAllAsReadActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 未読通知を一括既読
    public function test_marks_all_unread_notifications_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $first = $this->createNotification($student);
        $second = $this->createNotification($student);

        app(MarkAllAsReadAction::class)($student);

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
    }

    // No.2 既読通知は変更しない
    public function test_does_not_change_already_read_notifications(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $readAt = now()->subDay();

        $notification = $this->createNotification($student, $readAt);

        app(MarkAllAsReadAction::class)($student);

        $this->assertEquals(
            $readAt->toDateTimeString(),
            $notification->fresh()->read_at->toDateTimeString(),
        );
    }

    // No.3 他ユーザーの通知を変更しない
    public function test_does_not_mark_another_users_notifications_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();

        $ownNotification = $this->createNotification($student);
        $otherNotification = $this->createNotification($otherStudent);

        app(MarkAllAsReadAction::class)($student);

        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    // No.4 未読通知がない場合の一括既読
    public function test_completes_without_error_when_no_unread_notifications_exist(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $this->assertNull(
            app(MarkAllAsReadAction::class)($student),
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
