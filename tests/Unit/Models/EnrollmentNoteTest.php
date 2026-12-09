<?php

declare(strict_types=1);

namespace Tests\Models;

use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentNoteTest extends TestCase
{
    use RefreshDatabase;

    // No.1 EnrollmentNoteモデルの正常動作
    public function test_enrollment_note_can_be_saved_successfully(): void
    {
        // Arrange
        $enrollment = Enrollment::factory()->create();
        $author = User::factory()->coach()->create();

        // Act
        $note = EnrollmentNote::factory()->create([
            'enrollment_id' => $enrollment->id,
            'author_id' => $author->id,
            'body' => '学習の進捗を確認しました。',
        ]);

        // Assert
        $this->assertDatabaseHas('enrollment_notes', [
            'id' => $note->id,
            'enrollment_id' => $enrollment->id,
            'author_id' => $author->id,
            'body' => '学習の進捗を確認しました。',
        ]);
    }

    // No.2 EnrollmentNoteからEnrollmentへのリレーション
    public function test_enrollment_note_belongs_to_enrollment(): void
    {
        // Arrange
        $enrollment = Enrollment::factory()->create();
        $note = EnrollmentNote::factory()->for($enrollment)->create();

        // Act
        $relatedEnrollment = $note->enrollment;

        // Assert
        $this->assertTrue($relatedEnrollment->is($enrollment));
    }

    // No.3 EnrollmentNoteからUserへのリレーション
    public function test_enrollment_note_belongs_to_author(): void
    {
        // Arrange
        $author = User::factory()->coach()->create();
        $note = EnrollmentNote::factory()->for($author, 'author')->create();

        // Act
        $relatedAuthor = $note->author;

        // Assert
        $this->assertTrue($relatedAuthor->is($author));
    }
}
