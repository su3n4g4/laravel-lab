<?php

namespace App\Lab\Di;

/**
 * 型から値を決められない引数を持つため、自動解決に失敗する。
 */
class RequiresPrimitive
{
    public function __construct(public readonly string $apiKey) {}
}
