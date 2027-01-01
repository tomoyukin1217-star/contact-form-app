<?php

namespace Tests\Unit;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

    // 正常なテストデータを作成
    private function validData(): array
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $tag1 = Tag::create(['name' => '質問']);
        $tag2 = Tag::create(['name' => '要望']);

        return [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $category->id,
            'detail' => '商品の配送について教えてください。',
            'tag_ids' => [$tag1->id, $tag2->id],
        ];
    }

    public function test_valid_contact_data_is_accepted(): void
    {
        $request = new StoreContactRequest();

        $validator = Validator::make(
            $this->validData(),
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_required_fields_are_validated(): void
    {
        $request = new StoreContactRequest();

        $validator = Validator::make(
            [],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        // 必須項目のエラーを確認
        foreach ([
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ] as $field) {
            $this->assertTrue(
                $validator->errors()->has($field)
            );
        }
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        $request = new StoreContactRequest();

        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $data = $this->validData();
        $request = new StoreContactRequest();

        // 不正な電話番号を順番に検証
        foreach ([
            '090123456',
            '090123456789',
            '090-1234-5678',
            '090abcd5678',
        ] as $tel) {
            $data['tel'] = $tel;

            $validator = Validator::make(
                $data,
                $request->rules(),
                $request->messages()
            );

            $this->assertTrue($validator->fails());

            $this->assertTrue(
                $validator->errors()->has('tel')
            );
        }
    }

    public function test_nonexistent_tag_is_rejected(): void
    {
        $data = $this->validData();
        $data['tag_ids'] = [99999];

        $request = new StoreContactRequest();

        $validator = Validator::make(
            $data,
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('tag_ids.0')
        );
    }
}
