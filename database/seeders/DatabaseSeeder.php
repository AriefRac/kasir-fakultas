<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Enums\ShowcaseType;
use App\Enums\UserStatus;
use App\Models\Showcase;
use App\Models\ShowcaseOwner;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal instalasi: pemilik "Pengelola", showcase Rak Umum & Kulkas (PRD 9.1),
 * akun Admin dan Dosen pertama (PRD 4.3: akun Dosen pertama dibuat saat instalasi).
 *
 * Akun bawaan (password: "password", ganti setelah instalasi):
 *   admin / password  · Admin Pengelola
 *   dosen / password  · Dosen Pengawas
 *   kasir / password  · Kasir (hanya di data demo)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = ShowcaseOwner::manager();

        Showcase::query()->firstOrCreate(['code' => 'RAK-UMUM'], [
            'name' => 'Rak Umum',
            'type' => ShowcaseType::GeneralShelf,
            'location' => 'Gedung FST lt. 1',
            'owner_id' => $owner->id,
            'cold_fee' => 0,
            'status' => RecordStatus::Active,
        ]);
        Showcase::query()->firstOrCreate(['code' => 'KULKAS'], [
            'name' => 'Kulkas',
            'type' => ShowcaseType::Fridge,
            'location' => 'Gedung FST lt. 1',
            'owner_id' => $owner->id,
            'cold_fee' => 500,
            'status' => RecordStatus::Active,
        ]);

        User::query()->firstOrCreate(['username' => 'admin'], [
            'name' => 'Admin Pengelola',
            'email' => 'admin@inkubasi-fst.test',
            'password' => 'password',
            'account_type' => AccountType::Operational,
            'role' => Role::Admin,
            'status' => UserStatus::Active,
        ]);
        User::query()->firstOrCreate(['username' => 'dosen'], [
            'name' => 'Dr. Dosen Pengawas',
            'email' => 'dosen@inkubasi-fst.test',
            'password' => 'password',
            'account_type' => AccountType::Operational,
            'role' => Role::Dosen,
            'identity_number' => '0012345601',
            'status' => UserStatus::Active,
        ]);

        if (! app()->environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
