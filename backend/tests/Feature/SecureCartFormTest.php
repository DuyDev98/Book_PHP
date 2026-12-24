<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecureCartFormTest extends TestCase
{
    public function test_cart_add_form_uses_https_when_request_arrives_from_https_proxy(): void
    {
        $response = $this->withServerVariables([
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'REMOTE_ADDR' => '10.0.0.1',
        ])->get('/books');

        $response->assertOk()
            ->assertSee('action="https://', false)
            ->assertSee('/cart/add"', false)
            ->assertDontSee('action="http://', false);
    }
}
