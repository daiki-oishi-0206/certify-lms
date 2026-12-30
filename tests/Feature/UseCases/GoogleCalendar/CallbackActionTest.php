<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\GoogleCalendar;

use App\Models\GoogleCredential;
use App\Models\User;
use App\UseCases\GoogleCalendar\CallbackAction;
use App\UseCases\GoogleCalendar\ConnectAction;
use Google\Client;
use Google\Service\Oauth2;
use Google\Service\Oauth2\Userinfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CallbackActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Google連携成功
    public function test_connects_google_account_successfully(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('setClientId')->once();
        $client->shouldReceive('setClientSecret')->once();
        $client->shouldReceive('setRedirectUri')->once();
        $client->shouldReceive('fetchAccessTokenWithAuthCode')
            ->once()
            ->with('test-code')
            ->andReturn([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_in' => 3600,
            ]);
        $client->shouldReceive('setAccessToken')->once();

        $userInfo = Mockery::mock(Userinfo::class);
        $userInfo->shouldReceive('getVerifiedEmail')->once()->andReturn(true);
        $userInfo->shouldReceive('getEmail')->twice()->andReturn('coach@example.com');

        $oauth2 = Mockery::mock(Oauth2::class);
        $oauth2->userinfo = Mockery::mock();
        $oauth2->userinfo->shouldReceive('get')
            ->once()
            ->andReturn($userInfo);

        $action = $this->createAction($client, $oauth2);

        $request = $this->createRequest([
            'state' => 'test-state',
            'code' => 'test-code',
        ], $coach);

        // Act
        $result = $action($request, app(ConnectAction::class));

        // Assert
        $this->assertSame('success', $result);

        $credential = GoogleCredential::where('user_id', $coach->id)->first();

        $this->assertNotNull($credential);
        $this->assertSame('coach@example.com', $credential->google_account_email);
        $this->assertSame('test-access-token', $credential->access_token);
        $this->assertSame('test-refresh-token', $credential->refresh_token);
        $this->assertSame('primary', $credential->calendar_id);
    }

    // No.2 state不一致
    public function test_returns_state_error_when_state_does_not_match(): void
    {
        // Arrange
        $request = $this->createRequest([
            'state' => 'different-state',
        ]);

        // Act
        $result = app(CallbackAction::class)(
            $request,
            app(ConnectAction::class)
        );

        // Assert
        $this->assertSame('state_error', $result);
    }

    // No.3 state未設定
    public function test_returns_state_error_when_state_is_missing(): void
    {
        // Arrange
        $request = $this->createRequest([]);

        // Act
        $result = app(CallbackAction::class)(
            $request,
            app(ConnectAction::class)
        );

        // Assert
        $this->assertSame('state_error', $result);
    }

    // No.4 Google認証キャンセル
    public function test_returns_canceled_when_google_authentication_is_canceled(): void
    {
        // Arrange
        $request = $this->createRequest([
            'state' => 'test-state',
            'error' => 'access_denied',
        ]);

        // Act
        $result = app(CallbackAction::class)(
            $request,
            app(ConnectAction::class)
        );

        // Assert
        $this->assertSame('canceled', $result);
    }

    // No.5 認証コード未取得
    public function test_returns_code_error_when_code_is_missing(): void
    {
        // Arrange
        $request = $this->createRequest([
            'state' => 'test-state',
        ]);

        // Act
        $result = app(CallbackAction::class)(
            $request,
            app(ConnectAction::class)
        );

        // Assert
        $this->assertSame('code_error', $result);
    }

    // No.6 トークン取得失敗
    public function test_returns_auth_error_when_token_exchange_fails(): void
    {
        // Arrange
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('setClientId')->once();
        $client->shouldReceive('setClientSecret')->once();
        $client->shouldReceive('setRedirectUri')->once();
        $client->shouldReceive('fetchAccessTokenWithAuthCode')
            ->once()
            ->andReturn(['error' => 'invalid_grant']);

        $action = $this->createAction($client);

        $request = $this->createRequest([
            'state' => 'test-state',
            'code' => 'test-code',
        ]);

        // Act
        $result = $action($request, app(ConnectAction::class));

        // Assert
        $this->assertSame('auth_error', $result);
    }

    // No.7 アクセストークン未取得
    public function test_returns_token_error_when_access_token_is_missing(): void
    {
        // Arrange
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('setClientId')->once();
        $client->shouldReceive('setClientSecret')->once();
        $client->shouldReceive('setRedirectUri')->once();
        $client->shouldReceive('fetchAccessTokenWithAuthCode')
            ->once()
            ->andReturn([]);

        $action = $this->createAction($client);

        $request = $this->createRequest([
            'state' => 'test-state',
            'code' => 'test-code',
        ]);

        // Act
        $result = $action($request, app(ConnectAction::class));

        // Assert
        $this->assertSame('token_error', $result);
    }

    // No.8 メールアドレス検証失敗
    public function test_returns_email_error_when_email_is_not_verified(): void
    {
        // Arrange
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('setClientId')->once();
        $client->shouldReceive('setClientSecret')->once();
        $client->shouldReceive('setRedirectUri')->once();
        $client->shouldReceive('fetchAccessTokenWithAuthCode')
            ->once()
            ->andReturn(['access_token' => 'test-access-token']);
        $client->shouldReceive('setAccessToken')->once();

        $userInfo = Mockery::mock(Userinfo::class);
        $userInfo->shouldReceive('getVerifiedEmail')->once()->andReturn(false);

        $oauth2 = Mockery::mock(Oauth2::class);
        $oauth2->userinfo = Mockery::mock();
        $oauth2->userinfo->shouldReceive('get')
            ->once()
            ->andReturn($userInfo);

        $action = $this->createAction($client, $oauth2);

        $request = $this->createRequest([
            'state' => 'test-state',
            'code' => 'test-code',
        ]);

        // Act
        $result = $action($request, app(ConnectAction::class));

        // Assert
        $this->assertSame('email_error', $result);
    }

    /**
     * テスト用CallbackActionを生成する。
     */
    private function createAction(
        Client $client,
        ?Oauth2 $oauth2 = null,
    ): CallbackAction {
        return new class($client, $oauth2) extends CallbackAction {
            public function __construct(
                private Client $client,
                private ?Oauth2 $oauth2,
            ) {}

            protected function createClient(): Client
            {
                return $this->client;
            }

            protected function createOauth2(Client $client): Oauth2
            {
                return $this->oauth2;
            }
        };
    }

    /**
     * テスト用RequestとSessionを生成する。
     */
    private function createRequest(
        array $input,
        ?User $user = null,
    ): Request {
        $request = Request::create('/', 'GET', $input);

        $session = app('session')->driver();
        $session->start();
        $session->put('google_calendar_oauth_state', 'test-state');

        $request->setLaravelSession($session);

        if ($user !== null) {
            $request->setUserResolver(fn() => $user);
        }

        return $request;
    }
}
