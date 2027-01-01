<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactConfirmTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_contact_data_displays_confirm_page(): void
    {
        // カテゴリとタグを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $tag1 = Tag::create(['name' => '質問']);
        $tag2 = Tag::create(['name' => '要望']);

        // 正常なお問い合わせデータ
        $data = [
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

        // 確認画面へPOSTリクエスト
        $response = $this->post('/contacts/confirm', $data);

        // 正常なレスポンスとビューを確認
        $response->assertStatus(200);
        $response->assertViewIs('contact.confirm');

        // ビュー変数を確認
        $response->assertViewHas('validated');
        $response->assertViewHas('category');
        $response->assertViewHas('tags');

        // 確認画面の表示内容を確認
        $response->assertSee('山田');
        $response->assertSee('太郎');
        $response->assertSee('男性');
        $response->assertSee('test@example.com');
        $response->assertSee('09012345678');
        $response->assertSee('東京都渋谷区1-2-3');
        $response->assertSee('テストマンション101');
        $response->assertSee($category->content);
        $response->assertSee('質問');
        $response->assertSee('要望');
        $response->assertSee($data['detail']);

        // 確認段階ではDBに保存されていないこと
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_contact_data_redirects_to_input_page(): void
    {
        // 必須項目が未入力の状態で送信
        $response = $this->from('/')
            ->post('/contacts/confirm', []);

        // 入力画面に戻ることを確認
        $response->assertRedirect('/');

        // 必須項目のエラーを確認
        $response->assertSessionHasErrors([
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'category_id',
            'detail',
        ]);

        // DBに保存されていないことを確認
        $this->assertDatabaseCount('contacts', 0);
    }
}
