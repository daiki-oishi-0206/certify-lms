<?php

declare(strict_types=1);

namespace Tests\Feature\Http\EnrollmentNote;

use App\Models\Certification;
use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnrollmentNoteControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 コーチがメモを追加できる
    public function test_coach_can_store_enrollment_note(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();
        $enrollment = $this->createAssignedEnrollment($coach);

        $response = $this->actingAs($coach)->post(
            route('enrollments.notes.store', $enrollment),
            ['body' => '学習の進捗を確認した。']
        );

        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', 'メモを追加しました。');

        $this->assertDatabaseHas('enrollment_notes', [
            'enrollment_id' => $enrollment->id,
            'author_id' => $coach->id,
            'body' => '学習の進捗を確認した。',
        ]);
    }

    // No.2 コーチが自分のメモの編集画面を表示できる
    public function test_coach_can_view_edit_screen_for_own_note(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();
        $enrollment = $this->createAssignedEnrollment($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();

        $response = $this->actingAs($coach)->get(
            route('enrollment-notes.edit', $note)
        );

        $response->assertOk();
        $response->assertViewIs('enrollment-note.edit');
        $response->assertViewHas('note', $note);
    }

    // No.3 コーチが自分のメモを更新できる
    public function test_coach_can_update_own_note(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();
        $enrollment = $this->createAssignedEnrollment($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();

        $response = $this->actingAs($coach)->patch(
            route('enrollment-notes.update', $note),
            ['body' => '学習計画を見直した。']
        );

        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', 'メモを更新しました。');

        $this->assertDatabaseHas('enrollment_notes', [
            'id' => $note->id,
            'body' => '学習計画を見直した。',
        ]);
    }

    // No.4 コーチが自分のメモを削除できる
    public function test_coach_can_delete_own_note(): void
    {
        $coach = User::factory()->coach()->inProgress()->create();
        $enrollment = $this->createAssignedEnrollment($coach);
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();

        $response = $this->actingAs($coach)->delete(
            route('enrollment-notes.destroy', $note)
        );

        $response->assertRedirect(route('enrollments.show', $enrollment));
        $response->assertSessionHas('success', 'メモを削除しました。');

        $this->assertDatabaseMissing('enrollment_notes', [
            'id' => $note->id,
        ]);
    }

    private function createAssignedEnrollment(User $coach): Enrollment
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->inProgress()->create();
        $certification = Certification::factory()->published()->create();

        CertificationCoachAssignment::create([
            'id' => (string) Str::ulid(),
            'certification_id' => $certification->id,
            'user_id' => $coach->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);

        return Enrollment::factory()
            ->for($student)
            ->for($certification)
            ->learning()
            ->create();
    }
}
