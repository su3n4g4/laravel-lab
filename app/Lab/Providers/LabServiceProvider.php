<?php

namespace App\Lab\Providers;

use App\Lab\BootTimeline;
use App\Lab\Contracts\Greeter;
use App\Lab\Greeters\EnglishGreeter;
use App\Lab\Greeters\JapaneseGreeter;
use App\Lab\Lifetime\ExistingInstance;
use App\Lab\Lifetime\ScopedService;
use App\Lab\Lifetime\SingletonService;
use App\Lab\Lifetime\TransientService;
use App\Lab\MiddlewareTrace;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * 実験機能をまとめて登録する。AppServiceProviderがlocal / testing環境でだけ読み込む。
 */
class LabServiceProvider extends ServiceProvider
{
    /**
     * registerではコンテナへの登録だけを行う。
     * この時点では、他のProviderの登録が終わっているとは限らない。
     */
    public function register(): void
    {
        $this->app->instance(BootTimeline::class, new BootTimeline);
        $this->app->make(BootTimeline::class)->record(self::class, 'register');

        // Applicationインスタンスを見分けるためのID。
        $this->app->instance('lab.application_uuid', (string) Str::uuid());

        $this->app->bind(TransientService::class);
        $this->app->singleton(SingletonService::class);
        $this->app->scoped(ScopedService::class);
        $this->app->instance(ExistingInstance::class, new ExistingInstance);

        $this->app->bind(Greeter::class, fn () => match (config('lab.greeter')) {
            'en' => new EnglishGreeter,
            default => new JapaneseGreeter,
        });

        $this->app->scoped(MiddlewareTrace::class);

        $this->app->register(LateServiceProvider::class);
    }

    /**
     * bootは、すべてのProviderのregisterが終わった後に呼ばれる。
     */
    public function boot(): void
    {
        $this->app->make(BootTimeline::class)->record(self::class, 'boot');

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('api/lab')->group(base_path('routes/lab.php'));
        }
    }
}
