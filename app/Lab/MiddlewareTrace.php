<?php

namespace App\Lab;

use Illuminate\Support\Facades\Log;

/**
 * 実際に通過した処理を順に記録する。
 */
class MiddlewareTrace
{
    /** @var list<string> */
    private array $steps = [];

    public function add(string $step): void
    {
        $this->steps[] = $step;

        Log::debug('Middlewareの実験', ['step' => $step]);
    }

    public function steps(): array
    {
        return $this->steps;
    }
}
