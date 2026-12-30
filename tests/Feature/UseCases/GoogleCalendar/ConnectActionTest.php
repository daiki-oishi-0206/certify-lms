<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\GoogleCalendar;

use App\Models\GoogleCredential;
use App\Models\User;
use App\UseCases\GoogleCalendar\ConnectAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Google連携情報の新規保存
    public function test_creates_google_credential_successfully(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        $credentials = [
            'email' => 'coach@example.com',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'expires_at' => now()->addHour(),
        ];

        // Act
        app(ConnectAction::class)($user, $credentials);

        // Assert
        $this->assertDatabaseHas('google_credentials', [
            'user_id' => $user->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
        ]);

        $this->assertSame(
            1,
            GoogleCredential::where('user_id', $user->id)->count()
        );
    }

    // No.2 Google連携情報の更新
    public function test_updates_existing_google_credential(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        $credential = $user->googleCredential()->create([
            'google_account_email' => 'old@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'old-access-token',
            'refresh_token' => 'old-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now()->subDay(),
        ]);

        $credentials = [
            'email' => 'new@example.com',
            'access_token' => 'new-access-token',
            'refresh_token' => 'new-refresh-token',
            'expires_at' => now()->addHours(2),
        ];

        // Act
        app(ConnectAction::class)($user, $credentials);

        // Assert
        $this->assertDatabaseHas('google_credentials', [
            'id' => $credential->id,
            'user_id' => $user->id,
            'google_account_email' => 'new@example.com',
            'access_token' => 'new-access-token',
            'refresh_token' => 'new-refresh-token',
        ]);

        $this->assertSame(
            1,
            GoogleCredential::where('user_id', $user->id)->count()
        );
    }

    // No.3 リフレッシュトークンの維持
    public function test_preserves_existing_refresh_token_when_new_token_is_null(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        $credential = $user->googleCredential()->create([
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'old-access-token',
            'refresh_token' => 'existing-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_at' => now(),
        ]);

        $credentials = [
            'email' => 'coach@example.com',
            'access_token' => 'new-access-token',
            'refresh_token' => null,
            'expires_at' => now()->addHours(2),
        ];

        // Act
        app(ConnectAction::class)($user, $credentials);

        // Assert
        $this->assertSame(
            'existing-refresh-token',
            $credential->fresh()->refresh_token
        );
    }

    // No.4 有効期限の維持
    public function test_preserves_existing_expires_at_when_new_expiration_is_null(): void
    {
        // Arrange
        $user = User::factory()->coach()->create();

        $existingExpiresAt = now()->addDay();

        $credential = $user->googleCredential()->create([
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'old-access-token',
            'refresh_token' => 'existing-refresh-token',
            'expires_at' => $existingExpiresAt,
            'connected_at' => now(),
        ]);

        $credentials = [
            'email' => 'coach@example.com',
            'access_token' => 'new-access-token',
            'refresh_token' => 'new-refresh-token',
            'expires_at' => null,
        ];

        // Act
        app(ConnectAction::class)($user, $credentials);

        // Assert
        $this->assertSame(
            $existingExpiresAt->toDateTimeString(),
            $credential->fresh()->expires_at->toDateTimeString()
        );
    }
}
