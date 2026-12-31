<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\GoogleCalendar;

use App\UseCases\GoogleCalendar\RedirectAction;
use Google\Service\Calendar;
use Illuminate\Http\Request;
use Tests\TestCase;

class RedirectActionTest extends TestCase
{
    // No.1 Google認証URLの生成
    public function test_redirects_to_google_authentication_url(): void
    {
        // Arrange
        $this->setGoogleConfig();

        // Act
        ['response' => $response] = $this->executeAction();

        // Assert
        $this->assertInstanceOf(
            \Illuminate\Http\RedirectResponse::class,
            $response
        );

        $this->assertStringContainsString(
            'accounts.google.com',
            $response->headers->get('Location')
        );
    }

    // No.2 OAuth設定の確認
    public function test_google_authentication_url_contains_required_settings(): void
    {
        // Arrange
        $this->setGoogleConfig();

        // Act
        ['response' => $response] = $this->executeAction();

        $query = [];
        parse_str(
            parse_url($response->headers->get('Location'), PHP_URL_QUERY),
            $query
        );

        // Assert
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame(
            'http://localhost:8000/settings/google-calendar/callback',
            $query['redirect_uri']
        );
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('consent', $query['prompt']);

        $scopes = explode(' ', $query['scope']);

        $this->assertContains(Calendar::CALENDAR, $scopes);
        $this->assertContains(
            'https://www.googleapis.com/auth/userinfo.email',
            $scopes
        );
    }

    // No.3 OAuth stateの生成・保存
    public function test_generates_and_saves_oauth_state(): void
    {
        // Arrange
        $this->setGoogleConfig();

        // Act
        [
            'response' => $response,
            'request' => $request,
        ] = $this->executeAction();

        $query = [];
        parse_str(
            parse_url($response->headers->get('Location'), PHP_URL_QUERY),
            $query
        );

        $sessionState = $request->session()->get(
            'google_calendar_oauth_state'
        );

        // Assert
        $this->assertIsString($sessionState);
        $this->assertSame(40, strlen($sessionState));
        $this->assertSame($sessionState, $query['state']);
    }

    /**
     * Google OAuth設定をテスト用に指定する。
     */
    private function setGoogleConfig(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost:8000/settings/google-calendar/callback',
        ]);
    }

    /**
     * RedirectActionを実行する。
     *
     * @return array{
     *     response: \Illuminate\Http\RedirectResponse,
     *     request: Request
     * }
     */
    private function executeAction(): array
    {
        // テスト用セッションをリクエストに設定
        $request = Request::create('/');
        $session = app('session')->driver();
        $session->start();

        $request->setLaravelSession($session);

        // Actionを実行
        $response = app(RedirectAction::class)($request);

        return [
            'response' => $response,
            'request' => $request,
        ];
    }
}
