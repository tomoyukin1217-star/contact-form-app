<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactStoreTest extends TestCase
{
    use RefreshDatabase;

    // 正常なお問い合わせデータを作成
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

    public function test_valid_contact_data_is_stored(): void
    {
        $data = $this->validData();

        // お問い合わせを送信
        $response = $this->post('/contacts', $data);

        // サンクスページへの遷移を確認
        $response->assertRedirect('/thanks');
        $response->assertSessionHasNoErrors();

        // お問い合わせが1件保存されていること
        $this->assertDatabaseCount('contacts', 1);

        // 保存された内容を確認
        $this->assertDatabaseHas('contacts', [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'gender' => $data['gender'],
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $data['category_id'],
            'detail' => $data['detail'],
        ]);

        // 保存されたお問い合わせを取得
        $contact = Contact::where(
            'email',
            $data['email']
        )->firstOrFail();

        // 中間テーブルへの保存を確認
        $this->assertDatabaseCount('contact_tag', 2);

        foreach ($data['tag_ids'] as $tagId) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tagId,
            ]);
        }

        // タグのリレーションを確認
        $this->assertCount(2, $contact->tags);
    }

    public function test_contact_can_be_stored_without_optional_fields(): void
    {
        $data = $this->validData();

        // 任意項目を削除
        unset($data['building'], $data['tag_ids']);

        $response = $this->post('/contacts', $data);

        $response->assertRedirect('/thanks');
        $response->assertSessionHasNoErrors();

        // 建物名がNULLで保存されること
        $this->assertDatabaseHas('contacts', [
            'email' => $data['email'],
            'building' => null,
        ]);

        $this->assertDatabaseCount('contacts', 1);

        // タグが関連付けられていないこと
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_contact_data_is_not_stored(): void
    {
        $response = $this->from('/')
            ->post('/contacts', []);

        // 入力画面へのリダイレクト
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

        // 不正なデータが保存されていないこと
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_phone_number_is_not_stored(): void
    {
        $data = $this->validData();

        // 不正な電話番号に変更
        $data['tel'] = '090-1234-5678';

        $response = $this->from('/')
            ->post('/contacts', $data);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors(['tel']);

        // 保存されていないことを確認
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
