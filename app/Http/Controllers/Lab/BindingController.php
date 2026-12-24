<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\Contracts\Greeter;
use App\Lab\Contracts\UnboundContract;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;

class BindingController extends Controller
{
    public function __invoke(Greeter $greeter): JsonResponse
    {
        return response()->json([
            'interface' => Greeter::class,
            'setting' => config('lab.greeter'),
            'resolved_class' => $greeter::class,
            'result' => $greeter->greet('Laravel'),
            'unbound_interface' => $this->unbound(),
        ]);
    }

    private function unbound(): array
    {
        try {
            app()->make(UnboundContract::class);
        } catch (BindingResolutionException $e) {
            return ['exception' => $e::class, 'message' => $e->getMessage()];
        }

        return [];
    }
}
