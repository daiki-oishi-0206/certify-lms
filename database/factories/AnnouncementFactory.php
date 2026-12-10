<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AnnouncementTargetType;
use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_by_user_id' => User::factory()->admin(),
            'title' => fake()->sentence(6),
            'body' => fake()->realText(500),
            'target_type' => AnnouncementTargetType::AllStudents,
            'target_certification_id' => null,
            'target_user_id' => null,
            'dispatched_count' => 0,
            'dispatched_at' => null,
        ];
    }

    public function forCertification(): static
    {
        return $this->state(fn() => [
            'target_type' => AnnouncementTargetType::Certification,
            'target_certification_id' => Certification::factory(),
            'target_user_id' => null,
        ]);
    }

    public function forUser(): static
    {
        return $this->state(fn() => [
            'target_type' => AnnouncementTargetType::User,
            'target_certification_id' => null,
            'target_user_id' => User::factory()->student(),
        ]);
    }

    public function dispatched(): static
    {
        return $this->state(fn() => [
            'dispatched_count' => fake()->numberBetween(1, 100),
            'dispatched_at' => now(),
        ]);
    }
}
