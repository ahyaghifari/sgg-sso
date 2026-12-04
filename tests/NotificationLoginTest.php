<?php

namespace Syifa\KeycloakSso\Tests;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Syifa\KeycloakSso\Tests\Fixtures\TestUser;

class NotificationLoginTest extends TestCase
{
    public function test_tiket_membuat_user_dan_login(): void
    {
        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('a', 32)),
            'keycloak-sso.hris_directory' => ['base_url' => 'https://hris.test', 'token' => 'x'],
            'keycloak-sso.user.model' => TestUser::class,
        ]);
        Http::fake([
            '*/api/integrasi/tiket' => Http::response(['data' => ['nip' => '123', 'name' => 'Budi', 'email' => null, 'url' => 'https://app.test/tiket/1']]),
            '*' => Http::response([], 404),
        ]);

        $this->get('/auth/keycloak/go?tiket=abc')->assertRedirect('https://app.test/tiket/1');

        $this->assertSame('123', Auth::user()->nip);
    }
}
