<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Settings;

use App\Models\GoogleCredential;
use App\Models\User;
use App\UseCases\GoogleCalendar\CallbackAction;
use App\UseCases\GoogleCalendar\RedirectAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class GoogleCalendarControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 Google認証画面へ遷移
    public function test_redirects_to_google_authentication_page(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        // Act
        $response = $this->actingAs($coach)
            ->get(route('settings.google-calendar.redirect'));

        // Assert
        $response->assertRedirect();

        $this->assertStringContainsString(
            'accounts.google.com',
            $response->headers->get('Location')
        );

        $this->assertNotEmpty(
            session('google_calendar_oauth_state')
        );
    }

    // No.2 Google認証成功時の処理
    public function test_callback_handles_success(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        $callbackAction = Mockery::mock(CallbackAction::class);
        $callbackAction->shouldReceive('__invoke')
            ->once()
            ->andReturn('success');

        $this->app->instance(CallbackAction::class, $callbackAction);

        // Act
        $response = $this->actingAs($coach)
            ->get(route('settings.google-calendar.callback'));

        // Assert
        $response->assertRedirect(route('settings.availability.index'))
            ->assertSessionHas('success', 'Googleカレンダーを連携しました。');
    }

    // No.3 Google認証失敗時の処理
    public function test_callback_handles_authentication_error(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        // Act
        $response = $this->actingAs($coach)
            ->withSession([
                'google_calendar_oauth_state' => 'correct-state',
            ])
            ->get(route('settings.google-calendar.callback', [
                'state' => 'incorrect-state',
                'code' => 'test-code',
            ]));

        // Assert
        $response->assertRedirect(route('settings.availability.index'))
            ->assertSessionHas(
                'error',
                'Googleカレンダーの認証に失敗しました。もう一度お試しください。'
            );
    }

    // No.4 Google連携解除
    public function test_disconnects_google_calendar(): void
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
        $response = $this->actingAs($coach)
            ->delete(route('settings.google-calendar.destroy'));

        // Assert
        $response->assertRedirect(route('settings.availability.index'))
            ->assertSessionHas(
                'success',
                'Googleカレンダーの連携を解除しました。'
            );

        $this->assertDatabaseMissing('google_credentials', [
            'id' => $credential->id,
        ]);
    }

    // No.5 受講生によるアクセス拒否
    public function test_student_cannot_access_google_calendar_routes(): void
    {
        // Arrange
        $student = User::factory()->student()->create();

        // Act & Assert
        $this->actingAs($student)
            ->get(route('settings.google-calendar.redirect'))
            ->assertForbidden();

        $this->get(route('settings.google-calendar.callback'))
            ->assertForbidden();

        $this->delete(route('settings.google-calendar.destroy'))
            ->assertForbidden();
    }
}
