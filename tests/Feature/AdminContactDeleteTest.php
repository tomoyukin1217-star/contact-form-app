<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category;
    private Contact $contact;
    private Tag $tag1;
    private Tag $tag2;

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
            'category_id' => $this->category->id,
        ]);

        // タグを作成
        $this->tag1 = Tag::create(['name' => '質問']);
        $this->tag2 = Tag::create(['name' => '要望']);

        // タグを関連付ける
        $this->contact->tags()->attach([
            $this->tag1->id,
            $this->tag2->id,
        ]);
    }

    public function test_authenticated_user_can_delete_contact(): void
    {
        // 削除対象とは別のお問い合わせを作成
        $otherContact = Contact::factory()->create([
            'category_id' => $this->category->id,
        ]);

        $otherContact->tags()->attach($this->tag1->id);

        // ログインしてお問い合わせを削除
        $response = $this->actingAs($this->user)
            ->delete('/admin/contacts/' . $this->contact->id);

        // 管理画面へのリダイレクトを確認
        $response->assertRedirect('/admin');

        // 対象のお問い合わせが削除されたこと
        $this->assertDatabaseMissing('contacts', [
            'id' => $this->contact->id,
        ]);

        // 関連する中間テーブルのデータも削除されたこと
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $this->contact->id,
        ]);

        // カテゴリは削除されていないこと
        $this->assertDatabaseHas('categories', [
            'id' => $this->category->id,
        ]);

        // タグは削除されていないこと
        $this->assertDatabaseHas('tags', [
            'id' => $this->tag1->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag2->id,
        ]);

        // 他のお問い合わせは削除されていないこと
        $this->assertDatabaseHas('contacts', [
            'id' => $otherContact->id,
        ]);

        // 他のお問い合わせのタグも保持されること
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $otherContact->id,
            'tag_id' => $this->tag1->id,
        ]);
    }

    public function test_deleted_contact_returns_not_found(): void
    {
        $this->actingAs($this->user);

        // お問い合わせを削除
        $this->delete(
            '/admin/contacts/' . $this->contact->id
        )->assertRedirect('/admin');

        // 削除済みの詳細画面にアクセス
        $response = $this->get(
            '/admin/contacts/' . $this->contact->id
        );

        $response->assertStatus(404);
    }

    public function test_nonexistent_contact_cannot_be_deleted(): void
    {
        $response = $this->actingAs($this->user)
            ->delete('/admin/contacts/99999');

        $response->assertStatus(404);

        // 既存データが保持されていること
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    public function test_guest_cannot_delete_contact(): void
    {
        // 未ログイン状態で削除を試みる
        $response = $this->delete(
            '/admin/contacts/' . $this->contact->id
        );

        // ログイン画面へリダイレクト
        $response->assertRedirect('/login');

        // お問い合わせが削除されていないこと
        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
        ]);

        // 中間テーブルも保持されていること
        $this->assertDatabaseCount('contact_tag', 2);

        $this->assertGuest();
    }
}
