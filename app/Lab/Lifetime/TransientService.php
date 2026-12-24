<?php

namespace App\Lab\Lifetime;

use App\Lab\Concerns\HasInstanceId;

/**
 * bind() で登録する。解決するたびに生成される。
 */
class TransientService
{
    use HasInstanceId;

    public function __construct()
    {
        $this->assignInstanceId();
    }
}
