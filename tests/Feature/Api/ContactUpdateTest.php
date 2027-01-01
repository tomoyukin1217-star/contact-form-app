<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Category $category1;
    private Category $category2;
    private Contact $contact;
    private Tag $tag1;
    private Tag $tag2;
    private Tag $tag3;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用カテゴリ
        $this->category1 = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $this->category2 = Category::create([
            'content' => '商品の交換について',
        ]);

        // テスト用タグ
        $this->tag1 = Tag::create([
            'name' => '質問',
        ]);

        $this->tag2 = Tag::create([
            'name' => '要望',
        ]);

        $this->tag3 = Tag::create([
            'name' => '不具合報告',
        ]);

        // 更新前のお問い合わせ
        $this->contact = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category1->id,
            'detail' => '商品の配送について教えてください。',
        ]);

        $this->contact->tags()->attach([
            $this->tag1->id,
            $this->tag2->id,
        ]);
    }

    // 更新用の正常なデータ
    private function validData(): array
    {
        return [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '08012345678',
            'address' => '東京都新宿区1-2-3',
            'building' => '更新マンション202',
            'category_id' => $this->category2->id,
            'detail' => '商品の交換をお願いします。',
            'tag_ids' => [
                $this->tag2->id,
                $this->tag3->id,
            ],
        ];
    }

    // 更新前のデータが保持されていることを確認
    private function assertOriginalContactUnchanged(): void
    {
        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category1->id,
            'detail' => '商品の配送について教えてください。',
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag2->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    public function test_guest_can_update_contact(): void
    {
        $data = $this->validData();

        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $data
        );

        $response->assertOk()
            ->assertJsonPath('data.id', $this->contact->id)
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.last_name', '花子')
            ->assertJsonPath('data.gender', 2)
            ->assertJsonPath('data.email', $data['email'])
            ->assertJsonPath('data.tel', $data['tel'])
            ->assertJsonPath('data.address', $data['address'])
            ->assertJsonPath('data.building', $data['building'])
            ->assertJsonPath('data.detail', $data['detail'])
            ->assertJsonPath(
                'data.category.id',
                $this->category2->id
            )
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => $data['email'],
            'tel' => $data['tel'],
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $this->category2->id,
            'detail' => $data['detail'],
        ]);

        // 新規登録ではなく更新であること
        $this->assertDatabaseCount('contacts', 1);

        $this->assertGuest();
    }

    public function test_contact_tags_are_synchronized(): void
    {
        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $this->validData()
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonFragment([
                'id' => $this->tag2->id,
                'name' => '要望',
            ])
            ->assertJsonFragment([
                'id' => $this->tag3->id,
                'name' => '不具合報告',
            ]);

        // 古いタグとの関連が解除されていること
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag1->id,
        ]);

        // 更新後のタグが関連付けられていること
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag2->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag3->id,
        ]);

        $this->assertDatabaseCount('contact_tag', 2);

        // タグ本体は削除されていないこと
        $this->assertDatabaseCount('tags', 3);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $data = $this->validData();

        $data['building'] = null;
        $data['tag_ids'] = [];

        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $data
        );

        $response->assertOk()
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);

        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
            'building' => null,
        ]);

        $this->assertDatabaseCount('contact_tag', 0);
        $this->assertDatabaseCount('tags', 3);
    }

    public function test_missing_required_fields_return_422(): void
    {
        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            []
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
            ]);

        $this->assertOriginalContactUnchanged();
    }

    public function test_invalid_contact_data_returns_422(): void
    {
        $data = $this->validData();

        $data['gender'] = 9;
        $data['email'] = 'invalid-email';
        $data['tel'] = '090-1234-5678';
        $data['category_id'] = 99999;
        $data['detail'] = str_repeat('あ', 121);

        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'gender',
                'email',
                'tel',
                'category_id',
                'detail',
            ]);

        $this->assertOriginalContactUnchanged();
    }

    public function test_nonexistent_tag_returns_422(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = [
            $this->tag2->id,
            99999,
        ];

        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'tag_ids.1',
            ]);

        // ドット付きキーのエラーメッセージを取得
        $errors = $response->json('errors');

        $this->assertSame(
            '選択されたタグが存在しません',
            $errors['tag_ids.1'][0]
        );

        $this->assertOriginalContactUnchanged();
    }

    public function test_duplicate_tags_return_422(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = [
            $this->tag2->id,
            $this->tag2->id,
        ];

        $response = $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'tag_ids.0',
                'tag_ids.1',
            ]);

        $this->assertOriginalContactUnchanged();
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        $response = $this->putJson(
            '/api/v1/contacts/99999',
            $this->validData()
        );

        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertOriginalContactUnchanged();
    }

    public function test_updated_contact_can_be_retrieved(): void
    {
        $this->putJson(
            '/api/v1/contacts/' . $this->contact->id,
            $this->validData()
        )->assertOk();

        $this->getJson(
            '/api/v1/contacts/' . $this->contact->id
        )
            ->assertOk()
            ->assertJsonPath('data.id', $this->contact->id)
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.last_name', '花子')
            ->assertJsonPath('data.email', 'sato@example.com')
            ->assertJsonPath(
                'data.category.id',
                $this->category2->id
            )
            ->assertJsonCount(2, 'data.tags');
    }
}
