<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentNote>
 */
class EnrollmentNoteFactory extends Factory
{
    protected $model = EnrollmentNote::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'author_id' => User::factory(),
            'body' => fake()->paragraphs(2, true),
        ];
    }

    public function forEnrollment(Enrollment $enrollment): static
    {
        return $this->state(fn() => [
            'enrollment_id' => $enrollment->id,
        ]);
    }

    public function writtenBy(User $user): static
    {
        return $this->state(fn() => [
            'author_id' => $user->id,
        ]);
    }
}
