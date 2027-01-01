<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    public function test_database_connection_is_safe(): void
    {
        // テスト環境であることを確認
        $this->assertSame('testing', app()->environment());

        // データベースの設定値を確認
        $this->assertSame(
            'testing',
            DB::connection()->getDatabaseName()
        );

        // 実際のデータベース接続先を確認
        $this->assertSame(
            'testing',
            DB::selectOne('SELECT DATABASE() AS db')->db
        );
    }
}