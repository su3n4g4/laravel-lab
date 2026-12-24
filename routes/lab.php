<?php

use App\Http\Controllers\Lab\BindingController;
use App\Http\Controllers\Lab\ConfigController;
use App\Http\Controllers\Lab\DiController;
use App\Http\Controllers\Lab\ExceptionController;
use App\Http\Controllers\Lab\FacadeController;
use App\Http\Controllers\Lab\LifetimeController;
use App\Http\Controllers\Lab\MiddlewareController;
use App\Lab\Http\Middleware\InnerMiddleware;
use App\Lab\Http\Middleware\OuterMiddleware;
use Illuminate\Support\Facades\Route;

/*
 * 実験用ルート。LabServiceProviderが /api/lab の下に登録する。
 * local / testing以外の環境では、ルート自体が存在しない。
 */
Route::get('/config', ConfigController::class);
Route::get('/di', DiController::class);
Route::get('/binding', BindingController::class);
Route::get('/lifetime', LifetimeController::class);
Route::get('/facade', FacadeController::class);
Route::get('/middleware', MiddlewareController::class)->middleware([OuterMiddleware::class, InnerMiddleware::class]);
Route::get('/exception', ExceptionController::class);
