<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactStoreTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Tag $tag1;
    private Tag $tag2;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用カテゴリを作成
        $this->category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // テスト用タグを作成
        $this->tag1 = Tag::create([
            'name' => '質問',
        ]);

        $this->tag2 = Tag::create([
            'name' => '要望',
        ]);
    }

    // 正常なお問い合わせデータ
    private function validData(): array
    {
        return [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category->id,
            'detail' => '商品の配送について教えてください。',
            'tag_ids' => [
                $this->tag1->id,
                $this->tag2->id,
            ],
        ];
    }

    public function test_guest_can_create_contact(): void
    {
        $data = $this->validData();

        $response = $this->postJson(
            '/api/v1/contacts',
            $data
        );

        // HTTPステータスとレスポンスを確認
        $response->assertCreated()
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎')
            ->assertJsonPath('data.gender', 1)
            ->assertJsonPath('data.email', 'yamada@example.com')
            ->assertJsonPath('data.tel', '09012345678')
            ->assertJsonPath('data.address', $data['address'])
            ->assertJsonPath('data.building', $data['building'])
            ->assertJsonPath('data.detail', $data['detail'])
            ->assertJsonPath(
                'data.category.id',
                $this->category->id
            )
            ->assertJsonCount(2, 'data.tags');

        // 登録されたお問い合わせIDを取得
        $contactId = $response->json('data.id');

        // データベースへの保存を確認
        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => $data['address'],
            'building' => $data['building'],
            'category_id' => $this->category->id,
            'detail' => $data['detail'],
        ]);

        $this->assertDatabaseCount('contacts', 1);

        // 中間テーブルへの保存を確認
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contactId,
            'tag_id' => $this->tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contactId,
            'tag_id' => $this->tag2->id,
        ]);

        $this->assertDatabaseCount('contact_tag', 2);

        $this->assertGuest();
    }

    public function test_created_contact_has_correct_json_structure(): void
    {
        $response = $this->postJson(
            '/api/v1/contacts',
            $this->validData()
        );

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category' => [
                        'id',
                        'content',
                    ],
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags' => [
                        '*' => [
                            'id',
                            'name',
                        ],
                    ],
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_contact_can_be_created_without_optional_fields(): void
    {
        $data = $this->validData();

        unset($data['building'], $data['tag_ids']);

        $response = $this->postJson(
            '/api/v1/contacts',
            $data
        );

        $response->assertCreated()
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);

        $this->assertDatabaseHas('contacts', [
            'id' => $response->json('data.id'),
            'email' => 'yamada@example.com',
            'building' => null,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_missing_required_fields_return_422(): void
    {
        $response = $this->postJson(
            '/api/v1/contacts',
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

        // 不正なデータが保存されていないこと
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_invalid_contact_data_returns_422(): void
    {
        $data = $this->validData();

        $data['gender'] = 9;
        $data['email'] = 'invalid-email';
        $data['tel'] = '090-1234-5678';
        $data['category_id'] = 99999;
        $data['detail'] = str_repeat('あ', 121);

        $response = $this->postJson(
            '/api/v1/contacts',
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'gender',
                'email',
                'tel',
                'category_id',
                'detail',
            ])
            ->assertJsonPath(
                'errors.gender.0',
                '性別の値が不正です'
            )
            ->assertJsonPath(
                'errors.category_id.0',
                '選択されたカテゴリーが存在しません'
            )
            ->assertJsonPath(
                'errors.detail.0',
                'お問い合わせ内容は120文字以内で入力してください'
            );

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }


    public function test_nonexistent_tag_returns_422(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = [
            $this->tag1->id,
            99999,
        ];

        $response = $this->postJson(
            '/api/v1/contacts',
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'tag_ids.1',
            ]);

        // エラーメッセージを確認
        $errors = $response->json('errors');

        $this->assertSame(
            '選択されたタグが存在しません',
            $errors['tag_ids.1'][0]
        );

        // 不正なデータが保存されていないことを確認
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_duplicate_tags_return_422(): void
    {
        $data = $this->validData();

        $data['tag_ids'] = [
            $this->tag1->id,
            $this->tag1->id,
        ];

        $response = $this->postJson(
            '/api/v1/contacts',
            $data
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'tag_ids.0',
                'tag_ids.1',
            ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_created_contact_can_be_retrieved(): void
    {
        $response = $this->postJson(
            '/api/v1/contacts',
            $this->validData()
        );

        $response->assertCreated();

        $contactId = $response->json('data.id');

        // 登録したお問い合わせを取得
        $this->getJson(
            '/api/v1/contacts/' . $contactId
        )
            ->assertOk()
            ->assertJsonPath('data.id', $contactId)
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎')
            ->assertJsonCount(2, 'data.tags');
    }
}
