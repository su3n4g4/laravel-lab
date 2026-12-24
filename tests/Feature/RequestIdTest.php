<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

class RequestIdTest extends TestCase
{
    public function test_レスポンスごとに異なるrequest_idが付く(): void
    {
        $first = $this->getJson('/api/lab/config')->headers->get('X-Request-Id');
        $second = $this->getJson('/api/lab/config')->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($first));
        $this->assertNotSame($first, $second);
    }

    public function test_例外の応答にもrequest_idが付く(): void
    {
        $response = $this->getJson('/api/lab/exception?type=unhandled')->assertInternalServerError();

        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-Id')));
    }
}
