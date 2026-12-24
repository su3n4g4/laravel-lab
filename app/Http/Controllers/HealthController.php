<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    /**
     * 応答できた時点でLaravelは起動しているため、laravelは常にokになる。
     */
    public function __invoke(): JsonResponse
    {
        $services = [
            'laravel' => 'ok',
            'mysql' => $this->mysql(),
            'redis' => $this->redis(),
        ];

        $healthy = ! in_array('error', $services, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'error',
            'services' => $services,
        ], $healthy ? 200 : 503);
    }

    private function mysql(): string
    {
        try {
            DB::select('select 1');

            return 'ok';
        } catch (Throwable $e) {
            return $this->failed('mysql', $e);
        }
    }

    private function redis(): string
    {
        try {
            Redis::connection()->ping();

            return 'ok';
        } catch (Throwable $e) {
            return $this->failed('redis', $e);
        }
    }

    /**
     * 接続先などの詳細はレスポンスに含めず、ログにだけ残す。
     */
    private function failed(string $service, Throwable $e): string
    {
        Log::error('ヘルスチェックで接続に失敗', [
            'service' => $service,
            'exception' => $e::class,
            'message' => $e->getMessage(),
        ]);

        return 'error';
    }
}
