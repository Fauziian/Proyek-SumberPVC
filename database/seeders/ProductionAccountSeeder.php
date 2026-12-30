<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Membuat satu akun untuk tiap role tanpa data contoh.
 * Akun yang sudah ada dibiarkan, sehingga aman dijalankan ulang.
 *
 * php artisan db:seed --class=ProductionAccountSeeder --force --env=production
 */
class ProductionAccountSeeder extends Seeder
{
    private const NAMES = [
        'admin' => 'Administrator',
        'hr' => 'HR / Keuangan',
        'warehouse' => 'Staf Gudang',
        'warehouse_head' => 'Kepala Gudang',
        'leadership' => 'Pimpinan',
    ];

    public function run(): void
    {
        $existing = User::whereIn('username', array_keys(self::NAMES))->pluck('username')->all();
        $missing = array_diff_key(self::NAMES, array_flip($existing));

        // Periksa semua kata sandi dahulu agar akun tidak terbuat sebagian.
        foreach (array_keys($missing) as $role) {
            if (strlen((string) config("seeder.passwords.{$role}")) < 12) {
                throw new RuntimeException('Isi SEED_'.strtoupper($role).'_PASSWORD dengan minimal 12 karakter.');
            }
        }

        DB::transaction(function () use ($missing) {
            foreach ($missing as $role => $name) {
                User::create([
                    'nama' => $name,
                    'username' => $role,
                    'password' => config("seeder.passwords.{$role}"),
                    'role' => $role,
                    'is_active' => true,
                ]);
            }
        });

        foreach (array_keys(self::NAMES) as $role) {
            $this->command?->info($role.': '.(isset($missing[$role]) ? 'dibuat' : 'sudah ada, dilewati'));
        }
    }
}
