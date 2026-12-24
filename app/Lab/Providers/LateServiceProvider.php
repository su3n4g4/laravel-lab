<?php

namespace App\Lab\Providers;

use App\Lab\BootTimeline;
use Illuminate\Support\ServiceProvider;

/**
 * registerとbootの順序を比べるための、2つ目のProvider。
 */
class LateServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(BootTimeline::class)->record(self::class, 'register');
    }

    /**
     * bootの引数はコンテナが解決する(Application::bootProvider)。
     */
    public function boot(BootTimeline $timeline): void
    {
        $timeline->record(self::class, 'boot');
    }
}
