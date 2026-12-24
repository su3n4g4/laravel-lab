<?php

namespace App\Lab\Http\Middleware;

use App\Lab\Concerns\HasInstanceId;
use App\Lab\MiddlewareTrace;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class OuterMiddleware
{
    use HasInstanceId;

    public function __construct(private readonly MiddlewareTrace $trace)
    {
        $this->assignInstanceId();
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->trace->add('outer: 前処理');

        $response = $next($request);

        $this->trace->add('outer: 後処理');

        // 後処理まで含めた記録を返すため、最も外側でレスポンスに書き足す。
        if ($response instanceof JsonResponse) {
            $response->setData([
                ...$response->getData(true),
                'steps' => $this->trace->steps(),
                'outer_uuid' => $this->uuid,
            ]);
        }

        return $response;
    }

    /**
     * レスポンスの送信後に呼ばれる。ここでの記録はレスポンスには載らない。
     */
    public function terminate(Request $request, Response $response): void
    {
        Log::debug('Middlewareの実験', ['step' => 'outer: terminate', 'uuid' => $this->uuid]);
    }
}
