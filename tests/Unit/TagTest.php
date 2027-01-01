<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_belongs_to_many_contacts(): void
    {
        // カテゴリを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // お問い合わせを2件作成
        $contacts = Contact::factory()->count(2)->create([
            'category_id' => $category->id,
        ]);

        // タグを作成
        $tag = Tag::create([
            'name' => '質問',
        ]);

        // タグにお問い合わせを2件紐づける
        $tag->contacts()->attach($contacts->modelKeys());

        // 紐づくお問い合わせが2件であることを確認
        $this->assertCount(2, $tag->contacts);

        // 正しいお問い合わせが取得できることを確認
        $this->assertTrue(
            $tag->contacts->contains($contacts[0])
        );

        $this->assertTrue(
            $tag->contacts->contains($contacts[1])
        );

        // 中間テーブルへの保存を確認
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contacts[0]->id,
            'tag_id' => $tag->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contacts[1]->id,
            'tag_id' => $tag->id,
        ]);
    }
}
