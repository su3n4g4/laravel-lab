<?php

namespace App\Lab\Lifetime;

use App\Lab\Concerns\HasInstanceId;

/**
 * instance() で登録する。コンテナは生成せず、渡されたものを返すだけ。
 */
class ExistingInstance
{
    use HasInstanceId;

    public function __construct()
    {
        $this->assignInstanceId();
    }
}
