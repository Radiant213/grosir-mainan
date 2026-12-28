<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetUsersToAdmins extends Command
{
    protected $signature = 'app:reset-users-to-admins
        {--force : Jalankan tanpa konfirmasi interaktif}
        {--remove-default-admin : Hapus juga admin@grosir.radiantcode.web.id jika sudah tidak dibutuhkan}';

    protected $description = 'Hapus user dummy tanpa transaksi real dan pastikan akun admin whitelist terdaftar dengan role admin.';

    private const DUMMY_EMAILS = [
        'budi@example.com',
        'siti@example.com',
        'reza@example.com',
        'dewi@example.com',
        'dimas@example.com',
        'cms@radiantcode.web.id',
        'editor@radiantstudio.com',
        'admin@radiantcode.web.id',
    ];

    private const DEFAULT_ADMIN_EMAIL = 'admin@grosir.radiantcode.web.id';

    private const WHITELIST_ADMIN_PROFILES = [
        'roy.kamto@gmail.com' => 'Roy Kamto',
        'antigravityradiant01@gmail.com' => 'Admin Radiant',
        'portnoy.roy7@gmail.com' => 'Roy Portnoy',
    ];

    public function handle(): int
    {
        if (! $this->option('force')) {
            $ok = $this->confirm(
                'Hapus akun dummy seeder yang tidak punya transaksi real dan pastikan 3 akun admin whitelist aktif?',
                false
            );

            if (! $ok) {
                $this->info('Dibatalkan.');
                return self::SUCCESS;
            }
        }

        $deleted = [];
        $skippedWithOrders = [];
        $ensuredAdmins = [];

        DB::transaction(function () use (&$deleted, &$skippedWithOrders, &$ensuredAdmins): void {
            // Remove seeded demo order if still present so dummy user cleanup stays clean
            Order::where('order_number', 'ORD-DEMO-001')->delete();

            $emailsToClean = self::DUMMY_EMAILS;
            if ($this->option('remove-default-admin')) {
                $emailsToClean[] = self::DEFAULT_ADMIN_EMAIL;
            }

            foreach ($emailsToClean as $email) {
                $user = User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
                if (! $user) {
                    continue;
                }

                // Never delete whitelisted admins
                if (array_key_exists(strtolower($user->email), self::WHITELIST_ADMIN_PROFILES)) {
                    continue;
                }

                if ($user->orders()->exists()) {
                    $skippedWithOrders[] = $user->email;
                    continue;
                }

                $user->tokens()->delete();
                $user->delete();
                $deleted[] = $email;
            }

            foreach (self::WHITELIST_ADMIN_PROFILES as $email => $name) {
                $existing = User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

                if ($existing) {
                    $existing->update([
                        'name' => $existing->name ?: $name,
                        'role' => 'admin',
                        'email_verified_at' => $existing->email_verified_at ?? now(),
                    ]);
                    $ensuredAdmins[] = "{$email} (updated -> admin)";
                } else {
                    User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make(Str::random(40)),
                        'role' => 'admin',
                        'email_verified_at' => now(),
                    ]);
                    $ensuredAdmins[] = "{$email} (created -> admin, random password)";
                }
            }
        });

        $this->info('Cleanup user selesai.');
        $this->line('Dihapus: ' . (empty($deleted) ? 'tidak ada' : implode(', ', $deleted)));
        if (! empty($skippedWithOrders)) {
            $this->warn('Dilewati (punya transaksi real): ' . implode(', ', $skippedWithOrders));
        }
        $this->line('Admin whitelist aktif: ' . implode(' | ', $ensuredAdmins));

        $this->table(
            ['Email', 'Nama', 'Role', 'Terverifikasi'],
            User::orderBy('id')->get(['email', 'name', 'role', 'email_verified_at'])->map(fn (User $u) => [
                $u->email,
                $u->name,
                $u->role,
                $u->email_verified_at ? 'Ya' : 'Tidak',
            ])->all()
        );

        return self::SUCCESS;
    }
}
