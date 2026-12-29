<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_assets_use_https_behind_a_local_or_private_proxy(): void
    {
        foreach (['127.0.0.1', '10.0.0.5'] as $proxy) {
            $this->withServerVariables(['REMOTE_ADDR' => $proxy])
                ->get('/', ['X-Forwarded-Proto' => 'https'])
                ->assertOk()
                ->assertSee('https://localhost', false);
        }
    }

    public function test_forwarded_headers_from_other_addresses_are_ignored(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->get('/', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertDontSee('https://localhost', false);
    }
}
