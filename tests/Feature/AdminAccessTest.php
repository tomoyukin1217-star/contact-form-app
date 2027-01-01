<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_admin_page(): void
    {
        // テスト用ユーザーを作成
        $user = User::factory()->create();

        // ログインした状態で管理画面にアクセス
        $response = $this->actingAs($user)
            ->get('/admin');

        // 正常に表示されることを確認
        $response->assertStatus(200);

        // 正しいビューが使用されていることを確認
        $response->assertViewIs('admin.index');

        // ログイン状態を確認
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_is_redirected_to_login_page(): void
    {
        // 未ログイン状態で管理画面にアクセス
        $response = $this->get('/admin');

        // ログインページへのリダイレクトを確認
        $response->assertRedirect('/login');

        // 未ログイン状態であることを確認
        $this->assertGuest();
    }
}
