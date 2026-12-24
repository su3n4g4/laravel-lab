<?php

namespace App\Lab\Lifetime;

use App\Lab\Concerns\HasInstanceId;

/**
 * singleton() で登録する。最初の解決で生成され、Applicationが保持する。
 */
class SingletonService
{
    use HasInstanceId;

    public function __construct()
    {
        $this->assignInstanceId();
    }
}
