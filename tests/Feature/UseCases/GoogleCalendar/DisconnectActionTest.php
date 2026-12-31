<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\GoogleCalendar;

use App\Models\GoogleCredential;
use App\Models\User;
use App\UseCases\GoogleCalendar\DisconnectAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisconnectActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Google連携情報の解除
    public function test_deletes_google_credential_successfully(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        $credential = GoogleCredential::create([
            'user_id' => $coach->id,
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'connected_at' => now(),
        ]);

        // Act
        app(DisconnectAction::class)($coach);

        // Assert
        $this->assertDatabaseMissing('google_credentials', [
            'id' => $credential->id,
        ]);
    }

    // No.2 未連携ユーザーの解除
    public function test_does_not_throw_error_when_credential_does_not_exist(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        // Act
        $result = app(DisconnectAction::class)($coach);

        // Assert
        $this->assertNull($result);
        $this->assertDatabaseCount('google_credentials', 0);
    }
}
