<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Announcement;

use App\Enums\AnnouncementTargetType;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AnnouncementControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 お知らせ一覧画面の表示
    public function test_admin_can_view_announcement_list(): void
    {
        $admin = User::factory()->admin()->create();
        $announcement = Announcement::factory()->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.announcements.index'));

        $response->assertOk()
            ->assertViewIs('announcement.management.index')
            ->assertViewHas('announcements', function ($announcements) use ($announcement) {
                return $announcements->contains('id', $announcement->id);
            });
    }

    // No.2 お知らせ詳細画面の表示
    public function test_admin_can_view_announcement_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $announcement = Announcement::factory()->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.announcements.show', $announcement));

        $response->assertOk()
            ->assertViewIs('announcement.management.show')
            ->assertViewHas('announcement', function ($result) use ($announcement) {
                return $result->id === $announcement->id;
            });
    }

    // No.3 お知らせ新規作成画面の表示
    public function test_admin_can_view_announcement_create_form(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.announcements.create'));

        $response->assertOk()
            ->assertViewIs('announcement.management.create');
    }

    // No.4 お知らせの配信
    public function test_admin_can_store_announcement(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'テストタイトル',
                'body' => 'テスト本文',
                'target_type' => AnnouncementTargetType::AllStudents->value,
            ]);

        $announcement = Announcement::query()->firstOrFail();

        $response->assertRedirect(
            route('admin.announcements.show', $announcement),
        )->assertSessionHas(
            'success',
            "お知らせを配信しました。({$announcement->dispatched_count}件)",
        );

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'created_by_user_id' => $admin->id,
            'title' => 'テストタイトル',
            'body' => 'テスト本文',
        ]);
    }
}
