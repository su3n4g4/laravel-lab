<?php

namespace App\Lab\Greeters;

use App\Lab\Contracts\Greeter;

class EnglishGreeter implements Greeter
{
    public function greet(string $name): string
    {
        return "Hello, {$name}";
    }
}
