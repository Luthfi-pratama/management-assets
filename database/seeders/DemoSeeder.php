<?php

namespace Database\Seeders;

use App\Enums\AssetCondition;
use App\Enums\AssetReceiptStatus;
use App\Enums\AssetStatus;
use App\Enums\FunctionTestResult;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetLocationHistory;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetStatusService;
use App\Services\InventoryCodeGenerator;
use App\Services\MaintenanceScheduler;
use App\Services\NumberGenerator;
use App\Support\Settings;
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

        // 3. Seed ±60 realistic pilot assets across ICU, IGD, and IPSRS (Sprint 02)
        $this->seedPilotAssets();

        // 4. Seed sample BAST receipts & initial maintenance schedules (Sprint 03)
        $this->seedSampleReceipts();
    }

    private function seedPilotAssets(): void
    {
        if (Asset::query()->count() >= 60 || Room::query()->count() === 0) {
            return;
        }

        $admin = User::query()->where('username', 'admin_aset')->first();
        $technician = User::query()->where('username', 'teknisi')->first();
        if ($admin === null) {
            return;
        }

        $subcategories = AssetSubcategory::with('category')->get()->keyBy('code');
        $rooms = Room::with('unit')->get()->keyBy('code');
        $brands = Brand::query()->get()->keyBy('name');
        $bmdCodes = BmdCode::query()->get()->keyBy('code');
        $fundingSources = FundingSource::query()->get()->keyBy('code');
        $vendors = Vendor::query()->get()->keyBy('name');

        if ($subcategories->isEmpty() || $rooms->isEmpty() || $brands->isEmpty() || $bmdCodes->isEmpty() || $fundingSources->isEmpty()) {
            return;
        }

        $statusService = app(AssetStatusService::class);
        $codeGenerator = app(InventoryCodeGenerator::class);
        $threshold = (float) Settings::get('asset.capitalization_threshold');

        // Helper templates per unit to construct 60 diverse assets (medical, non-medical, facility)
        $specs = [
            // ICU — 22 assets
            ['PATIENT-MONITOR', 'Patient Monitor ICU Bed 1', 'Philips', 'IntelliVue MP50', 'ICU-01', 125_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20501812001', 'Kelas IIb', AssetStatus::SIAP_PAKAI, 30],
            ['PATIENT-MONITOR', 'Patient Monitor ICU Bed 2', 'Philips', 'IntelliVue MP50', 'ICU-01', 125_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20501812001', 'Kelas IIb', AssetStatus::SIAP_PAKAI, 30],
            ['PATIENT-MONITOR', 'Patient Monitor ICU Bed 3', 'Mindray', 'BeneVision N12', 'ICU-01', 110_000_000, 'APBD', '1.3.2.08.01.01.001', 'AKL 20501911022', 'Kelas IIb', AssetStatus::SIAP_PAKAI, 365],
            ['PATIENT-MONITOR', 'Patient Monitor ICU Bed 4', 'Mindray', 'BeneVision N12', 'ICU-01', 110_000_000, 'APBD', '1.3.2.08.01.01.001', 'AKL 20501911022', 'Kelas IIb', AssetStatus::DALAM_PERBAIKAN, 365],
            ['VENTILATOR', 'Ventilator ICU 01', 'Dräger', 'Evita V500', 'ICU-01', 380_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20403710015', 'Kelas III', AssetStatus::SIAP_PAKAI, 45],
            ['VENTILATOR', 'Ventilator ICU 02', 'Dräger', 'Evita V500', 'ICU-02', 380_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20403710015', 'Kelas III', AssetStatus::SIAP_PAKAI, 45],
            ['VENTILATOR', 'Ventilator ICU 03', 'GE Healthcare', 'CARESCAPE R860', 'ICU-02', 345_000_000, 'APBD', '1.3.2.08.01.02.001', 'AKL 20403811088', 'Kelas III', AssetStatus::TIDAK_LAIK_PAKAI, null],
            ['INFUSION-PUMP', 'Infusion Pump ICU 01', 'Terumo', 'TE-LM700', 'ICU-01', 18_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902711044', 'Kelas IIa', AssetStatus::SIAP_PAKAI, 180],
            ['INFUSION-PUMP', 'Infusion Pump ICU 02', 'Terumo', 'TE-LM700', 'ICU-01', 18_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902711044', 'Kelas IIa', AssetStatus::SIAP_PAKAI, 180],
            ['INFUSION-PUMP', 'Infusion Pump ICU 03', 'B. Braun', 'Infusomat Space', 'ICU-02', 22_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902812031', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['SYRINGE-PUMP', 'Syringe Pump ICU 01', 'Terumo', 'TE-SS700', 'ICU-01', 16_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902711045', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['SYRINGE-PUMP', 'Syringe Pump ICU 02', 'B. Braun', 'Perfusor Space', 'ICU-02', 19_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902812032', 'Kelas IIa', AssetStatus::SIAP_PAKAI, 25],
            ['DEFIBRILATOR', 'Defibrilator ICU', 'Philips', 'HeartStart XL+', 'ICU-02', 95_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20502711019', 'Kelas III', AssetStatus::SIAP_PAKAI, 400],
            ['SUCTION', 'Suction Pump ICU 01', 'Mindray', 'VacuMed S20', 'ICU-01', 8_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20903811002', 'Kelas I', AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Tempat Tidur Elektrik ICU 01', 'Paramount Bed', 'A5 Series', 'ICU-01', 42_000_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Tempat Tidur Elektrik ICU 02', 'Paramount Bed', 'A5 Series', 'ICU-01', 42_000_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Tempat Tidur Elektrik ICU 03', 'Paramount Bed', 'A5 Series', 'ICU-02', 42_000_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PC', 'Komputer Nurse Station ICU 01', 'Lenovo', 'ThinkCentre M70q', 'ICU-NURSE', 11_500_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, 200],
            ['PRINTER', 'Printer Label & Rekam ICU', 'Epson', 'EcoTank L3250', 'ICU-NURSE', 2_850_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['MEBEL', 'Lemari Obat & BHP ICU', 'Paramount Bed', 'Cabinet Medis 2P', 'ICU-NURSE', 900_000, 'BLUD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['AC', 'AC Central Split ICU 01', 'Daikin', 'FTKC50TVM4', 'ICU-01', 12_500_000, 'APBD', '1.3.2.05.02.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['GAS-MEDIS', 'Outlet & Panel Gas Medis ICU', 'Dräger', 'GemShield Wall', 'ICU-01', 65_000_000, 'APBD', '1.3.2.08.01.02.001', 'AKL 20403910004', 'Kelas IIb', AssetStatus::TERDAFTAR_DRAFT, null],

            // IGD — 22 assets
            ['PATIENT-MONITOR', 'Patient Monitor Resusitasi 01', 'Mindray', 'iMEC 12', 'IGD-RESUS', 48_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20501812055', 'Kelas IIb', AssetStatus::SIAP_PAKAI, 40],
            ['PATIENT-MONITOR', 'Patient Monitor Resusitasi 02', 'Mindray', 'iMEC 12', 'IGD-RESUS', 48_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20501812055', 'Kelas IIb', AssetStatus::SIAP_PAKAI, 40],
            ['PATIENT-MONITOR', 'Patient Monitor Observasi 01', 'Philips', 'Efficia CM10', 'IGD-OBS', 45_000_000, 'APBD', '1.3.2.08.01.01.001', 'AKL 20501711099', 'Kelas IIb', AssetStatus::SIAP_PAKAI, null],
            ['DEFIBRILATOR', 'Defibrilator Resusitasi IGD', 'Philips', 'HeartStart MRx', 'IGD-RESUS', 105_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20502711020', 'Kelas III', AssetStatus::SIAP_PAKAI, 220],
            ['EKG', 'Elektrokardiograf IGD Triase', 'GE Healthcare', 'MAC 2000', 'IGD-TRIASE', 36_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20502811011', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['EKG', 'Elektrokardiograf IGD Resus', 'Mindray', 'BeneHeart R12', 'IGD-RESUS', 34_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20502911012', 'Kelas IIa', AssetStatus::DALAM_PERBAIKAN, null],
            ['USG', 'USG Portable Emergency IGD', 'GE Healthcare', 'Venue Go', 'IGD-RESUS', 420_000_000, 'HIBAH', '1.3.2.08.01.02.001', 'AKL 21501911033', 'Kelas IIa', AssetStatus::SIAP_PAKAI, 300],
            ['INFUSION-PUMP', 'Infusion Pump IGD 01', 'Terumo', 'TE-LM700', 'IGD-OBS', 18_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902711044', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['INFUSION-PUMP', 'Infusion Pump IGD 02', 'Terumo', 'TE-LM700', 'IGD-OBS', 18_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902711044', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['SYRINGE-PUMP', 'Syringe Pump IGD 01', 'B. Braun', 'Perfusor Compact Plus', 'IGD-RESUS', 19_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902812035', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['SUCTION', 'Suction Pump IGD Resus', 'Mindray', 'VacuMed S20', 'IGD-RESUS', 8_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20903811002', 'Kelas I', AssetStatus::SIAP_PAKAI, null],
            ['SUCTION', 'Suction Pump IGD Observasi', 'Mindray', 'VacuMed S20', 'IGD-OBS', 8_500_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20903811002', 'Kelas I', AssetStatus::TERDAFTAR_DRAFT, null],
            ['BED-PASIEN', 'Brankar Emergency IGD 01', 'Paramount Bed', 'Stretcher KK-720', 'IGD-TRIASE', 28_000_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Brankar Emergency IGD 02', 'Paramount Bed', 'Stretcher KK-720', 'IGD-TRIASE', 28_000_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Tempat Tidur Observasi IGD 01', 'Paramount Bed', 'Manual 2 Crank', 'IGD-OBS', 14_500_000, 'BLUD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['BED-PASIEN', 'Tempat Tidur Observasi IGD 02', 'Paramount Bed', 'Manual 2 Crank', 'IGD-OBS', 14_500_000, 'BLUD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PC', 'Komputer Pendaftaran Triase IGD', 'Lenovo', 'IdeaCentre AIO 3', 'IGD-TRIASE', 9_800_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PC', 'Komputer Dokter Jaga IGD', 'Lenovo', 'ThinkCentre M70q', 'IGD-OBS', 11_500_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PRINTER', 'Printer Gelang & Label IGD', 'Epson', 'TM-T82X', 'IGD-TRIASE', 2_400_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['MEBEL', 'Troli Emergency Stainless IGD', 'Paramount Bed', 'Emergency Cart EC-5', 'IGD-RESUS', 6_500_000, 'APBD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['AC', 'AC Split Ruang Triase IGD', 'Daikin', 'FTV35CXV14', 'IGD-TRIASE', 6_200_000, 'APBD', '1.3.2.05.02.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['AC', 'AC Split Ruang Observasi IGD', 'Daikin', 'FTV50CXV14', 'IGD-OBS', 9_100_000, 'APBD', '1.3.2.05.02.04.001', null, null, AssetStatus::TIDAK_LAIK_PAKAI, null],

            // IPSRS — 16 assets (including parent USG for calibration unit, generators, spare units, IT tools)
            ['USG', 'USG Mobile Cadangan IPSRS', 'Philips', 'Lumify S4-1', 'IPSRS-GUDANG', 165_000_000, 'HIBAH', '1.3.2.08.01.02.001', 'AKL 21501812077', 'Kelas IIa', AssetStatus::SIAP_PAKAI, 150],
            ['PATIENT-MONITOR', 'Patient Monitor Cadangan IPSRS', 'Mindray', 'uMEC 10', 'IPSRS-GUDANG', 32_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20501812019', 'Kelas IIb', AssetStatus::SIAP_PAKAI, null],
            ['INFUSION-PUMP', 'Infusion Pump Cadangan IPSRS', 'B. Braun', 'Infusomat Space', 'IPSRS-GUDANG', 22_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20902812031', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
            ['VENTILATOR', 'Ventilator Transport Cadangan', 'Dräger', 'Oxylog 3000 Plus', 'IPSRS-GUDANG', 210_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20403710018', 'Kelas III', AssetStatus::SIAP_PAKAI, 45],
            ['GENSET', 'Generator Set Utama RSUD 250 kVA', 'Daikin', 'PowerGen 250K', 'IPSRS-BENGKEL', 485_000_000, 'APBD', '1.3.2.03.01.02.001', null, null, AssetStatus::SIAP_PAKAI, 365],
            ['GENSET', 'Generator Set Cadangan IGD 100 kVA', 'Daikin', 'PowerGen 100K', 'IPSRS-BENGKEL', 215_000_000, 'APBD', '1.3.2.03.01.02.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['GAS-MEDIS', 'Kompresor & Manifold Oksigen Sentral', 'Dräger', 'MedAir Central 400', 'IPSRS-BENGKEL', 320_000_000, 'DAK', '1.3.2.08.01.02.001', 'AKL 20403910009', 'Kelas IIb', AssetStatus::SIAP_PAKAI, null],
            ['AC', 'AC Presisi Ruang Server / IPSRS', 'Daikin', 'SkyAir Inverter 3PK', 'IPSRS-BENGKEL', 18_500_000, 'APBD', '1.3.2.05.02.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PC', 'Workstation Bengkel Elektromedis', 'Lenovo', 'ThinkStation P350', 'IPSRS-BENGKEL', 16_500_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PC', 'Laptop Teknisi Lapangan IT', 'Lenovo', 'ThinkPad L14 Gen 4', 'IPSRS-BENGKEL', 14_200_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, 20],
            ['PRINTER', 'Printer Dokumen & BA IPSRS', 'Epson', 'EcoTank L5290', 'IPSRS-BENGKEL', 4_100_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['PRINTER', 'Printer Label Barcode Termal IPSRS', 'Epson', 'LabelWorks LW-PX700', 'IPSRS-BENGKEL', 3_200_000, 'BLUD', '1.3.2.05.02.06.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['MEBEL', 'Rak Penyimpanan Alat Gudang 01', 'Paramount Bed', 'Heavy Rack R-200', 'IPSRS-GUDANG', 850_000, 'LAINNYA', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['MEBEL', 'Meja Kerja Kalibrasi Anti-Statis', 'Paramount Bed', 'WorkBench WB-150', 'IPSRS-BENGKEL', 4_500_000, 'BLUD', '1.3.2.05.01.04.001', null, null, AssetStatus::SIAP_PAKAI, null],
            ['SUCTION', 'Suction Pump Cadangan IPSRS', 'Terumo', 'Portable Suction P1', 'IPSRS-GUDANG', 7_800_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20903811011', 'Kelas I', AssetStatus::TERDAFTAR_DRAFT, null],
            ['EKG', 'Elektrokardiograf Uji Kalibrasi', 'Philips', 'PageWriter TC30', 'IPSRS-BENGKEL', 41_000_000, 'BLUD', '1.3.2.08.01.01.001', 'AKL 20502811021', 'Kelas IIa', AssetStatus::SIAP_PAKAI, null],
        ];

        $vendorList = $vendors->values();
        $usgAssets = [];

        foreach ($specs as $idx => $spec) {
            [
                $subCode,
                $name,
                $brandName,
                $model,
                $roomCode,
                $value,
                $fundingCode,
                $bmdCodeStr,
                $permit,
                $riskClass,
                $targetStatus,
                $warrantyDaysRemaining,
            ] = $spec;

            $subcategory = $subcategories[$subCode];
            $room = $rooms[$roomCode];
            $brand = $brands[$brandName];
            $bmd = $bmdCodes[$bmdCodeStr];
            $funding = $fundingSources[$fundingCode];
            $vendor = $vendorList->isNotEmpty() ? $vendorList[$idx % $vendorList->count()] : null;

            $acqDate = now('Asia/Jakarta')->subMonths(($idx % 24) + 1)->startOfDay();
            $warrantyStart = $warrantyDaysRemaining !== null ? now('Asia/Jakarta')->subYear()->toDateString() : null;
            $warrantyEnd = $warrantyDaysRemaining !== null ? now('Asia/Jakarta')->addDays($warrantyDaysRemaining)->toDateString() : null;

            $code = $codeGenerator->generate($subcategory->category, $acqDate);

            $asset = Asset::query()->create([
                'inventory_code' => $code,
                'name' => $name,
                'subcategory_id' => $subcategory->id,
                'bmd_code_id' => $bmd->id,
                'brand_id' => $brand->id,
                'model' => $model,
                'serial_number' => sprintf('SN-%s-%04d', $subcategory->category->inventory_prefix, $idx + 1),
                'room_id' => $room->id,
                'unit_id' => $room->unit_id,
                'acquisition_date' => $acqDate->toDateString(),
                'acquisition_value' => $value,
                'residual_value' => 0,
                'useful_life_months' => $subcategory->default_useful_life_months,
                'funding_source_id' => $funding->id,
                'contract_number' => sprintf('SPK/%s/2026/%03d', $funding->code, $idx + 1),
                'vendor_id' => $vendor?->id,
                'warranty_starts_on' => $warrantyStart,
                'warranty_ends_on' => $warrantyEnd,
                'permit_number' => $permit,
                'risk_class' => $riskClass,
                'requires_calibration' => $subcategory->requires_calibration,
                'manufacture_year' => (int) $acqDate->format('Y'),
                'condition' => AssetCondition::BAIK,
                'is_extracomptable' => $value < $threshold,
                'created_by' => $admin->id,
            ]);

            $statusService->initializeDraft($asset, $admin, 'Pencatatan data awal pilot');

            AssetLocationHistory::query()->create([
                'asset_id' => $asset->id,
                'room_id' => $asset->room_id,
                'unit_id' => $asset->unit_id,
                'started_at' => $acqDate,
                'source_type' => $asset->getMorphClass(),
                'source_id' => $asset->id,
            ]);

            if ($targetStatus !== AssetStatus::TERDAFTAR_DRAFT) {
                $statusService->transition($asset, AssetStatus::SIAP_PAKAI, $admin, 'Validasi data aset awal pilot', $asset);
                app(MaintenanceScheduler::class)->createInitialSchedules($asset, $acqDate);

                if ($targetStatus === AssetStatus::DALAM_PERBAIKAN) {
                    $statusService->transition(
                        $asset,
                        AssetStatus::DALAM_PERBAIKAN,
                        $technician ?? $admin,
                        'Penanganan perbaikan awal',
                        $asset,
                        AssetCondition::RUSAK_RINGAN,
                    );
                } elseif ($targetStatus === AssetStatus::TIDAK_LAIK_PAKAI) {
                    $statusService->transition(
                        $asset,
                        AssetStatus::TIDAK_LAIK_PAKAI,
                        $technician ?? $admin,
                        'Menunggu kalibrasi atau perbaikan berat',
                        $asset,
                        AssetCondition::RUSAK_BERAT,
                    );
                }
            }

            if ($subCode === 'USG') {
                $usgAssets[] = $asset;
            }
        }

        // Add 2 child component assets linked to USG parent assets (FR-02.1 parent-child relation)
        if ($usgAssets !== []) {
            $parentUsg = $usgAssets[0];
            $subUsg = $subcategories['USG'];
            $bmdUsg = $bmdCodes['1.3.2.08.01.02.001'];
            $brandGe = $brands['GE Healthcare'];
            $fundingHibah = $fundingSources['HIBAH'];

            foreach (['Probe Linear Transducer L12-RS', 'Probe Convex Transducer 4C-RS'] as $cIdx => $probeName) {
                $probeCode = $codeGenerator->generate($subUsg->category);
                $probe = Asset::query()->create([
                    'inventory_code' => $probeCode,
                    'name' => $probeName,
                    'subcategory_id' => $subUsg->id,
                    'bmd_code_id' => $bmdUsg->id,
                    'brand_id' => $brandGe->id,
                    'model' => 'Probe USG',
                    'serial_number' => sprintf('PRB-USG-%04d', $cIdx + 1),
                    'room_id' => $parentUsg->room_id,
                    'unit_id' => $parentUsg->unit_id,
                    'acquisition_date' => $parentUsg->acquisition_date,
                    'acquisition_value' => 28_000_000,
                    'residual_value' => 0,
                    'useful_life_months' => 60,
                    'funding_source_id' => $fundingHibah->id,
                    'permit_number' => $parentUsg->permit_number,
                    'risk_class' => 'Kelas IIa',
                    'requires_calibration' => true,
                    'manufacture_year' => $parentUsg->manufacture_year,
                    'parent_asset_id' => $parentUsg->id,
                    'condition' => AssetCondition::BAIK,
                    'is_extracomptable' => false,
                    'created_by' => $admin->id,
                ]);

                $statusService->initializeDraft($probe, $admin, 'Pencatatan komponen aset induk');
                AssetLocationHistory::query()->create([
                    'asset_id' => $probe->id,
                    'room_id' => $probe->room_id,
                    'unit_id' => $probe->unit_id,
                    'started_at' => $parentUsg->acquisition_date,
                    'source_type' => $probe->getMorphClass(),
                    'source_id' => $probe->id,
                ]);
                $statusService->transition($probe, AssetStatus::SIAP_PAKAI, $admin, 'Validasi komponen aset', $probe);
                app(MaintenanceScheduler::class)->createInitialSchedules($probe, $parentUsg->acquisition_date);
            }
        }
    }

    private function seedSampleReceipts(): void
    {
        if (AssetReceipt::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin_aset')->first();
        $teknisi = User::query()->where('username', 'teknisi')->first();
        $pjIcu = User::query()->where('username', 'pj_unit')->first();
        $vendor = Vendor::query()->first();
        $funding = FundingSource::query()->where('code', 'BLUD')->first() ?? FundingSource::query()->first();

        if (! $admin || ! $vendor || ! $funding) {
            return;
        }

        $numberGenerator = app(NumberGenerator::class);

        // Receipt 1: Completed BAST with 1 medical + 1 non-medical asset in ICU
        $monitor = Asset::query()->where('name', 'Patient Monitor ICU Bed 1')->first();
        $bed = Asset::query()->where('name', 'Tempat Tidur Elektrik ICU 01')->first();

        if ($monitor && $bed) {
            $receivedDate = now('Asia/Jakarta')->subDays(14);
            $receipt1 = AssetReceipt::query()->create([
                'number' => $numberGenerator->generate('PNR', 'asset_receipts', 'number', $receivedDate),
                'bast_number' => 'BAST/001/RSUD/2026',
                'received_on' => $receivedDate->toDateString(),
                'vendor_id' => $vendor->id,
                'funding_source_id' => $funding->id,
                'contract_number' => 'SPK/BLUD/2026/001',
                'notes' => 'Pengadaan peralatan ruang ICU tahap I.',
                'status' => AssetReceiptStatus::SELESAI,
                'created_by' => $admin->id,
            ]);

            AssetReceiptItem::query()->create([
                'receipt_id' => $receipt1->id,
                'asset_id' => $monitor->id,
                'requires_function_test' => true,
                'function_test_result' => FunctionTestResult::LULUS,
                'function_test_notes' => 'Seluruh parameter NIBP, ECG, dan SpO2 berfungsi baik.',
                'tested_by' => $teknisi?->id,
                'tested_at' => $receivedDate->copy()->addDay(),
                'confirmed_by' => $pjIcu?->id,
                'confirmed_at' => $receivedDate->copy()->addDays(2),
            ]);

            AssetReceiptItem::query()->create([
                'receipt_id' => $receipt1->id,
                'asset_id' => $bed->id,
                'requires_function_test' => false,
                'confirmed_by' => $pjIcu?->id,
                'confirmed_at' => $receivedDate->copy()->addDays(2),
            ]);
        }

        // Receipt 2: Pending function test BAST for draft Suction Pump in IGD
        $draftIgd = Asset::query()
            ->where('name', 'Suction Pump IGD Observasi')
            ->where('status', AssetStatus::TERDAFTAR_DRAFT->value)
            ->first();

        if ($draftIgd) {
            $today = now('Asia/Jakarta');
            $receipt2 = AssetReceipt::query()->create([
                'number' => $numberGenerator->generate('PNR', 'asset_receipts', 'number', $today),
                'bast_number' => 'BAST/002/RSUD/2026',
                'received_on' => $today->toDateString(),
                'vendor_id' => $vendor->id,
                'funding_source_id' => $funding->id,
                'contract_number' => 'SPK/BLUD/2026/019',
                'notes' => 'Menunggu uji fungsi teknisi elektromedis sebelum ditempatkan di IGD.',
                'status' => AssetReceiptStatus::MENUNGGU_UJI_FUNGSI,
                'created_by' => $admin->id,
            ]);

            AssetReceiptItem::query()->create([
                'receipt_id' => $receipt2->id,
                'asset_id' => $draftIgd->id,
                'requires_function_test' => true,
            ]);
        }
    }
}
