<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactIndexTest extends TestCase
{
    use RefreshDatabase;

    private Category $category1;
    private Category $category2;
    private Contact $contact1;
    private Contact $contact2;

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
        $tag1 = Tag::create([
            'name' => '質問',
        ]);

        $tag2 = Tag::create([
            'name' => '要望',
        ]);

        // お問い合わせデータ1
        $this->contact1 = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category1->id,
            'detail' => '商品の配送について教えてください。',
            'created_at' => '2026-12-29 10:00:00',
        ]);

        $this->contact1->tags()->attach([
            $tag1->id,
            $tag2->id,
        ]);

        // お問い合わせデータ2
        $this->contact2 = Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '08012345678',
            'address' => '東京都新宿区1-2-3',
            'building' => null,
            'category_id' => $this->category2->id,
            'detail' => '商品の交換をお願いします。',
            'created_at' => '2026-12-30 10:00:00',
        ]);
    }

    // 検索結果を確認する共通処理
    private function assertSearchResult(
        array $filters,
        Contact $expectedContact
    ): void {
        $response = $this->getJson(
            '/api/v1/contacts?' . http_build_query($filters)
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expectedContact->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_guest_can_get_contacts(): void
    {
        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 2);

        $this->assertGuest();
    }

    public function test_response_has_correct_json_structure(): void
    {
        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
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
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_category_and_tags_are_included(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts?keyword=山田'
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.category.id',
                $this->category1->id
            )
            ->assertJsonPath(
                'data.0.category.content',
                '商品のお届けについて'
            )
            ->assertJsonPath('data.0.gender', 1)
            ->assertJsonCount(2, 'data.0.tags')
            ->assertJsonFragment(['name' => '質問'])
            ->assertJsonFragment(['name' => '要望']);
    }

    public function test_contacts_can_be_searched_by_name(): void
    {
        $this->assertSearchResult(
            ['keyword' => '山田'],
            $this->contact1
        );
    }

    public function test_contacts_can_be_searched_by_email(): void
    {
        $this->assertSearchResult(
            ['keyword' => 'sato@example.com'],
            $this->contact2
        );
    }

    public function test_contacts_can_be_filtered_by_gender(): void
    {
        $this->assertSearchResult(
            ['gender' => 2],
            $this->contact2
        );
    }

    public function test_contacts_can_be_filtered_by_category(): void
    {
        $this->assertSearchResult(
            ['category_id' => $this->category1->id],
            $this->contact1
        );
    }

    public function test_contacts_can_be_filtered_by_date(): void
    {
        $this->assertSearchResult(
            ['date' => '2026-12-30'],
            $this->contact2
        );
    }

    public function test_multiple_search_filters_can_be_combined(): void
    {
        $this->assertSearchResult([
            'keyword' => '佐藤',
            'gender' => 2,
            'category_id' => $this->category2->id,
            'date' => '2026-12-30',
        ], $this->contact2);

        // 一部の条件が一致しない場合
        $this->getJson(
            '/api/v1/contacts?keyword=佐藤&gender=1'
        )
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_no_matching_contacts_returns_empty_data(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts?keyword=not-found-99999'
        );

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_default_pagination_is_twenty(): void
    {
        // 既存2件に21件追加して合計23件
        Contact::factory()->count(21)->create([
            'category_id' => $this->category1->id,
        ]);

        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 23);
    }

    public function test_custom_pagination_is_supported(): void
    {
        // 既存2件に8件追加して合計10件
        Contact::factory()->count(8)->create([
            'category_id' => $this->category1->id,
        ]);

        $page1 = $this->getJson(
            '/api/v1/contacts?per_page=3&page=1'
        );

        $page1->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 4)
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.total', 10);

        $page2 = $this->getJson(
            '/api/v1/contacts?per_page=3&page=2'
        );

        $page2->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.current_page', 2);

        // ページ間でデータが重複しないこと
        $page1Ids = array_column(
            $page1->json('data'),
            'id'
        );

        $page2Ids = array_column(
            $page2->json('data'),
            'id'
        );

        $this->assertEmpty(
            array_intersect($page1Ids, $page2Ids)
        );
    }

    public function test_invalid_search_filters_return_422(): void
    {
        $response = $this->getJson(
            '/api/v1/contacts?' . http_build_query([
                'gender' => 9,
                'category_id' => 99999,
                'date' => '2026-02-30',
                'page' => 0,
                'per_page' => 101,
            ])
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'gender',
                'category_id',
                'date',
                'page',
                'per_page',
            ])
            ->assertJsonPath(
                'errors.gender.0',
                '性別の値が不正です'
            )
            ->assertJsonPath(
                'errors.category_id.0',
                '選択されたカテゴリーが存在しません'
            );
    }
}
