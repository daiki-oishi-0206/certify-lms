<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentNote;

use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use App\UseCases\EnrollmentNote\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteActionTest extends TestCase
{
    use RefreshDatabase;

    // No.3 コーチが自分のメモを削除
    public function test_successfully_deletes_enrollment_note(): void
    {
        // Arrange
        $coach = User::factory()->coach()->inProgress()->create();
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();
        $note = EnrollmentNote::factory()
            ->for($enrollment)
            ->for($coach, 'author')
            ->create();

        // Act
        app(DeleteAction::class)($note);

        // Assert
        $this->assertDatabaseMissing('enrollment_notes', [
            'id' => $note->id,
        ]);
    }
}
