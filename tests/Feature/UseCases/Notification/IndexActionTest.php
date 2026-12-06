<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Notification;

use App\Models\User;
use App\UseCases\Notification\IndexAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class IndexActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 通知一覧取得
    public function test_returns_notifications_in_latest_order(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $older = $this->createNotification($student, now()->subMinute());
        $newer = $this->createNotification($student, now());

        $result = app(IndexAction::class)(
            $student,
            ['tab' => 'all'],
        );

        $this->assertSame(
            [$newer->id, $older->id],
            $result->getCollection()->modelKeys(),
        );
    }

    // No.2 未読通知のみ取得
    public function test_returns_unread_notifications_only(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $unread = $this->createNotification($student);
        $this->createNotification($student, readAt: now());

        $result = app(IndexAction::class)(
            $student,
            ['tab' => 'unread'],
        );

        $this->assertSame(
            [$unread->id],
            $result->getCollection()->modelKeys(),
        );
    }

    // No.3 通知がない場合の一覧取得
    public function test_returns_empty_collection_when_user_has_no_notifications(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        $result = app(IndexAction::class)(
            $student,
            ['tab' => 'all'],
        );

        $this->assertCount(0, $result->items());
        $this->assertSame(0, $result->total());
    }

    // No.4 他ユーザーの通知を取得しない
    public function test_does_not_return_another_users_notifications(): void
    {
        $student = User::factory()->student()->inProgress()->create();
        $otherStudent = User::factory()->student()->inProgress()->create();

        $ownNotification = $this->createNotification($student);
        $this->createNotification($otherStudent);

        $result = app(IndexAction::class)(
            $student,
            ['tab' => 'all'],
        );

        $this->assertSame(
            [$ownNotification->id],
            $result->getCollection()->modelKeys(),
        );
    }

    // No.5 ページネーション
    public function test_paginates_notifications_with_twenty_per_page(): void
    {
        $student = User::factory()->student()->inProgress()->create();

        foreach (range(1, 21) as $i) {
            $this->createNotification(
                $student,
                now()->subSeconds($i),
            );
        }

        $result = app(IndexAction::class)(
            $student,
            ['tab' => 'all'],
        );

        $this->assertSame(20, $result->perPage());
        $this->assertSame(21, $result->total());
        $this->assertCount(20, $result->items());
        $this->assertSame(2, $result->lastPage());
    }

    private function createNotification(
        User $user,
        mixed $createdAt = null,
        mixed $readAt = null,
    ): DatabaseNotification {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'chat_message_received',
            'data' => [
                'title' => 'テスト通知',
                'message' => 'テストメッセージ',
            ],
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
            'read_at' => $readAt,
        ]);
    }
}
