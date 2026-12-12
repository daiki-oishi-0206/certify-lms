<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Settings;

use App\Http\Requests\Settings\StoreAvatarRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as LaravelValidator;
use Tests\TestCase;

class StoreAvatarRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * バリデーションを実行する。
     */
    private function makeValidator(User $user, array $payload): LaravelValidator
    {
        $request = new StoreAvatarRequest;
        $request->setUserResolver(fn() => $user);

        return Validator::make(
            $payload,
            $request->rules(),
            $request->messages(),
            $request->attributes(),
        );
    }

    // No.1 正常な画像ファイル（JPG）
    public function test_validation_passes_with_jpg_image(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.2 PNG画像ファイル
    public function test_validation_passes_with_png_image(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->image('avatar.png');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.3 WebP画像ファイル
    public function test_validation_passes_with_webp_image(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->create('avatar.webp', 100, 'image/webp');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.4 画像ファイル未選択
    public function test_validation_fails_when_avatar_is_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->create();

        // Act
        $validator = $this->makeValidator($student, []);

        // Assert
        $this->assertTrue($validator->errors()->has('avatar'));
    }

    // No.5 画像以外のファイル
    public function test_validation_fails_with_non_image_file(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertTrue($validator->errors()->has('avatar'));
    }

    // No.6 許可されていない画像形式
    public function test_validation_fails_with_gif_image(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->create('avatar.gif', 100, 'image/gif');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertTrue($validator->errors()->has('avatar'));
    }

    // No.7 ファイルサイズ上限超過
    public function test_validation_fails_when_file_exceeds_max_size(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $file = UploadedFile::fake()->create('avatar.png', 2049, 'image/png');

        // Act
        $validator = $this->makeValidator($student, ['avatar' => $file]);

        // Assert
        $this->assertTrue($validator->errors()->has('avatar'));
    }
}
