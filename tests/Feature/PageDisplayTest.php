<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_page_is_displayed(): void
    {
        // カテゴリを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // タグを作成
        $tag = Tag::create([
            'name' => '質問',
        ]);

        // お問い合わせ入力ページにアクセス
        $response = $this->get('/');

        // HTTPステータスコードを確認
        $response->assertStatus(200);

        // 正しいビューが使用されていることを確認
        $response->assertViewIs('contact.index');

        // ビュー変数を確認
        $response->assertViewHas('categories');
        $response->assertViewHas('tags');

        // カテゴリ名とタグ名の表示を確認
        $response->assertSee($category->content);
        $response->assertSee($tag->name);
    }

    public function test_thanks_page_is_displayed(): void
    {
        // サンクスページにアクセス
        $response = $this->get('/thanks');

        // 正常に表示されることを確認
        $response->assertStatus(200);

        // 正しいビューが使用されていることを確認
        $response->assertViewIs('contact.thanks');
    }
}
