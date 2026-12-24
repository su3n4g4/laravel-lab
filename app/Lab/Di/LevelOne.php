<?php

namespace App\Lab\Di;

use App\Lab\Concerns\HasInstanceId;

/**
 * LevelOne → LevelTwo → LevelThree の順に依存する。どれも登録していない。
 */
class LevelOne
{
    use HasInstanceId;

    public function __construct(public readonly LevelTwo $levelTwo)
    {
        $this->assignInstanceId();
    }

    /**
     * Container::call() によるメソッドインジェクションの対象。
     */
    public function describe(LevelThree $injected, string $label): array
    {
        return [
            'label' => $label,
            'injected' => $injected->uuid,
        ];
    }
}
