<?php

namespace App\Providers;

use App\Lab\Providers\LabServiceProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 実験機能は、対象外の環境では登録自体をしない。
        if ($this->app->environment('local', 'testing')) {
            $this->app->register(LabServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
