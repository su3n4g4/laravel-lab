<?php

use App\Http\Middleware\AssignRequestId;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 他のMiddlewareのログにもIDが付くよう、最も外側に置く。
        $middleware->prepend(AssignRequestId::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Route Model Bindingの失敗は、既定ではモデルのクラス名を本文に含む。内部の名前を出さない。
        $exceptions->render(function (NotFoundHttpException $e): ?JsonResponse {
            return $e->getPrevious() instanceof ModelNotFoundException
                ? response()->json(['message' => '対象のデータが見つかりません。'], 404)
                : null;
        });
    })->create();
