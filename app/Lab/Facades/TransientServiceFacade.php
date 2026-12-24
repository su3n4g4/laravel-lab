<?php

namespace App\Lab\Facades;

use App\Lab\Lifetime\TransientService;
use Illuminate\Support\Facades\Facade;

/**
 * bindを指すFacade。Facadeが最初の解決結果を覚えるため、DIとは結果が変わる。
 *
 * @see TransientService
 */
class TransientServiceFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TransientService::class;
    }
}
