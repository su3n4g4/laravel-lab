<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::controller(ProductController::class)
    ->prefix('products')
    ->name('products.')
    // 数値以外のIDはルートに一致させない。MySQLは '1abc' を1とみなして比較するため。
    ->whereNumber('product')
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{product}', 'show')->name('show');

        // 認証を実装するまでは、対象外の環境に更新系のルートを登録しない。
        // Phase 4で、この条件を認証・認可に置き換える。
        if (app()->environment('local', 'testing')) {
            Route::post('/', 'store')->name('store');
            Route::patch('/{product}', 'update')->name('update');
            Route::delete('/{product}', 'destroy')->name('destroy');
        }
    });
