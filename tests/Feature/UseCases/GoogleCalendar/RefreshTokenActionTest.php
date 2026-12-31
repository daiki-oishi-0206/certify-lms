<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\GoogleCalendar;

use App\Models\GoogleCredential;
use App\Models\User;
use App\Services\GoogleCalendar\GoogleCalendarService;
use App\UseCases\GoogleCalendar\RefreshTokenAction;
use Google\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RefreshTokenActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 有効期限内のトークン
    public function test_returns_true_without_refreshing_when_token_is_valid(): void
    {
        // Arrange
        $credential = $this->createCredential(
            expiresAt: now()->addHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldNotReceive('fetchAccessTokenWithRefreshToken');

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertTrue($result);
    }

    // No.2 トークン更新成功
    public function test_refreshes_access_token_successfully(): void
    {
        // Arrange
        $credential = $this->createCredential(
            expiresAt: now()->subHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->with('existing-refresh-token')
            ->andReturn([
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'expires_in' => 3600,
            ]);

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertTrue($result);

        $freshCredential = $credential->fresh();

        $this->assertSame(
            'new-access-token',
            $freshCredential->access_token
        );

        $this->assertSame(
            'new-refresh-token',
            $freshCredential->refresh_token
        );

        $this->assertTrue($freshCredential->expires_at->isFuture());
    }

    // No.3 refresh_token未設定
    public function test_returns_false_when_refresh_token_is_missing(): void
    {
        // Arrange
        $credential = $this->createCredential(
            refreshToken: null,
            expiresAt: now()->subHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldNotReceive('fetchAccessTokenWithRefreshToken');

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertFalse($result);
    }

    // No.4 Google APIの更新失敗
    public function test_returns_false_when_google_api_returns_error(): void
    {
        // Arrange
        $credential = $this->createCredential(
            expiresAt: now()->subHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andReturn([
                'error' => 'invalid_grant',
            ]);

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertFalse($result);
        $this->assertSame(
            'existing-access-token',
            $credential->fresh()->access_token
        );
    }

    // No.5 access_token未取得
    public function test_returns_false_when_access_token_is_missing(): void
    {
        // Arrange
        $credential = $this->createCredential(
            expiresAt: now()->subHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andReturn([]);

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertFalse($result);
        $this->assertSame(
            'existing-access-token',
            $credential->fresh()->access_token
        );
    }

    // No.6 Google API例外
    public function test_returns_false_when_google_api_throws_exception(): void
    {
        // Arrange
        $credential = $this->createCredential(
            expiresAt: now()->subHour(),
        );

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andThrow(new \RuntimeException('Google API error'));

        $service = $this->createService($client);

        // Act
        $result = app(RefreshTokenAction::class)(
            $credential,
            $service,
        );

        // Assert
        $this->assertFalse($result);
        $this->assertSame(
            'existing-access-token',
            $credential->fresh()->access_token
        );
    }

    /**
     * テスト用Google連携情報を作成する。
     */
    private function createCredential(
        ?string $refreshToken = 'existing-refresh-token',
        mixed $expiresAt = null,
    ): GoogleCredential {
        $coach = User::factory()->coach()->create();

        return $coach->googleCredential()->create([
            'google_account_email' => 'coach@example.com',
            'calendar_id' => 'primary',
            'access_token' => 'existing-access-token',
            'refresh_token' => $refreshToken,
            'expires_at' => $expiresAt ?? now()->subHour(),
            'connected_at' => now(),
        ]);
    }

    /**
     * テスト用GoogleCalendarServiceを生成する。
     */
    private function createService(Client $client): GoogleCalendarService
    {
        return new class($client) extends GoogleCalendarService {
            public function __construct(
                private Client $client,
            ) {}

            public function createClient(
                GoogleCredential $credential,
            ): Client {
                return $this->client;
            }
        };
    }
}
