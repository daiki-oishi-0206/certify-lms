<?php

declare(strict_types=1);

namespace Tests\Unit\Requests\Notification;

use App\Http\Requests\Notification\IndexRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexRequestTest extends TestCase
{
    use RefreshDatabase;

    // No.1 検索条件なしで一覧表示
    public function test_passes_when_no_search_conditions_are_given(): void
    {
        $validator = Validator::make(
            [],
            (new IndexRequest)->rules(),
        );

        $this->assertTrue($validator->passes());
    }

    // No.2 全検索条件を指定して一覧表示
    public function test_passes_with_all_search_conditions(): void
    {
        $validator = Validator::make([
            'tab' => 'unread',
            'page' => 2,
        ], (new IndexRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    // No.3 全件表示を指定
    public function test_passes_with_all_tab(): void
    {
        $validator = Validator::make([
            'tab' => 'all',
        ], (new IndexRequest)->rules());

        $this->assertTrue($validator->passes());
    }

    // No.4 不正なタブを指定
    public function test_fails_with_invalid_tab(): void
    {
        $validator = Validator::make([
            'tab' => 'unknown',
        ], (new IndexRequest)->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('tab'));
    }

    // No.5 ページ番号が下限未満
    public function test_fails_when_page_is_less_than_minimum(): void
    {
        $validator = Validator::make([
            'page' => 0,
        ], (new IndexRequest)->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('page'));
    }

    // No.6 ページ番号が整数以外
    public function test_fails_when_page_is_not_integer(): void
    {
        $validator = Validator::make([
            'page' => 'abc',
        ], (new IndexRequest)->rules());

        $this->assertFalse($validator->passes());
        $this->assertTrue($validator->errors()->has('page'));
    }
}
