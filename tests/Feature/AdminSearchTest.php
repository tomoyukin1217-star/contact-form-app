<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category1;
    private Category $category2;
    private Contact $contact1;
    private Contact $contact2;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用ユーザーを作成
        $this->user = User::factory()->create();

        // カテゴリを作成
        $this->category1 = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $this->category2 = Category::create([
            'content' => '商品の交換について',
        ]);

        // お問い合わせデータ1
        $this->contact1 = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'category_id' => $this->category1->id,
            'created_at' => '2026-12-29 10:00:00',
        ]);

        // お問い合わせデータ2
        $this->contact2 = Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'category_id' => $this->category2->id,
            'created_at' => '2026-12-30 10:00:00',
        ]);

        // ログイン状態にする
        $this->actingAs($this->user);
    }

    // 検索結果が指定した1件だけであることを確認
    private function assertSearchResult(
        array $filters,
        Contact $expected
    ): void {
        $response = $this->get(
            '/admin?' . http_build_query($filters)
        );

        $response->assertStatus(200);
        $response->assertViewIs('admin.index');

        $contacts = $response->viewData('contacts');

        $this->assertSame(1, $contacts->total());

        $this->assertEquals(
            $expected->id,
            $contacts->items()[0]->id
        );
    }

    public function test_contacts_can_be_searched_by_name(): void
    {
        $this->assertSearchResult(
            ['keyword' => '山田'],
            $this->contact1
        );
    }

    public function test_contacts_can_be_searched_by_full_name(): void
    {
        $this->assertSearchResult(
            ['keyword' => '佐藤花子'],
            $this->contact2
        );
    }

    public function test_contacts_can_be_searched_by_email(): void
    {
        $this->assertSearchResult(
            ['keyword' => 'yamada@example.com'],
            $this->contact1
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

        // 一部の条件が一致しない場合は0件
        $response = $this->get(
            '/admin?' . http_build_query([
                'keyword' => '佐藤',
                'gender' => 1,
            ])
        );

        $response->assertStatus(200);

        $this->assertSame(
            0,
            $response->viewData('contacts')->total()
        );
    }

    public function test_no_matching_contacts_are_displayed(): void
    {
        $response = $this->get(
            '/admin?keyword=not-found-99999'
        );

        $response->assertStatus(200);

        $this->assertSame(
            0,
            $response->viewData('contacts')->total()
        );

        $response->assertSee('データがありません');
    }

    public function test_contacts_are_paginated_by_seven(): void
    {
        // 既存の2件に追加して合計10件にする
        Contact::factory()->count(8)->create([
            'category_id' => $this->category1->id,
        ]);

        // 1ページ目
        $response = $this->get('/admin');

        $response->assertStatus(200);

        $contacts = $response->viewData('contacts');

        $this->assertSame(10, $contacts->total());
        $this->assertSame(7, $contacts->perPage());
        $this->assertSame(1, $contacts->currentPage());
        $this->assertCount(7, $contacts->items());

        $firstPageIds = $contacts
            ->getCollection()
            ->pluck('id')
            ->all();

        // 2ページ目
        $response = $this->get('/admin?page=2');

        $response->assertStatus(200);

        $contacts = $response->viewData('contacts');

        $this->assertSame(2, $contacts->currentPage());
        $this->assertCount(3, $contacts->items());

        $secondPageIds = $contacts
            ->getCollection()
            ->pluck('id')
            ->all();

        // ページ間でデータが重複していないこと
        $this->assertEmpty(
            array_intersect(
                $firstPageIds,
                $secondPageIds
            )
        );
    }

    public function test_invalid_search_filters_are_rejected(): void
    {
        $response = $this->from('/admin')
            ->get('/admin?gender=9&category_id=99999');

        $response->assertRedirect('/admin');

        $response->assertSessionHasErrors([
            'gender',
            'category_id',
        ]);
    }
}
