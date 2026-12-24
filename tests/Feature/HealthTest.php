<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

/**
 * 接続をモックし、応答の組み立てだけを確認する。実際の接続はIntegrationで確認する。
 */
class HealthTest extends TestCase
{
    public function test_すべて接続できれば200を返す(): void
    {
        DB::shouldReceive('select')->once()->andReturn([]);
        Redis::shouldReceive('connection->ping')->once()->andReturn(true);

        $this->getJson('/api/health')->assertOk()->assertExactJson([
            'status' => 'ok',
            'services' => ['laravel' => 'ok', 'mysql' => 'ok', 'redis' => 'ok'],
        ]);
    }

    public function test_mysqlに接続できなければ503を返す(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new RuntimeException('secret-host'));
        Redis::shouldReceive('connection->ping')->once()->andReturn(true);

        $this->getJson('/api/health')
            ->assertServiceUnavailable()
            ->assertJsonPath('services.mysql', 'error')
            ->assertJsonPath('services.redis', 'ok')
            ->assertDontSee('secret-host');
    }

    public function test_redisに接続できなければ503を返す(): void
    {
        DB::shouldReceive('select')->once()->andReturn([]);
        Redis::shouldReceive('connection->ping')->once()->andThrow(new RuntimeException('secret-host'));

        $this->getJson('/api/health')
            ->assertServiceUnavailable()
            ->assertJsonPath('services.mysql', 'ok')
            ->assertJsonPath('services.redis', 'error')
            ->assertDontSee('secret-host');
    }
}
