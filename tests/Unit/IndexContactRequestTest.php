<?php

namespace Tests\Unit;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_search_filters_are_accepted(): void
    {
        // カテゴリを作成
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

        $request = new IndexContactRequest();

        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        // バリデーションが成功することを確認
        $this->assertTrue($validator->passes());
    }

    public function test_empty_search_filters_are_accepted(): void
    {
        $request = new IndexContactRequest();

        $validator = Validator::make(
            [],
            $request->rules(),
            $request->messages()
        );

        // 検索条件が未入力でも成功することを確認
        $this->assertTrue($validator->passes());
    }

    public function test_invalid_gender_is_rejected(): void
    {
        $request = new IndexContactRequest();

        $validator = Validator::make(
            ['gender' => 9],
            $request->rules(),
            $request->messages()
        );

        // バリデーションが失敗することを確認
        $this->assertTrue($validator->fails());

        // 性別のエラーが存在することを確認
        $this->assertTrue(
            $validator->errors()->has('gender')
        );

        // 日本語のエラーメッセージを確認
        $this->assertSame(
            '性別の値が不正です',
            $validator->errors()->first('gender')
        );
    }
}
