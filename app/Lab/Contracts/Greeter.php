<?php

namespace App\Lab\Contracts;

/**
 * LabServiceProviderで実装をBindする。
 */
interface Greeter
{
    public function greet(string $name): string;
}
