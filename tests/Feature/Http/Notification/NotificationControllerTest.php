<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 通知一覧表示
    public function test_student_can_view_notification_list(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        $response = $this->actingAs($student)
            ->get(route('notifications.index'));

        $response->assertOk()
            ->assertViewIs('notifications.index')
            ->assertViewHas('notifications', function ($notifications) use ($notification) {
                return $notifications->contains('id', $notification->id);
            })
            ->assertViewHas('unreadCount', 1)
            ->assertViewHas('tab', 'all');
    }

    // No.2 未読通知一覧表示
    public function test_student_can_view_unread_notification_list(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $unread = $this->createNotification($student);
        $this->createNotification($student, readAt: now());

        $response = $this->actingAs($student)
            ->get(route('notifications.index', ['tab' => 'unread']));

        $response->assertOk()
            ->assertViewHas('notifications', function ($notifications) use ($unread) {
                return $notifications->count() === 1
                    && $notifications->contains('id', $unread->id);
            })
            ->assertViewHas('tab', 'unread');
    }

    // No.3 個別通知表示
    public function test_student_can_view_own_notification(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        $response = $this->actingAs($student)
            ->get(route('notifications.show', $notification));

        $response->assertOk()
            ->assertViewIs('notifications.show')
            ->assertViewHas('notification', $notification);
    }

    // No.4 他人の通知詳細表示を拒否
    public function test_student_cannot_view_another_users_notification(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($otherStudent);

        $response = $this->actingAs($student)
            ->get(route('notifications.show', $notification));

        $response->assertForbidden();
    }

    // No.5 個別通知の既読化と業務画面への遷移
    public function test_marks_notification_as_read_and_redirects_to_internal_url(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $url = route('notifications.index');
        $notification = $this->createNotification(
            $student,
            actionUrl: $url,
        );

        $response = $this->actingAs($student)
            ->post(route('notifications.markAsRead', $notification));

        $response->assertRedirect($url);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    // No.6 遷移先がない通知の既読化
    public function test_marks_notification_as_read_and_redirects_to_notification_detail_without_action_url(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        $response = $this->actingAs($student)
            ->post(route('notifications.markAsRead', $notification));

        $response->assertRedirect(
            route('notifications.show', $notification),
        );

        $this->assertNotNull($notification->fresh()->read_at);
    }

    // No.7 外部URLが指定された通知の既読化
    public function test_marks_notification_as_read_and_rejects_external_url(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification(
            $student,
            actionUrl: 'https://example.com/external',
        );

        $response = $this->actingAs($student)
            ->post(route('notifications.markAsRead', $notification));

        $response->assertRedirect(
            route('notifications.show', $notification),
        );

        $this->assertNotNull($notification->fresh()->read_at);
    }

    // No.8 他人の通知の既読化を拒否
    public function test_student_cannot_mark_another_users_notification_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($otherStudent);

        $response = $this->actingAs($student)
            ->post(route('notifications.markAsRead', $notification));

        $response->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);
    }

    // No.9 通知の一括既読化
    public function test_student_can_mark_all_notifications_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();

        $first = $this->createNotification($student);
        $second = $this->createNotification($student);
        $otherNotification = $this->createNotification($otherStudent);

        $response = $this->actingAs($student)
            ->post(route('notifications.markAllAsRead'));

        $response->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', 'すべての通知を既読にしました。');

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    private function createNotification(
        User $user,
        ?string $actionUrl = null,
        mixed $readAt = null,
    ): DatabaseNotification {
        $data = [
            'title' => 'テスト通知',
            'message' => 'テストメッセージ',
        ];

        if ($actionUrl !== null) {
            $data['action_url'] = $actionUrl;
        }

        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'chat_message_received',
            'data' => $data,
            'read_at' => $readAt,
        ]);
    }
}
