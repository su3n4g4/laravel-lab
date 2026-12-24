<?php

namespace Tests\Feature\Lab;

use Tests\TestCase;

class StatusTest extends TestCase
{
    public function test_指定したステータスを発生させる(): void
    {
        $this->getJson('/api/lab/status/401')->assertUnauthorized();
        $this->getJson('/api/lab/status/403')->assertForbidden();
        $this->getJson('/api/lab/status/500')->assertInternalServerError();
        $this->getJson('/api/lab/status/418')->assertNotFound();
    }

    public function test_上限を超えると429を返す(): void
    {
        foreach ([2, 1, 0] as $remaining) {
            $this->getJson('/api/lab/throttle')->assertOk()->assertHeader('X-RateLimit-Remaining', $remaining);
        }

        $this->getJson('/api/lab/throttle')->assertTooManyRequests()->assertHeader('Retry-After');
    }
}
