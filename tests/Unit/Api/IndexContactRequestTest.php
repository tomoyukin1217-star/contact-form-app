<?php

namespace Tests\Unit\Api;

use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    // バリデーションの共通処理
    private function validateData(array $data)
    {
        $request = new IndexContactRequest();

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    public function test_valid_search_filters_are_accepted(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $data = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-30',
            'page' => 1,
            'per_page' => 20,
        ];

        $validator = $this->validateData($data);

        $this->assertTrue($validator->passes());
    }

    public function test_empty_search_filters_are_accepted(): void
    {
        $validator = $this->validateData([]);

        $this->assertTrue($validator->passes());
    }

    public function test_valid_gender_values_are_accepted(): void
    {
        foreach ([1, 2, 3] as $gender) {
            $validator = $this->validateData([
                'gender' => $gender,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_gender_values_are_rejected(): void
    {
        foreach ([0, 9, -1, 'invalid'] as $gender) {
            $validator = $this->validateData([
                'gender' => $gender,
            ]);

            $this->assertTrue($validator->fails());

            $this->assertSame(
                '性別の値が不正です',
                $validator->errors()->first('gender')
            );
        }
    }

    public function test_nonexistent_category_is_rejected(): void
    {
        $validator = $this->validateData([
            'category_id' => 99999,
        ]);

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '選択されたカテゴリーが存在しません',
            $validator->errors()->first('category_id')
        );
    }

    public function test_invalid_date_is_rejected(): void
    {
        $validator = $this->validateData([
            'date' => '2026-02-30',
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('date')
        );
    }

    public function test_valid_page_numbers_are_accepted(): void
    {
        foreach ([1, 2, 10] as $page) {
            $validator = $this->validateData([
                'page' => $page,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_page_numbers_are_rejected(): void
    {
        foreach ([0, -1, 1.5, 'invalid'] as $page) {
            $validator = $this->validateData([
                'page' => $page,
            ]);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('page')
            );
        }
    }

    public function test_valid_per_page_values_are_accepted(): void
    {
        foreach ([1, 20, 100] as $perPage) {
            $validator = $this->validateData([
                'per_page' => $perPage,
            ]);

            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_per_page_values_are_rejected(): void
    {
        foreach ([0, -1, 101, 1.5, 'invalid'] as $perPage) {
            $validator = $this->validateData([
                'per_page' => $perPage,
            ]);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('per_page')
            );
        }
    }

    public function test_keyword_with_255_characters_is_accepted(): void
    {
        $validator = $this->validateData([
            'keyword' => str_repeat('あ', 255),
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_keyword_over_255_characters_is_rejected(): void
    {
        $validator = $this->validateData([
            'keyword' => str_repeat('あ', 256),
        ]);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('keyword')
        );
    }
}
