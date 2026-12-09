<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\EnrollmentNote;

use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use App\UseCases\EnrollmentNote\StoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 コーチがメモを登録
    public function test_successfully_creates_enrollment_note(): void
    {
        // Arrange
        $coach = User::factory()->coach()->inProgress()->create();
        $student = User::factory()->student()->inProgress()->create();
        $enrollment = Enrollment::factory()->for($student)->learning()->create();

        // Act
        $note = app(StoreAction::class)($enrollment, $coach, [
            'body' => '学習の進捗が順調。',
        ]);

        // Assert
        $this->assertInstanceOf(EnrollmentNote::class, $note);
        $this->assertSame($enrollment->id, $note->enrollment_id);
        $this->assertSame($coach->id, $note->author_id);

        $this->assertDatabaseHas('enrollment_notes', [
            'id' => $note->id,
            'enrollment_id' => $enrollment->id,
            'author_id' => $coach->id,
            'body' => '学習の進捗が順調。',
        ]);
    }
}
