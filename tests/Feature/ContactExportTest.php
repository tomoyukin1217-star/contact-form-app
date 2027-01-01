<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactExportTest extends TestCase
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
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $this->category1->id,
            'detail' => '商品の配送について教えてください。',
            'created_at' => '2026-12-29 10:00:00',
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

    // CSVの文字列を配列に変換する共通処理
    private function parseCsv(string $content): array
    {
        // UTF-8 BOMを取り除く
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $stream = fopen('php://temp', 'r+');

        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream)) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    public function test_authenticated_user_can_export_all_contacts(): void
    {
        $response = $this->actingAs($this->user)
            ->get('/contacts/export');

        $response->assertStatus(200);

        // ダウンロード形式であることを確認
        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('Content-Disposition')
        );

        $this->assertStringContainsString(
            '.csv',
            $response->headers->get('Content-Disposition')
        );

        $this->assertStringContainsString(
            'text/csv',
            $response->headers->get('Content-Type')
        );

        // CSVの内容を取得
        $content = $response->streamedContent();

        // UTF-8 BOMを確認
        $this->assertStringStartsWith(
            "\xEF\xBB\xBF",
            $content
        );

        $rows = $this->parseCsv($content);

        // ヘッダー1行とデータ2行
        $this->assertCount(3, $rows);

        // CSVのヘッダーを確認
        $this->assertSame([
            'ID',
            '氏名',
            '性別',
            'メール',
            '電話',
            '住所',
            '建物',
            'カテゴリ',
            '内容',
            '作成日時',
        ], $rows[0]);

        // 新しいお問い合わせが先に出力されること
        $this->assertSame(
            (string) $this->contact2->id,
            $rows[1][0]
        );

        $this->assertSame(
            (string) $this->contact1->id,
            $rows[2][0]
        );

        // データ1の全項目を確認
        $this->assertSame([
            (string) $this->contact1->id,
            '山田 太郎',
            '男性',
            'yamada@example.com',
            '09012345678',
            '東京都渋谷区1-2-3',
            'テストマンション101',
            '商品のお届けについて',
            '商品の配送について教えてください。',
            '2026-12-29 10:00:00',
        ], $rows[2]);

        // 性別の文字列変換と建物名の空欄を確認
        $this->assertSame('女性', $rows[1][2]);
        $this->assertSame('', $rows[1][6]);
    }

    public function test_filtered_contacts_can_be_exported(): void
    {
        $filters = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $this->category1->id,
            'date' => '2026-12-29',
        ];

        $response = $this->actingAs($this->user)
            ->get(
                '/contacts/export?' . http_build_query($filters)
            );

        $response->assertStatus(200);

        $rows = $this->parseCsv(
            $response->streamedContent()
        );

        // ヘッダー1行と検索結果1行
        $this->assertCount(2, $rows);

        $this->assertSame(
            (string) $this->contact1->id,
            $rows[1][0]
        );

        $this->assertSame('山田 太郎', $rows[1][1]);
    }

    public function test_export_without_matching_contacts_contains_only_header(): void
    {
        $response = $this->actingAs($this->user)
            ->get('/contacts/export?keyword=not-found-99999');

        $response->assertStatus(200);

        $rows = $this->parseCsv(
            $response->streamedContent()
        );

        // 検索結果0件の場合はヘッダーのみ
        $this->assertCount(1, $rows);
        $this->assertSame('ID', $rows[0][0]);
    }

    public function test_export_is_not_limited_by_pagination(): void
    {
        // 男性のお問い合わせを8件追加
        Contact::factory()->count(8)->create([
            'category_id' => $this->category1->id,
            'gender' => 1,
        ]);

        $response = $this->actingAs($this->user)
            ->get('/contacts/export?gender=1&page=2');

        $response->assertStatus(200);

        $rows = $this->parseCsv(
            $response->streamedContent()
        );

        // 男性9件とヘッダー1行
        $this->assertCount(10, $rows);

        foreach (array_slice($rows, 1) as $row) {
            $this->assertSame('男性', $row[2]);
        }
    }

    public function test_invalid_export_filters_are_rejected(): void
    {
        $response = $this->actingAs($this->user)
            ->from('/admin')
            ->get('/contacts/export?gender=9&category_id=99999');

        $response->assertRedirect('/admin');

        $response->assertSessionHasErrors([
            'gender',
            'category_id',
        ]);

        // CSVがダウンロードされないこと
        $this->assertFalse(
            $response->headers->has('Content-Disposition')
        );
    }

    public function test_guest_cannot_export_contacts(): void
    {
        $response = $this->get('/contacts/export');

        $response->assertRedirect('/login');

        $this->assertFalse(
            $response->headers->has('Content-Disposition')
        );

        $this->assertGuest();
    }
}
