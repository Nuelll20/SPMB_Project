<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PameranSeeder extends Seeder
{
    /**
     * Seed akun demo (Admin, Kepala Sekolah, Orang Tua) dan batch aktif secara idempoten.
     */
    public function run(): void
    {
        $this->seedStaffAccount(
            nama: 'Kepala Sekolah Kanisius',
            jabatan: 'kepsek',
            email: env('DEMO_KEPSEK_EMAIL', 'kepsek@ekanisius.sch.id'),
            password: env('DEMO_KEPSEK_PASSWORD', 'Kepsek123!'),
            role: 'kepsek'
        );

        $this->seedStaffAccount(
            nama: 'Admin SPMB Kanisius',
            jabatan: 'admin',
            email: env('DEMO_ADMIN_EMAIL', 'admin@ekanisius.sch.id'),
            password: env('DEMO_ADMIN_PASSWORD', 'Admin123!'),
            role: 'admin'
        );

        $this->seedDemoParent();
        $this->seedActiveBatch();
    }

    private function seedStaffAccount(
        string $nama,
        string $jabatan,
        string $email,
        string $password,
        string $role
    ): void {
        if (! Schema::hasTable('user')) {
            return;
        }

        $exists = DB::table('user')
            ->where('email', $email)
            ->exists();

        if ($exists) {
            return;
        }

        $stafId = null;

        if (Schema::hasTable('staf_spmb')) {
            $stafId = DB::table('staf_spmb')->insertGetId([
                'nama' => $nama,
                'jabatan' => $jabatan,
            ]);
        }

        DB::table('user')->insert([
            'uid_user' => $stafId ?? 0,
            'email' => $email,
            'hash_password' => Hash::make($password),
            'role' => $role,
            'create_at' => now()->toDateString(),
        ]);
    }

    private function seedDemoParent(): void
    {
        $email = env('DEMO_ORTU_EMAIL', 'ortu@ekanisius.sch.id');
        $password = env('DEMO_ORTU_PASSWORD', 'Ortu123!');

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => 'Budi Santoso (Demo)',
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        if (! Schema::hasTable('orang_tua')) {
            return;
        }

        $profil = DB::table('orang_tua')
            ->where('user_id', $user->id)
            ->first();

        if (! $profil) {
            DB::table('orang_tua')->insert([
                'user_id' => $user->id,
                'nama' => 'Budi Santoso (Demo)',
                'no_telp' => '081234567890',
                'alamat' => 'Jl. Pendidikan No. 10, Yogyakarta',
                'gaji' => 7500000,
                'pendidikan' => 'S1',
                'unit_sekolah' => 'SD Kanisius',
                'jumlah_anak' => 2,
            ]);
        } elseif ((float) $profil->gaji === 6500000.0) {
            DB::table('orang_tua')
                ->where('uid', $profil->uid)
                ->update(['gaji' => 7500000]);
        }
    }

    private function seedActiveBatch(): void
    {
        if (! Schema::hasTable('batch_pendaftaran')) {
            return;
        }

        if (DB::table('batch_pendaftaran')->count() > 0) {
            return;
        }

        DB::table('batch_pendaftaran')->insert([
            'cabang' => 'Cabang Global',
            'nama_batch' => 'Gelombang 1 - TA 2026/2027',
            'tanggal_buka' => now()->subDays(7)->toDateString(),
            'tanggal_tutup' => now()->addMonths(3)->toDateString(),
            'kuota' => 100,
            'is_active' => 1,
            'created_at' => now()->toDateString(),
            'dibuat_oleh' => env('DEMO_ADMIN_EMAIL', 'admin@ekanisius.sch.id'),
        ]);
    }
}
