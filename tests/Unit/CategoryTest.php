<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_many_contacts(): void
    {
        // カテゴリを作成
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        // 同じカテゴリにお問い合わせを2件作成
        $contacts = Contact::factory()->count(2)->create([
            'category_id' => $category->id,
        ]);

        // 紐づくお問い合わせが2件であることを確認
        $this->assertCount(2, $category->contacts);

        // 作成したお問い合わせが含まれることを確認
        $this->assertTrue(
            $category->contacts->contains($contacts[0])
        );

        $this->assertTrue(
            $category->contacts->contains($contacts[1])
        );
    }
}