<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class StatusController extends Controller
{
    /**
     * Laravelが認証・認可の失敗に使う例外を、意図的に発生させる。
     * 本来の経路での401と403は、Phase 4で確認する。
     */
    public function __invoke(int $status): never
    {
        throw match ($status) {
            401 => new AuthenticationException,
            403 => new AuthorizationException,
            500 => new RuntimeException('意図的に発生させたエラー'),
        };
    }

    /**
     * 回数の制限はルートのthrottle Middlewareが行う。上限を超えるとここには到達しない。
     */
    public function throttled(): JsonResponse
    {
        return response()->json(['message' => '制限内']);
    }
}
