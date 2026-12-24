<?php

namespace App\Lab;

use Illuminate\Support\Facades\Log;

/**
 * Service Providerのregister / bootが呼ばれた順序を、メモリ上に記録する。
 */
class BootTimeline
{
    /** @var list<array{provider: string, method: string, app_booted: bool}> */
    private array $entries = [];

    public function record(string $provider, string $method): void
    {
        $this->entries[] = [
            'provider' => class_basename($provider),
            'method' => $method,
            'app_booted' => app()->isBooted(),
        ];

        if (config('lab.log_boot')) {
            Log::debug('Service Providerを実行', ['provider' => $provider, 'method' => $method]);
        }
    }

    public function entries(): array
    {
        return $this->entries;
    }
}
