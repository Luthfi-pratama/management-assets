<?php

namespace Database\Seeders;

use App\Enums\TechnicianField;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $demoPassword = env('DEMO_PASSWORD', 'Password123!');
        $hashedPassword = Hash::make($demoPassword);

        // 1. Create Units
        $icu = Unit::firstOrCreate(
            ['code' => 'ICU'],
            ['name' => 'Instalasi Perawatan Intensif (ICU)', 'is_active' => true]
        );

        $igd = Unit::firstOrCreate(
            ['code' => 'IGD'],
            ['name' => 'Instalasi Gawat Darurat (IGD)', 'is_active' => true]
        );

        $ipsrs = Unit::firstOrCreate(
            ['code' => 'IPSRS'],
            ['name' => 'Instalasi Pemeliharaan Sarana Rumah Sakit (IPSRS)', 'is_active' => true]
        );

        // 2. Create Users for each Role
        $usersData = [
            [
                'username' => 'super_admin',
                'name' => 'Super Administrator',
                'email' => 'super_admin@rsud.local',
                'nip' => '198001012005011001',
                'phone' => '081234567801',
                'role' => 'SUPER_ADMIN',
                'unit' => null,
                'technician_field' => null,
            ],
            [
                'username' => 'admin_aset',
                'name' => 'Admin Pengurus Aset',
                'email' => 'admin_aset@rsud.local',
                'nip' => '198202022006021002',
                'phone' => '081234567802',
                'role' => 'ADMIN_ASET',
                'unit' => null,
                'technician_field' => null,
            ],
            [
                'username' => 'pj_unit',
                'name' => 'Penanggung Jawab ICU',
                'email' => 'pj_unit@rsud.local',
                'nip' => '198403032008032003',
                'phone' => '081234567803',
                'role' => 'PENANGGUNG_JAWAB_UNIT',
                'unit' => $icu,
                'is_head' => true,
                'technician_field' => null,
            ],
            [
                'username' => 'staf_unit',
                'name' => 'Staf Operasional ICU',
                'email' => 'staf_unit@rsud.local',
                'nip' => '199004042014041004',
                'phone' => '081234567804',
                'role' => 'STAF_UNIT',
                'unit' => $icu,
                'technician_field' => null,
            ],
            [
                'username' => 'teknisi',
                'name' => 'Teknisi Elektromedis',
                'email' => 'teknisi@rsud.local',
                'nip' => '198805052011011005',
                'phone' => '081234567805',
                'role' => 'TEKNISI_PEMELIHARAAN',
                'unit' => $ipsrs,
                'technician_field' => TechnicianField::ELEKTROMEDIS,
            ],
            [
                'username' => 'teknisi_it',
                'name' => 'Teknisi IT',
                'email' => 'teknisi_it@rsud.local',
                'nip' => '199109092015031009',
                'phone' => '081234567809',
                'role' => 'TEKNISI_PEMELIHARAAN',
                'unit' => $ipsrs,
                'technician_field' => TechnicianField::IT,
                'is_ticket_coordinator' => true,
            ],
            [
                'username' => 'pj_igd',
                'name' => 'Penanggung Jawab IGD',
                'email' => 'pj_igd@rsud.local',
                'nip' => '198510102010012010',
                'phone' => '081234567810',
                'role' => 'PENANGGUNG_JAWAB_UNIT',
                'unit' => $igd,
                'is_head' => true,
                'technician_field' => null,
            ],
            [
                'username' => 'pejabat',
                'name' => 'Pejabat Penandatangan / PPK',
                'email' => 'pejabat@rsud.local',
                'nip' => '197506061999031006',
                'phone' => '081234567806',
                'role' => 'PEJABAT_PERSETUJUAN',
                'unit' => null,
                'technician_field' => null,
            ],
            [
                'username' => 'manajemen',
                'name' => 'Direktur / Manajemen RSUD',
                'email' => 'manajemen@rsud.local',
                'nip' => '197007071995021007',
                'phone' => '081234567807',
                'role' => 'MANAJEMEN',
                'unit' => null,
                'technician_field' => null,
            ],
            [
                'username' => 'auditor',
                'name' => 'Auditor Internal / SPI',
                'email' => 'auditor@rsud.local',
                'nip' => '197808082003121008',
                'phone' => '081234567808',
                'role' => 'AUDITOR',
                'unit' => null,
                'technician_field' => null,
            ],
        ];

        foreach ($usersData as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'nip' => $data['nip'],
                    'phone' => $data['phone'],
                    'password' => $hashedPassword,
                    'is_active' => true,
                    'must_change_password' => false,
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                    'technician_field' => $data['technician_field'] ?? null,
                    'is_ticket_coordinator' => $data['is_ticket_coordinator'] ?? false,
                ]
            );

            $user->syncRoles([$data['role']]);

            if (! empty($data['unit'])) {
                $user->units()->sync([$data['unit']->id]);
                if (! empty($data['is_head'])) {
                    $data['unit']->update(['head_user_id' => $user->id]);
                }
            }
        }
    }
}
