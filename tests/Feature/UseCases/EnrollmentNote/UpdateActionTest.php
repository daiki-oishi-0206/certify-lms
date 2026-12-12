<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentNote;

use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use App\UseCases\EnrollmentNote\UpdateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateActionTest extends TestCase
{
    use RefreshDatabase;

    // No.2 コーチが自分のメモを更新
    public function test_successfully_updates_enrollment_note(): void
    {
        // Arrange
        $coach = User::factory()->coach()->inProgress()->create();
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create([
                'body' => '更新前のメモ',
            ]);

        // Act
        $updatedNote = app(UpdateAction::class)($note, [
            'body' => '更新後のメモ',
        ]);

        // Assert
        $this->assertSame($note->id, $updatedNote->id);
        $this->assertSame('更新後のメモ', $updatedNote->body);

        $this->assertDatabaseHas('enrollment_notes', [
            'id' => $note->id,
            'body' => '更新後のメモ',
        ]);
    }
}
