<?php

namespace App\Lab\Http\Middleware;

use App\Lab\MiddlewareTrace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InnerMiddleware
{
    public function __construct(private readonly MiddlewareTrace $trace) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->trace->add('inner: 前処理');

        // $nextを呼ばなければ、これより内側(Controllerを含む)は実行されない。
        if ($request->boolean('stop')) {
            $this->trace->add('inner: 中断');

            return response()->json(['message' => 'InnerMiddlewareで中断'], 403);
        }

        $response = $next($request);

        $this->trace->add('inner: 後処理');

        return $response;
    }
}
