<?php

namespace App\Lab\Facades;

use App\Lab\Lifetime\SingletonService;
use Illuminate\Support\Facades\Facade;

/**
 * singletonを指すFacade。DIで受け取るものと同じインスタンスになる。
 *
 * @see SingletonService
 */
class SingletonServiceFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SingletonService::class;
    }
}
