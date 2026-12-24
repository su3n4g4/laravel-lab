<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\Contracts\UnboundContract;
use App\Lab\Exceptions\SelfRenderingException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ExceptionController extends Controller
{
    /**
     * ?type= で指定した例外を、意図的に発生させる。
     */
    public function __invoke(Request $request): JsonResponse
    {
        return match ($request->query('type')) {
            'unhandled' => throw new RuntimeException('捕捉されない例外'),
            'http' => abort(404, 'abort()による例外'),
            'self-rendering' => throw new SelfRenderingException('自分で応答を作る例外'),
            'binding' => app(UnboundContract::class),
            'reported' => $this->reportAndContinue(),
            default => response()->json([
                'types' => ['unhandled', 'http', 'self-rendering', 'binding', 'reported'],
            ]),
        };
    }

    private function reportAndContinue(): JsonResponse
    {
        try {
            throw new RuntimeException('捕捉して記録だけする例外');
        } catch (RuntimeException $e) {
            report($e);
        }

        return response()->json(['message' => '処理を継続した']);
    }
}
