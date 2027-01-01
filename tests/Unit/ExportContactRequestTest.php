<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ExportContactRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_export_filters_are_accepted(): void
    {
        // テスト用カテゴリを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // 正常な検索条件
        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-30',
        ];

        $request = new ExportContactRequest();

        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_empty_export_filters_are_accepted(): void
    {
        $request = new ExportContactRequest();

        $validator = Validator::make(
            [],
            $request->rules(),
            $request->messages()
        );

        // 検索条件なしでも出力できること
        $this->assertTrue($validator->passes());
    }

    public function test_invalid_gender_is_rejected(): void
    {
        $request = new ExportContactRequest();

        $validator = Validator::make(
            ['gender' => 9],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '性別の値が不正です',
            $validator->errors()->first('gender')
        );
    }

    public function test_nonexistent_category_is_rejected(): void
    {
        $request = new ExportContactRequest();

        $validator = Validator::make(
            ['category_id' => 99999],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '選択されたカテゴリーが存在しません',
            $validator->errors()->first('category_id')
        );
    }

    public function test_invalid_date_is_rejected(): void
    {
        $request = new ExportContactRequest();

        $validator = Validator::make(
            ['date' => '2026-02-30'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '日付の形式が不正です',
            $validator->errors()->first('date')
        );
    }
}
