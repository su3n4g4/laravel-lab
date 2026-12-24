<?php

namespace App\Lab\Greeters;

use App\Lab\Contracts\Greeter;

class JapaneseGreeter implements Greeter
{
    public function greet(string $name): string
    {
        return "こんにちは、{$name}さん";
    }
}
