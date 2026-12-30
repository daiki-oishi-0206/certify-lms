<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\GoogleCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * GoogleCredentialモデルの保存・リレーション・Castを検証するUnitテスト。
 */
class GoogleCredentialTest extends TestCase
{
    use RefreshDatabase;

    // No.1 GoogleCredentialモデルの正常動作
    public function test_google_credential_can_be_saved_successfully(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        // Act
        $credential = GoogleCredential::create([
            'user_id' => $user->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        // Assert
        $this->assertDatabaseHas('google_credentials', [
            'id' => $credential->id,
            'user_id' => $user->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ]);

        $this->assertNotEmpty($credential->id);
        $this->assertSame(26, strlen($credential->id));
    }

    // No.2 GoogleCredentialからUserへのリレーション
    public function test_user_relation_returns_linked_user(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        $credential = GoogleCredential::create([
            'user_id' => $user->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'connected_at' => now(),
        ]);

        // Act
        $relatedUser = $credential->user;

        // Assert
        $this->assertTrue(
            $relatedUser->is($user),
            'googleCredential->userは連携元のUserを返すはず',
        );
    }

    // No.3 expires_atのCast
    public function test_expires_at_cast_returns_carbon_datetime(): void
    {
        // Arrange
        $credential = GoogleCredential::create([
            'user_id' => User::factory()->coach()->create()->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => '2026-12-31 12:00:00',
            'connected_at' => now(),
        ]);

        // Act
        $fresh = $credential->fresh();

        // Assert
        $this->assertInstanceOf(Carbon::class, $fresh->expires_at);
    }

    // No.4 connected_atのCast
    public function test_connected_at_cast_returns_carbon_datetime(): void
    {
        // Arrange
        $credential = GoogleCredential::create([
            'user_id' => User::factory()->coach()->create()->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'connected_at' => '2026-12-30 12:00:00',
        ]);

        // Act
        $fresh = $credential->fresh();

        // Assert
        $this->assertInstanceOf(Carbon::class, $fresh->connected_at);
    }
}
