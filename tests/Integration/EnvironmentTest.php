<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 実際のMySQLとRedisに接続する。テスト専用のDB・DB番号だけを使う。
 */
class EnvironmentTest extends TestCase
{
    public function test_ヘルスチェックが実際の接続で200を返す(): void
    {
        $this->getJson('/api/health')->assertOk();
    }

    public function test_テスト専用のデータベースに接続する(): void
    {
        $row = DB::selectOne('select database() as name, version() as version');

        $this->assertSame('laravel_lab_test', $row->name);
        $this->assertStringStartsWith('8.4.', $row->version);
    }

    public function test_cacheとlockは別々の保存先に書かれる(): void
    {
        $key = 'verify-'.Str::uuid();
        $cache = Cache::store('redis');

        $cache->put($key, 'value', 30);
        $lock = $cache->lock($key.'-lock', 30);
        $this->assertTrue($lock->get());

        $this->assertSame(1, Redis::connection('cache')->exists($key));
        $this->assertSame(0, Redis::connection('lock')->exists($key));
        $this->assertSame(1, Redis::connection('lock')->exists($key.'-lock'));
        $this->assertSame(0, Redis::connection('cache')->exists($key.'-lock'));

        $lock->release();
        $cache->forget($key);
    }

    public function test_queueは専用の保存先に書かれる(): void
    {
        $name = 'verify-'.Str::uuid();

        Queue::connection('redis')->pushRaw('{}', $name);

        $this->assertSame(1, Redis::connection('queue')->exists('queues:'.$name));
        $this->assertSame(0, Redis::connection('default')->exists('queues:'.$name));

        Redis::connection('queue')->del('queues:'.$name, 'queues:'.$name.':notify');
    }

    public function test_redisのdb番号とプレフィックスが用途ごとに異なる(): void
    {
        $connections = collect(['default', 'cache', 'session', 'queue', 'lock'])
            ->map(fn (string $name) => config("database.redis.$name"));

        $this->assertCount(5, $connections->pluck('database')->unique());
        $this->assertCount(5, $connections->pluck('prefix')->unique());
    }
}
