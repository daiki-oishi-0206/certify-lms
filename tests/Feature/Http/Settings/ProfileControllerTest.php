<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    // No.1 プロフィール画面の表示
    public function test_displays_profile_page(): void
    {
        // Arrange
        $user = User::factory()->student()->create();

        // Act
        $response = $this->actingAs($user)
            ->get(route('settings.profile.edit'));

        // Assert
        $response->assertOk()
            ->assertViewIs('settings.profile')
            ->assertViewHas('user', $user);
    }

    // No.2 プロフィールの更新
    public function test_updates_own_profile(): void
    {
        // Arrange
        $user = User::factory()->student()->create();

        // Act
        $response = $this->actingAs($user)
            ->patch(route('settings.profile.update'), [
                'name' => '更新後の名前',
                'bio' => '更新後の自己紹介',
            ]);

        // Assert
        $response->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('success', 'プロフィールを更新しました。');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => '更新後の名前',
            'bio' => '更新後の自己紹介',
        ]);
    }

    // No.3 アバター画像の登録
    public function test_stores_avatar(): void
    {
        // Arrange
        Storage::fake('public');

        $user = User::factory()->student()->create();
        $avatar = UploadedFile::fake()->image('avatar.png');

        // Act
        $response = $this->actingAs($user)
            ->post(route('settings.avatar.store'), [
                'avatar' => $avatar,
            ]);

        // Assert
        $response->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('success', 'アイコン画像を更新しました。');

        $user->refresh();

        $this->assertNotNull($user->avatar_url);

        $path = ltrim(
            str_replace('/storage/', '', parse_url($user->avatar_url, PHP_URL_PATH)),
            '/',
        );

        $this->assertTrue(Storage::disk('public')->exists($path));
    }

    // No.4 アバター画像の削除
    public function test_deletes_avatar(): void
    {
        // Arrange
        Storage::fake('public');

        $path = 'avatars/avatar.png';
        Storage::disk('public')->put($path, 'avatar image');

        $user = User::factory()->student()->create([
            'avatar_url' => '/storage/' . $path,
        ]);

        // Act
        $response = $this->actingAs($user)
            ->delete(route('settings.avatar.destroy'));

        // Assert
        $response->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('success', 'アイコン画像を削除しました。');

        $this->assertNull($user->fresh()->avatar_url);
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    // No.5 パスワードの更新
    public function test_updates_password(): void
    {
        // Arrange
        $user = User::factory()->student()->create([
            'password' => 'current-password',
        ]);

        // Act
        $response = $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        // Assert
        $response->assertRedirect(route('settings.profile.edit'))
            ->assertSessionHas('success', 'パスワードを変更しました。');

        $this->assertTrue(
            Hash::check('new-password', $user->fresh()->password)
        );
    }
}
