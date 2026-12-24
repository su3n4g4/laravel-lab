<?php

namespace App\Lab\Lifetime;

use App\Lab\Concerns\HasInstanceId;

/**
 * scoped() で登録する。forgetScopedInstances() が呼ばれるまで共有される。
 */
class ScopedService
{
    use HasInstanceId;

    public function __construct()
    {
        $this->assignInstanceId();
    }
}
