<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Settings;

use App\Models\User;
use App\UseCases\Settings\DestroyAvatarAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestroyAvatarActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 アバター画像の削除
    public function test_successfully_deletes_avatar(): void
    {
        // Arrange
        Storage::fake('public');

        $path = 'avatars/avatar.png';
        Storage::disk('public')->put($path, 'avatar image');

        $user = User::factory()->student()->create([
            'avatar_url' => '/storage/' . $path,
        ]);

        // Act
        app(DestroyAvatarAction::class)($user);

        // Assert
        $this->assertNull($user->fresh()->avatar_url);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    // No.2 アバター画像未登録時の削除
    public function test_does_not_fail_when_avatar_is_not_registered(): void
    {
        // Arrange
        Storage::fake('public');

        $user = User::factory()->student()->create([
            'avatar_url' => null,
        ]);

        // Act
        app(DestroyAvatarAction::class)($user);

        // Assert
        $this->assertNull($user->fresh()->avatar_url);
        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
    }

    // No.3 アバター以外のURLを登録している場合
    public function test_does_not_delete_file_outside_avatars_directory(): void
    {
        // Arrange
        Storage::fake('public');

        $path = 'other/image.png';
        Storage::disk('public')->put($path, 'other image');

        $user = User::factory()->student()->create([
            'avatar_url' => '/storage/' . $path,
        ]);

        // Act
        app(DestroyAvatarAction::class)($user);

        // Assert
        $this->assertNull($user->fresh()->avatar_url);
        $this->assertTrue(Storage::disk('public')->exists($path));
    }
}
