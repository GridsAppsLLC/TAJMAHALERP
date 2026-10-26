<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class KeepAliveTest extends TestCase
{
    public function test_keep_alive_refreshes_the_api_token_cookie()
    {
        $user = new User(['statut' => 1]);
        $user->id = 1;

        $response = $this->actingAs($user)->get('/keep-alive');

        $response->assertStatus(204);
        $response->assertCookie('laravel_token');
    }

    public function test_keep_alive_rejects_guests()
    {
        $this->getJson('/keep-alive')->assertStatus(401);
    }
}
