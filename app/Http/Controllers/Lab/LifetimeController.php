<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\Lifetime\ExistingInstance;
use App\Lab\Lifetime\ScopedService;
use App\Lab\Lifetime\SingletonService;
use App\Lab\Lifetime\TransientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Context;

class LifetimeController extends Controller
{
    private const SERVICES = [
        'bind' => TransientService::class,
        'singleton' => SingletonService::class,
        'scoped' => ScopedService::class,
        'instance' => ExistingInstance::class,
    ];

    public function __invoke(): JsonResponse
    {
        $first = $this->resolveAll();
        $second = $this->resolveAll();

        // HTTPリクエスト中にLaravelがこれを呼ぶことはない。
        // Queue WorkerがJobの前に行う処理を、ここで再現している。
        app()->forgetScopedInstances();

        $afterForget = $this->resolveAll();

        $services = [];

        foreach (array_keys(self::SERVICES) as $name) {
            $services[$name] = [
                'first' => $first[$name],
                'second' => $second[$name],
                'after_forget_scoped' => $afterForget[$name],
                'same_in_request' => $first[$name] === $second[$name],
                'same_after_forget_scoped' => $second[$name] === $afterForget[$name],
            ];
        }

        return response()->json([
            'request_id' => Context::get('request_id'),
            'process_id' => getmypid(),
            'application_uuid' => app('lab.application_uuid'),
            'services' => $services,
        ]);
    }

    private function resolveAll(): array
    {
        return array_map(fn (string $class) => app($class)->uuid, self::SERVICES);
    }
}
