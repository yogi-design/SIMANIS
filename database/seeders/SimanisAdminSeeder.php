<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SimanisAdminSeeder extends Seeder
{
    /**
     * Jalankan seeder akun awal administrator SIMANIS.
     */
    public function run(): void
    {
        $username = env('SIMANIS_ADMIN_USERNAME');
        $password = env('SIMANIS_ADMIN_PASSWORD');

        // 1. Verifikasi ketersediaan environment variable
        if (empty($username) || empty($password)) {
            $this->command->error('Gagal menjalankan seeder: Environment variable SIMANIS_ADMIN_USERNAME atau SIMANIS_ADMIN_PASSWORD belum dikonfigurasi di file .env.');
            $this->command->line('');
            $this->command->warn('Silakan tambahkan konfigurasi berikut ke file .env Anda:');
            $this->command->line('SIMANIS_ADMIN_USERNAME=admin');
            $this->command->line('SIMANIS_ADMIN_PASSWORD=kata_sandi_rahasia_anda');
            $this->command->line('');
            return;
        }

        // 2. Cari role SUPERADMIN yang sudah ada di database
        $role = Role::where('role_code', Role::SUPERADMIN)->first();

        if (! $role) {
            $this->command->error('Gagal: Role SUPERADMIN tidak ditemukan di tabel roles database existing.');
            return;
        }

        // 3. Buat atau perbarui akun pengguna tanpa duplikasi
        $user = User::updateOrCreate(
            ['username' => $username],
            [
                'role_id' => $role->id,
                'password' => Hash::make($password),
                'status' => 'ACTIVE',
                'employee_id' => null, // Dibiarkan nullable sesuai skema existing
            ]
        );

        $this->command->info("Akun Administrator SIMANIS berhasil dikonfigurasi:");
        $this->command->line(" • Username : {$user->username}");
        $this->command->line(" • Role     : {$role->role_name} ({$role->role_code})");
        $this->command->line(" • Status   : {$user->status}");
        $this->command->line(" • Password : [TERENKRIPSI HASH]");
    }
}
