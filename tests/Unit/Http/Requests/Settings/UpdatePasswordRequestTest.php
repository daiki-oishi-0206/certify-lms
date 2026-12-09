<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdatePasswordRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'current_password' => 'current-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
    }

    // No.1 正常な入力
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $this->validPayload());

        // Assert
        $response->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            password_verify('new-password', $user->fresh()->password)
        );
    }

    // No.2 現在のパスワード未入力
    public function test_validation_fails_when_current_password_is_missing(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);
        $payload = $this->validPayload();
        unset($payload['current_password']);

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    // No.3 現在のパスワードが不正
    public function test_validation_fails_with_incorrect_current_password(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);
        $payload = $this->validPayload();
        $payload['current_password'] = 'wrong-password';

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    // No.4 新しいパスワード未入力
    public function test_validation_fails_when_new_password_is_missing(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);
        $payload = $this->validPayload();
        unset($payload['password']);

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    // No.5 新しいパスワードが8文字未満
    public function test_validation_fails_when_new_password_is_too_short(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);
        $payload = $this->validPayload();
        $payload['password'] = '1234567';
        $payload['password_confirmation'] = '1234567';

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    // No.6 新しいパスワードの確認不一致
    public function test_validation_fails_when_password_confirmation_does_not_match(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);
        $payload = $this->validPayload();
        $payload['password_confirmation'] = 'different-password';

        // Act
        $response = $this->actingAs($user)
            ->putJson(route('settings.password.update'), $payload);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
