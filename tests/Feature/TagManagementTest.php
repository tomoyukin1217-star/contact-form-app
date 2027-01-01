<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        // テスト用ユーザーを作成
        $this->user = User::factory()->create();

        // テスト用タグを作成
        $this->tag = Tag::create([
            'name' => '質問',
        ]);
    }

    public function test_authenticated_user_can_create_tag(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/admin/tags', [
                'name' => '新規タグ',
            ]);

        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'name' => '新規タグ',
        ]);

        $this->assertDatabaseCount('tags', 2);
    }

    public function test_authenticated_user_can_view_tag_edit_page(): void
    {
        $response = $this->actingAs($this->user)
            ->get('/admin/tags/' . $this->tag->id . '/edit');

        $response->assertStatus(200);
        $response->assertViewIs('admin.tags.edit');
        $response->assertViewHas('tag');
        $response->assertSee('質問');

        $this->assertEquals(
            $this->tag->id,
            $response->viewData('tag')->id
        );
    }

    public function test_authenticated_user_can_update_tag(): void
    {
        $response = $this->actingAs($this->user)
            ->put('/admin/tags/' . $this->tag->id, [
                'name' => '更新タグ',
            ]);

        $response->assertRedirect('/admin');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag->id,
            'name' => '更新タグ',
        ]);

        $this->assertDatabaseMissing('tags', [
            'id' => $this->tag->id,
            'name' => '質問',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_authenticated_user_can_delete_tag(): void
    {
        // カテゴリとお問い合わせを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        // 削除対象とは別のタグを作成
        $otherTag = Tag::create([
            'name' => '要望',
        ]);

        // タグを関連付ける
        $contact->tags()->attach([
            $this->tag->id,
            $otherTag->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete('/admin/tags/' . $this->tag->id);

        $response->assertRedirect('/admin');

        // 対象タグが削除されていること
        $this->assertDatabaseMissing('tags', [
            'id' => $this->tag->id,
        ]);

        // 中間テーブルからも削除されていること
        $this->assertDatabaseMissing('contact_tag', [
            'tag_id' => $this->tag->id,
        ]);

        // お問い合わせ自体は保持されること
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
        ]);

        // 他のタグは保持されること
        $this->assertDatabaseHas('tags', [
            'id' => $otherTag->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $otherTag->id,
        ]);
    }

    public function test_duplicate_tag_cannot_be_created(): void
    {
        $response = $this->actingAs($this->user)
            ->from('/admin')
            ->post('/admin/tags', [
                'name' => '質問',
            ]);

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_cannot_be_updated_to_duplicate_name(): void
    {
        Tag::create(['name' => '要望']);

        $editUrl = '/admin/tags/' . $this->tag->id . '/edit';

        $response = $this->actingAs($this->user)
            ->from($editUrl)
            ->put('/admin/tags/' . $this->tag->id, [
                'name' => '要望',
            ]);

        $response->assertRedirect($editUrl);
        $response->assertSessionHasErrors(['name']);

        // 元のタグ名が保持されること
        $this->assertDatabaseHas('tags', [
            'id' => $this->tag->id,
            'name' => '質問',
        ]);

        $this->assertDatabaseCount('tags', 2);
    }

    public function test_guest_cannot_create_tag(): void
    {
        $response = $this->post('/admin/tags', [
            'name' => '新規タグ',
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseMissing('tags', [
            'name' => '新規タグ',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_guest_cannot_view_tag_edit_page(): void
    {
        $response = $this->get(
            '/admin/tags/' . $this->tag->id . '/edit'
        );

        $response->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_cannot_update_tag(): void
    {
        $response = $this->put(
            '/admin/tags/' . $this->tag->id,
            ['name' => '不正な更新']
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag->id,
            'name' => '質問',
        ]);

        $this->assertDatabaseMissing('tags', [
            'name' => '不正な更新',
        ]);
    }

    public function test_guest_cannot_delete_tag(): void
    {
        $response = $this->delete(
            '/admin/tags/' . $this->tag->id
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag->id,
            'name' => '質問',
        ]);

        $this->assertDatabaseCount('tags', 1);
    }
}
