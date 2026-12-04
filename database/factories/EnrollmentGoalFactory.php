<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentGoal>
 */
class EnrollmentGoalFactory extends Factory
{
    protected $model = EnrollmentGoal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'title' => fake()->realText(30),
            'target_date' => fake()->optional()->dateTimeBetween('now', '+3 months')?->format('Y-m-d'),
            'description' => fake()->optional()->realText(100),
            'achieved_at' => null,
        ];
    }

    /**
     * 達成済みの目標
     */
    public function achieved(): static
    {
        return $this->state(fn() => [
            'achieved_at' => now(),
        ]);
    }

    /**
     * 未達成の目標
     */
    public function unachieved(): static
    {
        return $this->state(fn() => [
            'achieved_at' => null,
        ]);
    }

    /**
     * 目標日なし
     */
    public function withoutTargetDate(): static
    {
        return $this->state(fn() => [
            'target_date' => null,
        ]);
    }

    /**
     * 詳細なし
     */
    public function withoutDescription(): static
    {
        return $this->state(fn() => [
            'description' => null,
        ]);
    }
}
