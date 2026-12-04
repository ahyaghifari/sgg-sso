<?php

namespace Syifa\KeycloakSso\Support;

use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Sinkronkan role Keycloak (resource_access.<client>.roles) ke sistem role
 * lokal aplikasi — tiap login, baik user baru maupun yang sudah ada, supaya
 * ikut ter-update kalau role di Keycloak berubah belakangan.
 *
 * Opt-in lewat config('keycloak-sso.roles.sync') — default false, karena
 * tidak semua sistem pakai spatie/laravel-permission atau mau role-nya
 * dikendalikan dari Keycloak. Package ini TIDAK mensyaratkan
 * spatie/laravel-permission sebagai dependency — cuma dipakai kalau model
 * user punya method syncRoles() (trait HasRoles Spatie).
 */
class RoleSync
{
    /** @param array<int, string> $roles nama role dari claim resource_access Keycloak */
    public function sync(Model $user, array $roles): void
    {
        $config = config('keycloak-sso.roles');

        if (! ($config['sync'] ?? false)) {
            return;
        }

        // Model tidak pakai trait HasRoles (spatie/laravel-permission) — tidak ada yang bisa
        // disinkronkan. Diam-diam skip, bukan error, supaya package tetap jalan di sistem yang
        // tidak pakai Spatie sama sekali.
        if (! method_exists($user, 'syncRoles')) {
            return;
        }

        // 'map': nama role Keycloak -> nama role lokal, buat sistem yang penamaan role-nya
        // beda dari Keycloak. Kosong = pakai nama Keycloak apa adanya.
        $map = $config['map'] ?? [];
        $localRoles = collect($roles)
            ->map(fn (string $role) => $map[$role] ?? $role)
            ->unique()
            ->values()
            ->all();

        try {
            // Role yang namanya belum ada di tabel roles lokal akan ditolak Spatie
            // (RoleDoesNotExist) — sengaja TIDAK auto-create di sini (role tetap dikelola &
            // didaftarkan lokal, Keycloak cuma menentukan KEANGGOTAAN-nya). Ditangkap supaya
            // kesalahan konfigurasi role tidak sampai menggagalkan login.
            $user->syncRoles($localRoles);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
