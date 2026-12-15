<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Announcement;

use App\Enums\AnnouncementTargetType;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'title' => 'お知らせタイトル',
            'body' => 'お知らせ本文',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ];
    }

    private function submitAs(User $user, array $payload)
    {
        return $this->actingAs($user)
            ->postJson(route('admin.announcements.store'), $payload);
    }

    public function test_admin_can_submit_all_students_announcement(): void
    {
        // No.1 管理者がお知らせを全受講生向けに配信
        $admin = User::factory()->admin()->create();

        $response = $this->submitAs($admin, $this->validPayload());

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('announcements', [
            'title' => 'お知らせタイトル',
            'target_type' => AnnouncementTargetType::AllStudents->value,
        ]);
    }

    public function test_admin_can_submit_certification_announcement(): void
    {
        // No.2 管理者がお知らせを資格指定で配信
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => $certification->id,
        ]);

        $response = $this->submitAs($admin, $payload);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('announcements', [
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => $certification->id,
        ]);
    }

    public function test_admin_can_submit_user_announcement(): void
    {
        // No.3 管理者がお知らせをユーザー指定で配信
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => $student->id,
        ]);

        $response = $this->submitAs($admin, $payload);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('announcements', [
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => $student->id,
        ]);
    }

    public function test_required_fields_are_required(): void
    {
        // No.4 必須項目を未入力で配信
        $admin = User::factory()->admin()->create();

        foreach (['title', 'body', 'target_type'] as $field) {
            $payload = array_merge($this->validPayload(), [
                $field => '',
            ]);

            $this->submitAs($admin, $payload)
                ->assertJsonValidationErrors($field);
        }
    }

    public function test_target_type_must_be_valid_enum(): void
    {
        // No.5 不正な配信対象で配信
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => 'unknown',
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_type');
    }

    public function test_title_and_body_must_not_exceed_character_limits(): void
    {
        // No.6 文字数上限を超えて配信
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'title' => str_repeat('a', 201),
            'body' => str_repeat('a', 5001),
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors(['title', 'body']);
    }

    public function test_certification_id_is_required_for_certification_target(): void
    {
        // No.7 資格指定で資格ID未入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::Certification->value,
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_certification_id');
    }

    public function test_certification_id_must_be_valid_ulid(): void
    {
        // No.8 資格指定で不正な資格IDを入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => 'not-ulid',
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_certification_id');
    }

    public function test_certification_id_must_exist(): void
    {
        // No.9 資格指定で存在しない資格IDを入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::Certification->value,
            'target_certification_id' => (string) Str::ulid(),
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_certification_id');
    }

    public function test_certification_id_is_prohibited_for_all_target(): void
    {
        // No.10 全受講生向けで資格IDを入力
        $admin = User::factory()->admin()->create();
        $certification = Certification::factory()->create();

        $payload = array_merge($this->validPayload(), [
            'target_certification_id' => $certification->id,
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_certification_id');
    }

    public function test_user_id_is_required_for_user_target(): void
    {
        // No.11 ユーザー指定で受講生ID未入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::User->value,
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_user_id');
    }

    public function test_user_id_must_be_valid_ulid(): void
    {
        // No.12 ユーザー指定で不正な受講生IDを入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => 'not-ulid',
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_user_id');
    }

    public function test_user_id_must_exist(): void
    {
        // No.13 ユーザー指定で存在しない受講生IDを入力
        $admin = User::factory()->admin()->create();

        $payload = array_merge($this->validPayload(), [
            'target_type' => AnnouncementTargetType::User->value,
            'target_user_id' => (string) Str::ulid(),
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_user_id');
    }

    public function test_user_id_is_prohibited_for_all_target(): void
    {
        // No.14 全受講生向けで受講生IDを入力
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $payload = array_merge($this->validPayload(), [
            'target_user_id' => $student->id,
        ]);

        $this->submitAs($admin, $payload)
            ->assertJsonValidationErrors('target_user_id');
    }
}
