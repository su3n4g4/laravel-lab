<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\Facades\SingletonServiceFacade;
use App\Lab\Facades\TransientServiceFacade;
use App\Lab\Lifetime\SingletonService;
use App\Lab\Lifetime\TransientService;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;

class FacadeController extends Controller
{
    public function __invoke(
        SingletonService $singleton,
        TransientService $transient,
        Repository $config,
    ): JsonResponse {
        return response()->json([
            'singleton' => [
                'di' => $singleton->uuid,
                'facade_first' => SingletonServiceFacade::getFacadeRoot()->uuid,
                'facade_second' => SingletonServiceFacade::getFacadeRoot()->uuid,
            ],
            'bind' => [
                'di' => $transient->uuid,
                'make' => app(TransientService::class)->uuid,
                'facade_first' => TransientServiceFacade::getFacadeRoot()->uuid,
                'facade_second' => TransientServiceFacade::getFacadeRoot()->uuid,
            ],
            'laravel_config' => [
                'facade_root_class' => Config::getFacadeRoot()::class,
                'same_instance_as_di' => Config::getFacadeRoot() === $config,
            ],
        ]);
    }
}
