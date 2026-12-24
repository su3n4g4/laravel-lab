<?php

namespace App\Lab\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * 自分でレスポンスとログの追加情報を決める例外。
 */
class SelfRenderingException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'rendered_by' => self::class], 409);
    }

    public function context(): array
    {
        return ['lab' => '例外クラスが付けた情報'];
    }
}
