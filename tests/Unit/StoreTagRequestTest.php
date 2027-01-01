<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTagRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_tag_name_is_accepted(): void
    {
        $request = new StoreTagRequest();

        $validator = Validator::make(
            ['name' => 'テストタグ'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_is_required(): void
    {
        $request = new StoreTagRequest();

        $validator = Validator::make(
            ['name' => ''],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            'タグ名を入力してください',
            $validator->errors()->first('name')
        );
    }

    public function test_tag_name_with_50_characters_is_accepted(): void
    {
        $request = new StoreTagRequest();

        $validator = Validator::make(
            ['name' => str_repeat('あ', 50)],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_over_50_characters_is_rejected(): void
    {
        $request = new StoreTagRequest();

        $validator = Validator::make(
            ['name' => str_repeat('あ', 51)],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            'タグ名は50文字以内で入力してください',
            $validator->errors()->first('name')
        );
    }

    public function test_duplicate_tag_name_is_rejected(): void
    {
        // 既存のタグを作成
        Tag::create([
            'name' => '質問',
        ]);

        $request = new StoreTagRequest();

        $validator = Validator::make(
            ['name' => '質問'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            'そのタグ名は既に使用されています',
            $validator->errors()->first('name')
        );
    }
}
