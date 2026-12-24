<?php

namespace App\Lab\Di;

use App\Lab\Concerns\HasInstanceId;

class LevelTwo
{
    use HasInstanceId;

    public function __construct(public readonly LevelThree $levelThree)
    {
        $this->assignInstanceId();
    }
}
