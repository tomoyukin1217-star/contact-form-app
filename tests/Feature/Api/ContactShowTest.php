<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactShowTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Contact $contact;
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

        // テスト用お問い合わせを作成
        $this->contact = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category->id,
            'detail' => '商品の配送について教えてください。',
        ]);

        // お問い合わせにタグを関連付ける
        $this->contact->tags()->attach([
            $this->tag1->id,
            $this->tag2->id,
        ]);
    }

    public function test_guest_can_get_contact_detail(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts/' . $this->contact->id
        );

        $response->assertOk()
            ->assertJsonPath(
                'data.id',
                $this->contact->id
            )
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.last_name', '太郎')
            ->assertJsonPath('data.gender', 1)
            ->assertJsonPath(
                'data.email',
                'yamada@example.com'
            )
            ->assertJsonPath('data.tel', '09012345678')
            ->assertJsonPath(
                'data.address',
                '東京都渋谷区1-2-3'
            )
            ->assertJsonPath(
                'data.building',
                'テストマンション101'
            )
            ->assertJsonPath(
                'data.detail',
                '商品の配送について教えてください。'
            );

        $this->assertGuest();
    }

    public function test_response_has_correct_json_structure(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts/' . $this->contact->id
        );

        $response->assertOk()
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

    public function test_category_and_tags_are_included(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts/' . $this->contact->id
        );

        $response->assertOk()
            ->assertJsonPath(
                'data.category.id',
                $this->category->id
            )
            ->assertJsonPath(
                'data.category.content',
                '商品のお届けについて'
            )
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonFragment([
                'id' => $this->tag1->id,
                'name' => '質問',
            ])
            ->assertJsonFragment([
                'id' => $this->tag2->id,
                'name' => '要望',
            ]);
    }

    public function test_contact_without_optional_fields_can_be_retrieved(): void
    {
        $contact = Contact::factory()->create([
            'category_id' => $this->category->id,
            'building' => null,
        ]);

        $response = $this->getJson(
            '/api/v1/contacts/' . $contact->id
        );

        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts/99999'
        );

        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    public function test_only_requested_contact_is_returned(): void
    {
        // 別のお問い合わせを作成
        $otherContact = Contact::factory()->create([
            'category_id' => $this->category->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        $response = $this->getJson(
            '/api/v1/contacts/' . $this->contact->id
        );

        $response->assertOk()
            ->assertJsonPath(
                'data.id',
                $this->contact->id
            )
            ->assertJsonMissing([
                'email' => $otherContact->email,
            ]);
    }
}
