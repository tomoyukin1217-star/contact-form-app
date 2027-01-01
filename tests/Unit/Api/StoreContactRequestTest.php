<?php

namespace Tests\Unit\Api;

use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

    // 正常なテストデータを作成する共通処理
    private function validData(): array
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $tag1 = Tag::create([
            'name' => '質問',
        ]);

        $tag2 = Tag::create([
            'name' => '要望',
        ]);

        return [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $category->id,
            'detail' => '商品の配送について教えてください。',
            'tag_ids' => [
                $tag1->id,
                $tag2->id,
            ],
        ];
    }

    // バリデーションの共通処理
    private function validateData(array $data)
    {
        $request = new StoreContactRequest();

        return Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );
    }

    public function test_valid_contact_data_is_accepted(): void
    {
        $validator = $this->validateData(
            $this->validData()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_required_fields_are_validated(): void
    {
        $validator = $this->validateData([]);

        $this->assertTrue($validator->fails());

        $requiredFields = [
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ];

        foreach ($requiredFields as $field) {
            $this->assertTrue(
                $validator->errors()->has($field)
            );
        }
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        $validator = $this->validateData($data);

        $this->assertTrue($validator->passes());
    }

    public function test_invalid_gender_is_rejected(): void
    {
        $data = $this->validData();

        foreach ([0, 9, -1, 'invalid'] as $gender) {
            $data['gender'] = $gender;

            $validator = $this->validateData($data);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('gender')
            );
        }
    }

    public function test_invalid_email_is_rejected(): void
    {
        $data = $this->validData();

        $data['email'] = 'invalid-email';

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('email')
        );
    }

    public function test_valid_phone_numbers_are_accepted(): void
    {
        $data = $this->validData();

        foreach (['0312345678', '09012345678'] as $tel) {
            $data['tel'] = $tel;

            $validator = $this->validateData($data);

            $this->assertTrue($validator->passes());
        }
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $data = $this->validData();

        $invalidNumbers = [
            '090123456',
            '090123456789',
            '090-1234-5678',
            'abcdefghijk',
            9012345678,
        ];

        foreach ($invalidNumbers as $tel) {
            $data['tel'] = $tel;

            $validator = $this->validateData($data);

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('tel')
            );
        }
    }

    public function test_nonexistent_category_is_rejected(): void
    {
        $data = $this->validData();

        $data['category_id'] = 99999;

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '選択されたカテゴリーが存在しません',
            $validator->errors()->first('category_id')
        );
    }

    public function test_nonexistent_tag_is_rejected(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = [99999];

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertSame(
            '選択されたタグが存在しません',
            $validator->errors()->first('tag_ids.0')
        );
    }

    public function test_duplicate_tags_are_rejected(): void
    {
        $data = $this->validData();

        $tagId = $data['tag_ids'][0];

        $data['tag_ids'] = [$tagId, $tagId];

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }

    public function test_invalid_tag_format_is_rejected(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = 'invalid';

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('tag_ids')
        );
    }

    public function test_detail_with_120_characters_is_accepted(): void
    {
        $data = $this->validData();

        $data['detail'] = str_repeat('あ', 120);

        $validator = $this->validateData($data);

        $this->assertTrue($validator->passes());
    }

    public function test_detail_over_120_characters_is_rejected(): void
    {
        $data = $this->validData();

        $data['detail'] = str_repeat('あ', 121);

        $validator = $this->validateData($data);

        $this->assertTrue($validator->fails());

        $this->assertSame(
            'お問い合わせ内容は120文字以内で入力してください',
            $validator->errors()->first('detail')
        );
    }
}
