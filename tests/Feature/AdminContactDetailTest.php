<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category;
    private Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用ユーザーを作成
        $this->user = User::factory()->create();

        // カテゴリを作成
        $this->category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // お問い合わせを作成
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

        // タグを作成
        $tag1 = Tag::create(['name' => '質問']);
        $tag2 = Tag::create(['name' => '要望']);

        // お問い合わせにタグを関連付ける
        $this->contact->tags()->attach([
            $tag1->id,
            $tag2->id,
        ]);
    }

    public function test_authenticated_user_can_view_contact_detail(): void
    {
        // ログインして詳細画面にアクセス
        $response = $this->actingAs($this->user)
            ->get('/admin/contacts/' . $this->contact->id);

        // 正常なレスポンスを確認
        $response->assertStatus(200);
        $response->assertViewIs('admin.show');
        $response->assertViewHas('contact');

        // ビューに渡されたお問い合わせを確認
        $contact = $response->viewData('contact');

        $this->assertEquals(
            $this->contact->id,
            $contact->id
        );

        // カテゴリとタグの関連を確認
        $this->assertEquals(
            $this->category->id,
            $contact->category->id
        );

        $this->assertCount(2, $contact->tags);

        // 詳細画面の表示内容を確認
        $response->assertSee('山田');
        $response->assertSee('太郎');
        $response->assertSee('男性');
        $response->assertSee('yamada@example.com');
        $response->assertSee('09012345678');
        $response->assertSee('東京都渋谷区1-2-3');
        $response->assertSee('テストマンション101');
        $response->assertSee($this->category->content);
        $response->assertSee('質問');
        $response->assertSee('要望');
        $response->assertSee($this->contact->detail);
    }

    public function test_contact_without_optional_fields_can_be_displayed(): void
    {
        // 建物名とタグがないお問い合わせを作成
        $contact = Contact::factory()->create([
            'category_id' => $this->category->id,
            'building' => null,
        ]);

        $response = $this->actingAs($this->user)
            ->get('/admin/contacts/' . $contact->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.show');

        $displayedContact = $response->viewData('contact');

        $this->assertNull($displayedContact->building);
        $this->assertCount(0, $displayedContact->tags);
    }

    public function test_nonexistent_contact_returns_not_found(): void
    {
        // 存在しないお問い合わせにアクセス
        $response = $this->actingAs($this->user)
            ->get('/admin/contacts/99999');

        $response->assertStatus(404);
    }

    public function test_guest_cannot_view_contact_detail(): void
    {
        // 未ログイン状態で詳細画面にアクセス
        $response = $this->get(
            '/admin/contacts/' . $this->contact->id
        );

        $response->assertRedirect('/login');

        $this->assertGuest();
    }
}
