<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\Di\LevelOne;
use App\Lab\Di\RequiresPrimitive;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;
use ReflectionClass;

class DiController extends Controller
{
    public function __construct(private readonly LevelOne $viaConstructor) {}

    public function __invoke(LevelOne $viaMethod): JsonResponse
    {
        return response()->json([
            'registered_in_container' => app()->bound(LevelOne::class),
            'constructor_injection' => $this->chain($this->viaConstructor),
            'method_injection' => $this->chain($viaMethod),
            // コンテナを通さず、依存を自分で組み立てずに呼べるのはcall()が引数を解決するため。
            'container_call' => app()->call([$viaMethod, 'describe'], ['label' => '明示的に渡した値']),
            'constructor_parameters_by_reflection' => $this->constructorParameters(LevelOne::class),
            'unresolvable' => $this->resolutionError(RequiresPrimitive::class),
        ]);
    }

    private function chain(LevelOne $one): array
    {
        return [
            'level_one' => $one->uuid,
            'level_two' => $one->levelTwo->uuid,
            'level_three' => $one->levelTwo->levelThree->uuid,
        ];
    }

    /**
     * コンテナが依存を知る手がかりと同じ情報を、Reflectionで取り出す。
     */
    private function constructorParameters(string $class): array
    {
        $parameters = [];

        foreach ((new ReflectionClass($class))->getConstructor()->getParameters() as $parameter) {
            $parameters[$parameter->getName()] = (string) $parameter->getType();
        }

        return $parameters;
    }

    private function resolutionError(string $class): string
    {
        try {
            app()->make($class);
        } catch (BindingResolutionException $e) {
            return $e->getMessage();
        }

        return '解決できた';
    }
}
