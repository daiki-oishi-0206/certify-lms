<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\AnnouncementTargetType;
use Tests\TestCase;

class AnnouncementTargetTypeTest extends TestCase
{
    // No.1 Enumの値一覧
    public function test_enum_lists_three_target_types(): void
    {
        $values = array_map(
            fn(AnnouncementTargetType $type) => $type->value,
            AnnouncementTargetType::cases(),
        );

        $this->assertEqualsCanonicalizing(
            ['all_students', 'certification', 'user'],
            $values,
        );
    }

    // No.2 日本語ラベル
    public function test_japanese_labels(): void
    {
        $this->assertSame('全受講生', AnnouncementTargetType::AllStudents->label());
        $this->assertSame('資格指定', AnnouncementTargetType::Certification->label());
        $this->assertSame('ユーザー指定', AnnouncementTargetType::User->label());
    }
}
