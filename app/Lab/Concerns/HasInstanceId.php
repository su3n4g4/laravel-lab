<?php

namespace App\Lab\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 生成されたインスタンスを見分けるためのUUIDを付ける。
 *
 * コンストラクタから呼ぶため、UUIDの発行とログは必ず「newされた回数」と一致する。
 */
trait HasInstanceId
{
    public readonly string $uuid;

    private function assignInstanceId(): void
    {
        $this->uuid = (string) Str::uuid();

        if (app()->isBooted() || config('lab.log_boot')) {
            Log::debug('インスタンスを生成', ['class' => static::class, 'uuid' => $this->uuid]);
        }
    }
}
