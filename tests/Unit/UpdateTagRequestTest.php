<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Route;
use Tests\TestCase;

class UpdateTagRequestTest extends TestCase
{
    use RefreshDatabase;

    // 更新対象のタグをリクエストに設定
    private function makeRequest(Tag $tag): UpdateTagRequest
    {
        $request = UpdateTagRequest::create(
            '/admin/tags/' . $tag->id,
            'PUT'
        );

        $route = new Route(
            ['PUT'],
            'admin/tags/{tag}',
            []
        );

        $route->bind($request);
        $route->setParameter('tag', $tag);

        $request->setRouteResolver(
            fn() => $route
        );

        return $request;
    }

    public function test_current_tag_name_is_accepted(): void
    {
        $tag = Tag::create(['name' => '質問']);

        $request = $this->makeRequest($tag);

        $validator = Validator::make(
            ['name' => '質問'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_new_unique_tag_name_is_accepted(): void
    {
        $tag = Tag::create(['name' => '質問']);

        $request = $this->makeRequest($tag);

        $validator = Validator::make(
            ['name' => 'ご意見'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_other_tag_name_is_rejected(): void
    {
        $tag = Tag::create(['name' => '質問']);

        Tag::create(['name' => '要望']);

        $request = $this->makeRequest($tag);

        $validator = Validator::make(
            ['name' => '要望'],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->fails());

        $this->assertSame(
            'そのタグ名は既に使用されています',
            $validator->errors()->first('name')
        );
    }

    public function test_tag_name_is_required(): void
    {
        $tag = Tag::create(['name' => '質問']);

        $request = $this->makeRequest($tag);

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
        $tag = Tag::create(['name' => '質問']);

        $request = $this->makeRequest($tag);

        $validator = Validator::make(
            ['name' => str_repeat('あ', 50)],
            $request->rules(),
            $request->messages()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_tag_name_over_50_characters_is_rejected(): void
    {
        $tag = Tag::create(['name' => '質問']);

        $request = $this->makeRequest($tag);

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
}
