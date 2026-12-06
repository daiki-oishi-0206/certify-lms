<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\NotificationPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationPolicyTest extends TestCase
{
    use RefreshDatabase;

    private NotificationPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new NotificationPolicy;
    }

    // No.1 受講生が通知一覧を閲覧
    public function test_student_can_view_notification_list(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $this->assertTrue($this->policy->viewAny($student));
    }

    // No.2 コーチが通知一覧を閲覧
    public function test_coach_can_view_notification_list(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();

        $this->assertTrue($this->policy->viewAny($coach));
    }

    // No.3 受講生が自分の通知を閲覧
    public function test_student_can_view_own_notification(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        $this->assertTrue($this->policy->view($student, $notification));
    }

    // No.4 受講生が他人の通知を閲覧
    public function test_student_cannot_view_another_users_notification(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($otherStudent);

        $this->assertFalse($this->policy->view($student, $notification));
    }

    // No.5 受講生が自分の通知を既読にする
    public function test_student_can_mark_own_notification_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($student);

        $this->assertTrue($this->policy->markAsRead($student, $notification));
    }

    // No.6 受講生が他人の通知を既読にする
    public function test_student_cannot_mark_another_users_notification_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();
        $notification = $this->createNotification($otherStudent);

        $this->assertFalse($this->policy->markAsRead($student, $notification));
    }

    // No.7 受講生がすべての通知を既読にする
    public function test_student_can_mark_all_notifications_as_read(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $this->assertTrue($this->policy->markAllAsRead($student));
    }

    // No.8 コーチがすべての通知を既読にする
    public function test_coach_can_mark_all_notifications_as_read(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();

        $this->assertTrue($this->policy->markAllAsRead($coach));
    }

    private function createNotification(User $user): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'chat_message_received',
            'data' => [
                'title' => 'テスト通知',
                'message' => 'テストメッセージ',
            ],
        ]);
    }
}
