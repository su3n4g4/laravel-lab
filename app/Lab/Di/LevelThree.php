<?php

namespace App\Lab\Di;

use App\Lab\Concerns\HasInstanceId;

/**
 * 依存関係の末端。どこにも登録していない具体クラス。
 */
class LevelThree
{
    use HasInstanceId;

    public function __construct()
    {
        $this->assignInstanceId();
    }
}
