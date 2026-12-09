<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Settings;

use App\Models\User;
use App\UseCases\Settings\UpdatePasswordAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdatePasswordActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 パスワードの更新
    public function test_successfully_updates_password(): void
    {
        // Arrange
        $user = User::factory()->student()->create();

        // Act
        app(UpdatePasswordAction::class)($user, 'new-password');

        // Assert
        $updatedPassword = $user->fresh()->password;

        $this->assertTrue(Hash::check('new-password', $updatedPassword));
        $this->assertNotSame('new-password', $updatedPassword);
    }

    // No.2 既存パスワードからの変更
    public function test_authenticates_with_new_password_instead_of_old_password(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'old-password',
        ]);

        // Act
        app(UpdatePasswordAction::class)($user, 'new-password');

        // Assert
        $updatedPassword = $user->fresh()->password;

        $this->assertTrue(Hash::check('new-password', $updatedPassword));
        $this->assertFalse(Hash::check('old-password', $updatedPassword));
    }
}
