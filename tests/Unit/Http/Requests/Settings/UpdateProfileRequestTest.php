<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests\Settings;

use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateProfileRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'name' => 'テストユーザー',
            'bio' => '自己紹介文',
        ];
    }

    /**
     * バリデーションを実行する。
     */
    private function makeValidator(User $user, array $payload): \Illuminate\Validation\Validator
    {
        $request = new UpdateProfileRequest;
        $request->setUserResolver(fn() => $user);

        return Validator::make(
            $payload,
            $request->rules(),
            $request->messages(),
            $request->attributes(),
        );
    }

    // No.1 正常な入力
    public function test_validation_passes_with_valid_input(): void
    {
        // Arrange
        $student = User::factory()->student()->create();

        // Act
        $validator = $this->makeValidator($student, $this->validPayload());

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.2 自己紹介が未入力
    public function test_validation_passes_when_bio_is_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $payload = [
            'name' => 'テストユーザー',
        ];

        // Act
        $validator = $this->makeValidator($student, $payload);

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.3 名前が未入力
    public function test_validation_fails_when_name_is_missing(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $payload = [
            'bio' => '自己紹介文',
        ];

        // Act
        $validator = $this->makeValidator($student, $payload);

        // Assert
        $this->assertTrue($validator->errors()->has('name'));
    }

    // No.4 文字数上限超過
    public function test_validation_fails_when_fields_exceed_max_length(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $payload = [
            'name' => str_repeat('a', 51),
            'bio' => str_repeat('a', 1001),
        ];

        // Act
        $validator = $this->makeValidator($student, $payload);

        // Assert
        $this->assertTrue($validator->errors()->has('name'));
        $this->assertTrue($validator->errors()->has('bio'));
    }

    // No.5 文字列以外の入力
    public function test_validation_fails_when_fields_are_not_strings(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $payload = [
            'name' => ['invalid'],
            'bio' => ['invalid'],
        ];

        // Act
        $validator = $this->makeValidator($student, $payload);

        // Assert
        $this->assertTrue($validator->errors()->has('name'));
        $this->assertTrue($validator->errors()->has('bio'));
    }

    // No.6 コーチの面談URLが正常
    public function test_coach_validation_passes_with_valid_meeting_url(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();
        $payload = $this->validPayload();
        $payload['meeting_url'] = 'https://meet.google.com/test-room';

        // Act
        $validator = $this->makeValidator($coach, $payload);

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.7 コーチの面談URLが不正
    public function test_coach_validation_fails_with_invalid_meeting_url(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();
        $payload = $this->validPayload();
        $payload['meeting_url'] = 'invalid-url';

        // Act
        $validator = $this->makeValidator($coach, $payload);

        // Assert
        $this->assertTrue($validator->errors()->has('meeting_url'));
        $this->assertSame(
            'ミーティング URL を正しい形式で入力してください。',
            $validator->errors()->first('meeting_url'),
        );
    }

    // No.8 コーチの面談URLが文字数上限超過
    public function test_coach_validation_fails_when_meeting_url_exceeds_max_length(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();
        $payload = $this->validPayload();
        $payload['meeting_url'] = 'https://' . str_repeat('a', 493);

        // Act
        $validator = $this->makeValidator($coach, $payload);

        // Assert
        $this->assertTrue($validator->errors()->has('meeting_url'));
    }

    // No.9 コーチの面談URLが未入力
    public function test_coach_validation_passes_when_meeting_url_is_missing(): void
    {
        // Arrange
        $coach = User::factory()->coach()->create();

        // Act
        $validator = $this->makeValidator($coach, $this->validPayload());

        // Assert
        $this->assertFalse($validator->fails());
    }

    // No.10 受講生が面談URLを送信
    public function test_student_meeting_url_is_excluded_from_validated_data(): void
    {
        // Arrange
        $student = User::factory()->student()->create();
        $payload = $this->validPayload();
        $payload['meeting_url'] = 'invalid-url';

        // Act
        $validator = $this->makeValidator($student, $payload);

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertArrayNotHasKey('meeting_url', $validator->validated());
    }

    // No.11 管理者が面談URLを送信
    public function test_admin_meeting_url_is_excluded_from_validated_data(): void
    {
        // Arrange
        $admin = User::factory()->admin()->create();
        $payload = $this->validPayload();
        $payload['meeting_url'] = 'invalid-url';

        // Act
        $validator = $this->makeValidator($admin, $payload);

        // Assert
        $this->assertFalse($validator->fails());
        $this->assertArrayNotHasKey('meeting_url', $validator->validated());
    }

}
