<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\MiddlewareTrace;
use Illuminate\Http\JsonResponse;

class MiddlewareController extends Controller
{
    /**
     * 通過順(steps)は、OuterMiddlewareが後処理でレスポンスに書き足す。
     */
    public function __invoke(MiddlewareTrace $trace): JsonResponse
    {
        $trace->add('controller');

        return response()->json(['message' => 'Controllerに到達']);
    }
}
