<?php

declare(strict_types=1);

namespace Tests\Feature\UseCases\Settings;

use App\Models\User;
use App\UseCases\Settings\StoreAvatarAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class StoreAvatarActionTest extends TestCase
{
    use RefreshDatabase;

    // No.1 アバター画像の新規登録
    public function test_successfully_stores_avatar(): void
    {
        // Arrange
        Storage::fake('public');

        $user = User::factory()->student()->create();
        $avatar = UploadedFile::fake()->image('avatar.png');

        // Act
        app(StoreAvatarAction::class)($user, $avatar);

        // Assert
        $user->refresh();

        $this->assertNotNull($user->avatar_url);

        $path = ltrim(
            str_replace('/storage/', '', parse_url($user->avatar_url, PHP_URL_PATH)),
            '/',
        );

        $this->assertTrue(Storage::disk('public')->exists($path));
    }

    // No.2 既存画像の差し替え
    public function test_successfully_replaces_existing_avatar(): void
    {
        // Arrange
        Storage::fake('public');

        $oldPath = 'avatars/old-avatar.png';
        Storage::disk('public')->put($oldPath, 'old image');

        $user = User::factory()->student()->create([
            'avatar_url' => '/storage/' . $oldPath,
        ]);

        $avatar = UploadedFile::fake()->image('new-avatar.png');

        // Act
        app(StoreAvatarAction::class)($user, $avatar);

        // Assert
        $user->refresh();

        $newPath = ltrim(
            str_replace('/storage/', '', parse_url($user->avatar_url, PHP_URL_PATH)),
            '/',
        );

        $this->assertNotSame($oldPath, $newPath);
        $this->assertTrue(Storage::disk('public')->exists($newPath));
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
    }

    // No.3 DB更新失敗時の新規画像削除
    public function test_deletes_new_avatar_when_database_update_fails(): void
    {
        // Arrange
        Storage::fake('public');

        $user = User::factory()->student()->create();

        User::saving(function (): void {
            throw new RuntimeException('DB update failed');
        });

        $avatar = UploadedFile::fake()->image('avatar.png');

        // Act / Assert
        try {
            app(StoreAvatarAction::class)($user, $avatar);
            $this->fail('例外が発生する想定');
        } catch (RuntimeException $e) {
            $this->assertSame('DB update failed', $e->getMessage());
        }

        // Assert
        $this->assertNull($user->fresh()->avatar_url);
        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
    }
}
