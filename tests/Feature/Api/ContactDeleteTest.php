<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Contact $contact;
    private Tag $tag1;
    private Tag $tag2;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用カテゴリ
        $this->category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // テスト用タグ
        $this->tag1 = Tag::create([
            'name' => '質問',
        ]);

        $this->tag2 = Tag::create([
            'name' => '要望',
        ]);

        // 削除対象のお問い合わせ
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

        // タグの関連付け
        $this->contact->tags()->attach([
            $this->tag1->id,
            $this->tag2->id,
        ]);
    }

    public function test_guest_can_delete_contact(): void
    {
        $response = $this->deleteJson(
            '/api/v1/contacts/' . $this->contact->id
        );

        // 204とレスポンスが空であることを確認
        $response->assertNoContent();

        // お問い合わせが削除されたことを確認
        $this->assertDatabaseMissing('contacts', [
            'id' => $this->contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 0);

        $this->assertGuest();
    }

    public function test_related_pivot_records_are_deleted(): void
    {
        $this->deleteJson(
            '/api/v1/contacts/' . $this->contact->id
        )->assertNoContent();

        // 中間テーブルの関連付けも削除されること
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag1->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $this->contact->id,
            'tag_id' => $this->tag2->id,
        ]);

        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_category_and_tags_are_not_deleted(): void
    {
        $this->deleteJson(
            '/api/v1/contacts/' . $this->contact->id
        )->assertNoContent();

        // カテゴリ本体は削除されないこと
        $this->assertDatabaseHas('categories', [
            'id' => $this->category->id,
        ]);

        // タグ本体は削除されないこと
        $this->assertDatabaseHas('tags', [
            'id' => $this->tag1->id,
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag2->id,
        ]);

        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('tags', 2);
    }

    public function test_other_contacts_are_not_deleted(): void
    {
        // 別のお問い合わせを作成
        $otherContact = Contact::factory()->create([
            'category_id' => $this->category->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
        ]);

        // 同じタグを関連付ける
        $otherContact->tags()->attach(
            $this->tag1->id
        );

        $this->deleteJson(
            '/api/v1/contacts/' . $this->contact->id
        )->assertNoContent();

        // 削除対象だけが削除されること
        $this->assertDatabaseMissing('contacts', [
            'id' => $this->contact->id,
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $otherContact->id,
            'email' => 'sato@example.com',
        ]);

        // 別のお問い合わせの関連付けは保持されること
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $otherContact->id,
            'tag_id' => $this->tag1->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 1);
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        $response = $this->deleteJson(
            '/api/v1/contacts/99999'
        );

        $response->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        // 既存データが削除されていないこと
        $this->assertDatabaseHas('contacts', [
            'id' => $this->contact->id,
        ]);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    public function test_deleted_contact_cannot_be_retrieved(): void
    {
        $url = '/api/v1/contacts/' . $this->contact->id;

        $this->deleteJson($url)
            ->assertNoContent();

        $this->getJson($url)
            ->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    public function test_deleted_contact_cannot_be_deleted_again(): void
    {
        $url = '/api/v1/contacts/' . $this->contact->id;

        // 1回目の削除
        $this->deleteJson($url)
            ->assertNoContent();

        // 2回目の削除
        $this->deleteJson($url)
            ->assertNotFound()
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
