<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_belongs_to_category(): void
    {
        // カテゴリを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // カテゴリに紐づくお問い合わせを作成
        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        // 正しいカテゴリが取得できることを確認
        $this->assertInstanceOf(
            Category::class,
            $contact->category
        );

        $this->assertEquals(
            $category->id,
            $contact->category->id
        );
    }

    public function test_contact_can_sync_multiple_tags(): void
    {
        // カテゴリとお問い合わせを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        // タグを3件作成
        $tag1 = Tag::create(['name' => '質問']);
        $tag2 = Tag::create(['name' => '要望']);
        $tag3 = Tag::create(['name' => '不具合報告']);

        // タグを2件紐づける
        $contact->tags()->sync([
            $tag1->id,
            $tag2->id,
        ]);

        $this->assertCount(2, $contact->tags);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag2->id,
        ]);

        // タグの紐づけを更新
        $contact->tags()->sync([
            $tag2->id,
            $tag3->id,
        ]);

        // 更新後もタグが2件であることを確認
        $this->assertCount(
            2,
            $contact->fresh()->tags
        );

        // 古いタグの紐づけが削除されたことを確認
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag1->id,
        ]);

        // 継続するタグの紐づけを確認
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag2->id,
        ]);

        // 新しいタグの紐づけを確認
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag3->id,
        ]);
    }
}
