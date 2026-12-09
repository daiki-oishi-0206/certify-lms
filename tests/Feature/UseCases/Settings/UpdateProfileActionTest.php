<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Settings;

use App\Models\User;
use App\UseCases\Settings\UpdateProfileAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateProfileActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 名前・自己紹介の更新
    public function test_successfully_updates_profile(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'name' => '更新前の名前',
            'bio' => '更新前の自己紹介',
        ]);

        // Act
        app(UpdateProfileAction::class)($user, [
            'name' => '更新後の名前',
            'bio' => '更新後の自己紹介',
        ]);

        // Assert
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => '更新後の名前',
            'bio' => '更新後の自己紹介',
        ]);
    }

    // No.2 面談URLの更新
    public function test_successfully_updates_meeting_url(): void
    {
        // Arrange
        $user = User::factory()->coach()->create([
            'meeting_url' => 'https://example.com/old',
        ]);

        // Act
        app(UpdateProfileAction::class)($user, [
            'name' => $user->name,
            'bio' => $user->bio,
            'meeting_url' => 'https://example.com/new',
        ]);

        // Assert
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'meeting_url' => 'https://example.com/new',
        ]);
    }

    // No.3 面談URLを渡さず更新
    public function test_preserves_meeting_url_when_not_provided(): void
    {
        // Arrange
        $meetingUrl = 'https://example.com/meeting';

        $user = User::factory()->coach()->create([
            'meeting_url' => $meetingUrl,
        ]);

        // Act
        app(UpdateProfileAction::class)($user, [
            'name' => '更新後の名前',
            'bio' => '更新後の自己紹介',
        ]);

        // Assert
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => '更新後の名前',
            'meeting_url' => $meetingUrl,
        ]);
    }
}
