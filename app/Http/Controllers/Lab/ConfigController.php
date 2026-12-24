<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Lab\BootTimeline;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    /**
     * 設定キャッシュがあると.envが読まれず、config以外で呼んだenv()はnullになる。
     * それを見せるため、ここではあえてenv()を直接呼ぶ。
     */
    public function __invoke(BootTimeline $timeline): JsonResponse
    {
        return response()->json([
            'config_cached' => app()->configurationIsCached(),
            'app_name' => [
                'env()' => env('APP_NAME'),
                'config()' => config('app.name'),
            ],
            'environment' => app()->environment(),
            'provider_timeline' => $timeline->entries(),
        ]);
    }
}
