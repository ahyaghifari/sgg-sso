<?php

namespace Syifa\KeycloakSso\Support;

use Illuminate\Support\Facades\Http;

/** Kirim notifikasi ke HRIS dan tukar tiket login. Memakai config 'hris_directory' (base_url + token). */
class HrisNotifier
{
    /**
     * Kegagalan hanya dilaporkan (report), tidak melempar: notifikasi tidak boleh menggagalkan proses utama.
     *
     * @param  string|array<int, string>  $nip
     * @param  string  $url  path lokal ('/tiket/81') atau URL penuh aplikasi ini
     * @return array{sent: array, not_found: array}|null  null = tidak terkirim
     */
    public function send(string|array $nip, string $title, string $body, string $url, ?string $ref = null): ?array
    {
        return $this->post('notifikasi', ['nip' => $nip, 'title' => $title, 'body' => $body, 'url' => url($url), 'ref' => $ref]);
    }

    /** @return array{nip: string, name: string, email: ?string, url: string}|null */
    public function redeem(string $ticket): ?array
    {
        return $this->post('tiket', ['tiket' => $ticket]);
    }

    private function post(string $endpoint, array $payload): ?array
    {
        $config = config('keycloak-sso.hris_directory');

        if (blank($config['base_url'] ?? null)) {
            return null;
        }

        try {
            return Http::withToken($config['token'] ?? '')
                ->acceptJson()
                ->timeout(5)
                ->post(rtrim($config['base_url'], '/') . "/api/integrasi/{$endpoint}", $payload)
                ->throw()
                ->json('data');
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
