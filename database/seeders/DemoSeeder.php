<?php

namespace Database\Seeders;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStep;
use App\Enums\AssetCondition;
use App\Enums\AssetReceiptStatus;
use App\Enums\AssetStatus;
use App\Enums\DisposalReasonType;
use App\Enums\DisposalStatus;
use App\Enums\FunctionTestResult;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\MutationStatus;
use App\Enums\PlannedExecutor;
use App\Enums\StockOpnameItemResult;
use App\Enums\StockOpnameStatus;
use App\Enums\TechnicianField;
use App\Enums\TicketFunctionTestResult;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Approval;
use App\Models\Asset;
use App\Models\AssetLocationHistory;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Disposal;
use App\Models\DisposalItem;
use App\Models\FundingSource;
use App\Models\Loan;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use App\Models\Room;
use App\Models\ServiceContract;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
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
                'username' => 'admin',
                'name' => 'Admin Demo',
                'email' => 'admin@rsud.local',
                'nip' => '198001012005011099',
                'phone' => '081234567800',
                'role' => 'SUPER_ADMIN',
                'unit' => null,
                'technician_field' => null,
                'password' => 'admin12345',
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
                    'password' => isset($data['password']) ? Hash::make($data['password']) : $hashedPassword,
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
        $this->seedSampleTickets();
        $this->seedSampleMaintenance();
        $this->seedSampleMutationsAndLoans();
        $this->seedSampleDisposals();
        $this->seedSampleStockOpnames();
        $this->seedSampleContracts();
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

    private function seedSampleTickets(): void
    {
        if (Ticket::query()->exists()) {
            return;
        }

        $numberGenerator = app(NumberGenerator::class);
        $stafIcu = User::query()->where('username', 'staf_unit')->first();
        $pjIcu = User::query()->where('username', 'pj_unit')->first();
        $pjIgd = User::query()->where('username', 'pj_igd')->first();
        $teknisiElektro = User::query()->where('username', 'teknisi')->first();
        $teknisiIt = User::query()->where('username', 'teknisi_it')->first();
        $vendor = Vendor::query()->first();

        if (! $stafIcu || ! $pjIcu || ! $teknisiElektro) {
            return;
        }

        $readyAssets = Asset::query()
            ->with(['subcategory', 'unit'])
            ->where('status', AssetStatus::SIAP_PAKAI->value)
            ->orderBy('id')
            ->limit(18)
            ->get();

        if ($readyAssets->isEmpty()) {
            return;
        }

        $scenarios = [
            ['status' => TicketStatus::BARU, 'urgency' => Urgency::KRITIS, 'breached' => true, 'symptom' => 'Alarm tekanan terus berbunyi dan layar mati mendadak saat pemantauan pasien.'],
            ['status' => TicketStatus::BARU, 'urgency' => Urgency::TINGGI, 'breached' => false, 'symptom' => 'Sensor saturasi tidak membaca nilai dengan stabil sejak pagi.'],
            ['status' => TicketStatus::BARU, 'urgency' => Urgency::SEDANG, 'breached' => false, 'symptom' => 'Tombol panel depan terasa keras dan kadang tidak merespon.'],
            ['status' => TicketStatus::DITUGASKAN, 'urgency' => Urgency::TINGGI, 'breached' => true, 'symptom' => 'Kabel daya longgar dan menimbulkan percikan kecil saat digerakkan.'],
            ['status' => TicketStatus::DITUGASKAN, 'urgency' => Urgency::RENDAH, 'breached' => false, 'symptom' => 'Roda pengunci bagian kanan macet saat dipindahkan.'],
            ['status' => TicketStatus::DIKERJAKAN, 'urgency' => Urgency::TINGGI, 'breached' => false, 'symptom' => 'Pompa infus menampilkan kode error E04 saat kalibrasi aliran.'],
            ['status' => TicketStatus::DIKERJAKAN, 'urgency' => Urgency::SEDANG, 'breached' => false, 'symptom' => 'Lampu indikator baterai berkedip merah meski terhubung listrik.'],
            ['status' => TicketStatus::MENUNGGU_SUKU_CADANG, 'urgency' => Urgency::TINGGI, 'breached' => true, 'symptom' => 'Selang vakum bocor dan perlu penggantian katup regulator.'],
            ['status' => TicketStatus::DI_VENDOR, 'urgency' => Urgency::TINGGI, 'breached' => false, 'symptom' => 'Modul board utama mengalami kerusakan dan dikirim ke vendor resmi.'],
            ['status' => TicketStatus::SELESAI, 'urgency' => Urgency::SEDANG, 'breached' => false, 'symptom' => 'Kalibrasi internal layar sentuh meleset sekitar 1 cm.'],
            ['status' => TicketStatus::SELESAI, 'urgency' => Urgency::RENDAH, 'breached' => false, 'symptom' => 'Suara kipas pendingin berisik dan bergetar.'],
            ['status' => TicketStatus::DITUTUP, 'urgency' => Urgency::TINGGI, 'breached' => false, 'symptom' => 'Baterai cadangan cepat habis dalam 10 menit.'],
            ['status' => TicketStatus::DITUTUP, 'urgency' => Urgency::SEDANG, 'breached' => false, 'symptom' => 'Konektor LAN/jaringan sering terputus-putus.'],
            ['status' => TicketStatus::DITUTUP, 'urgency' => Urgency::RENDAH, 'breached' => false, 'symptom' => 'Printer struk tidak menarik kertas dengan rata.'],
            ['status' => TicketStatus::DIBATALKAN, 'urgency' => Urgency::RENDAH, 'breached' => false, 'symptom' => 'Laporan ganda tidak sengaja dibuat saat pengecekan shift.'],
        ];

        $now = now('Asia/Jakarta');

        foreach ($scenarios as $index => $item) {
            $asset = $readyAssets[$index % $readyAssets->count()];
            $field = $asset->subcategory?->technician_field ?? TechnicianField::ELEKTROMEDIS;
            $assignee = $field === TechnicianField::IT ? ($teknisiIt ?? $teknisiElektro) : $teknisiElektro;
            $reporter = $asset->unit?->code === 'IGD' && $pjIgd ? $pjIgd : $stafIcu;
            $status = $item['status'];
            $isAssigned = ! in_array($status, [TicketStatus::BARU, TicketStatus::DIBATALKAN], true);

            $createdAt = $item['breached'] ? $now->copy()->subDays(4) : $now->copy()->subHours(6 + $index);

            $ticket = Ticket::query()->create([
                'number' => $numberGenerator->generate('TKT', 'tickets', 'number', $createdAt),
                'asset_id' => $asset->id,
                'reporter_id' => $reporter->id,
                'urgency' => $item['urgency'],
                'symptom' => $item['symptom'],
                'usability' => $item['urgency'] === Urgency::KRITIS ? TicketUsability::TIDAK : TicketUsability::TERBATAS,
                'status' => $status,
                'technician_field' => $field,
                'assigned_to' => $isAssigned ? $assignee->id : null,
                'response_due_at' => $createdAt->copy()->addHours(2),
                'resolution_due_at' => $createdAt->copy()->addHours(24),
                'responded_at' => $isAssigned ? $createdAt->copy()->addMinutes(25) : null,
                'started_at' => in_array($status, [TicketStatus::DIKERJAKAN, TicketStatus::MENUNGGU_SUKU_CADANG, TicketStatus::DI_VENDOR, TicketStatus::SELESAI, TicketStatus::DITUTUP], true)
                    ? $createdAt->copy()->addMinutes(40)
                    : null,
                'completed_at' => in_array($status, [TicketStatus::SELESAI, TicketStatus::DITUTUP], true)
                    ? $createdAt->copy()->addHours(3)
                    : null,
                'closed_at' => $status === TicketStatus::DITUTUP ? $createdAt->copy()->addHours(5) : null,
                'cancelled_reason' => $status === TicketStatus::DIBATALKAN ? 'Laporan ganda oleh pelapor.' : null,
                'diagnosis' => in_array($status, [TicketStatus::DIKERJAKAN, TicketStatus::MENUNGGU_SUKU_CADANG, TicketStatus::DI_VENDOR, TicketStatus::SELESAI, TicketStatus::DITUTUP], true)
                    ? 'Pemeriksaan modul daya dan konektor sensor.'
                    : null,
                'action_taken' => in_array($status, [TicketStatus::SELESAI, TicketStatus::DITUTUP], true)
                    ? 'Pembersihan konektor, penggantian komponen, dan uji fungsi.'
                    : null,
                'spare_parts' => $status === TicketStatus::MENUNGGU_SUKU_CADANG ? 'Katup regulator vakum' : null,
                'cost' => in_array($status, [TicketStatus::SELESAI, TicketStatus::DITUTUP], true) ? 350000 : 0,
                'vendor_id' => $status === TicketStatus::DI_VENDOR ? $vendor?->id : null,
                'sent_to_vendor_at' => $status === TicketStatus::DI_VENDOR ? $createdAt->copy()->addHours(2) : null,
                'function_test_result' => in_array($status, [TicketStatus::SELESAI, TicketStatus::DITUTUP], true)
                    ? TicketFunctionTestResult::LAIK
                    : null,
                'is_sla_breached' => $item['breached'],
            ]);

            TicketStatusHistory::query()->create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => TicketStatus::BARU,
                'note' => 'Tiket kerusakan dilaporkan.',
                'changed_by' => $reporter->id,
            ]);

            if ($status !== TicketStatus::BARU) {
                TicketStatusHistory::query()->create([
                    'ticket_id' => $ticket->id,
                    'from_status' => TicketStatus::BARU,
                    'to_status' => $status,
                    'note' => 'Status tiket diperbarui pada data demo.',
                    'changed_by' => $status === TicketStatus::DITUTUP ? $pjIcu->id : $assignee->id,
                ]);
            }
        }
    }

    private function seedSampleMaintenance(): void
    {
        $teknisi = User::query()->where('username', 'teknisi')->first();
        $vendor = Vendor::query()->first();

        if (! $teknisi) {
            return;
        }

        $today = now('Asia/Jakarta')->startOfDay();

        $assets = Asset::query()
            ->with('subcategory')
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->orderBy('id')
            ->get();

        $dueOffsets = [-5, 3, 18, 45, 90];
        $idx = 0;

        foreach ($assets as $asset) {
            $subcat = $asset->subcategory;
            if (! $subcat) {
                continue;
            }

            if ($subcat->pm_interval_months) {
                $offset = $dueOffsets[$idx % count($dueOffsets)];
                MaintenanceSchedule::query()->firstOrCreate(
                    [
                        'asset_id' => $asset->id,
                        'type' => MaintenanceType::PM,
                    ],
                    [
                        'interval_months' => $subcat->pm_interval_months,
                        'next_due_on' => $today->copy()->addDays($offset)->toDateString(),
                        'planned_executor' => PlannedExecutor::INTERNAL,
                        'vendor_id' => $asset->vendor_id,
                        'is_active' => true,
                    ],
                );
            }

            if ($asset->requires_calibration) {
                $offset = $dueOffsets[($idx + 1) % count($dueOffsets)];
                $calSchedule = MaintenanceSchedule::query()->firstOrCreate(
                    [
                        'asset_id' => $asset->id,
                        'type' => MaintenanceType::KALIBRASI,
                    ],
                    [
                        'interval_months' => $subcat->calibration_interval_months ?: 12,
                        'next_due_on' => $today->copy()->addDays($offset)->toDateString(),
                        'planned_executor' => PlannedExecutor::INSTITUSI_PENGUJI,
                        'vendor_id' => $vendor?->id,
                        'is_active' => true,
                    ],
                );

                if ($idx < 3 && ! MaintenanceRecord::query()->where('asset_id', $asset->id)->exists()) {
                    $performedOn = $today->copy()->subMonths(6);
                    MaintenanceRecord::query()->create([
                        'schedule_id' => $calSchedule->id,
                        'asset_id' => $asset->id,
                        'type' => MaintenanceType::KALIBRASI,
                        'performed_on' => $performedOn->toDateString(),
                        'executor_type' => PlannedExecutor::INSTITUSI_PENGUJI,
                        'executor_name' => 'BPFK Jakarta',
                        'vendor_id' => $vendor?->id,
                        'result' => MaintenanceResult::LULUS,
                        'certificate_number' => sprintf('CERT/BPFK/%s/%03d', $performedOn->format('Y'), $idx + 1),
                        'certificate_valid_until' => $calSchedule->next_due_on?->format('Y-m-d'),
                        'cost' => 1250000,
                        'notes' => 'Kalibrasi tahunan lulus sesuai standar Kemenkes.',
                        'next_due_on' => $calSchedule->next_due_on?->format('Y-m-d'),
                        'performed_by' => $teknisi->id,
                    ]);
                }
            }

            $idx++;
        }
    }

    private function seedSampleMutationsAndLoans(): void
    {
        $pjIcu = User::query()->where('username', 'pj_unit')->first();
        $pjIgd = User::query()->where('username', 'pj_igd')->first();
        $admin = User::query()->where('username', 'admin_aset')->first();
        $icu = Unit::query()->where('code', 'ICU')->first();
        $igd = Unit::query()->where('code', 'IGD')->first();

        if (! $pjIcu || ! $pjIgd || ! $admin || ! $icu || ! $igd) {
            return;
        }

        $numberGenerator = app(NumberGenerator::class);
        $icuRoom = Room::query()->where('unit_id', $icu->id)->first();
        $igdRoom = Room::query()->where('unit_id', $igd->id)->first();
        $icuAsset = Asset::query()->where('unit_id', $icu->id)->where('status', AssetStatus::SIAP_PAKAI->value)->first();

        if ($icuAsset && $igdRoom && ! Mutation::query()->exists()) {
            $mutation = Mutation::query()->create([
                'number' => $numberGenerator->generate('MUT', 'mutations'),
                'asset_id' => $icuAsset->id,
                'from_room_id' => $icuAsset->room_id,
                'from_unit_id' => $icu->id,
                'to_room_id' => $igdRoom->id,
                'to_unit_id' => $igd->id,
                'reason' => 'Kebutuhan mendesak pelayanan IGD.',
                'is_cross_unit' => true,
                'requires_management' => (float) $icuAsset->acquisition_value >= 100_000_000,
                'status' => MutationStatus::DIAJUKAN,
                'requested_by' => $pjIcu->id,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'previous_status' => AssetStatus::SIAP_PAKAI,
            ]);

            Approval::query()->create([
                'approvable_type' => $mutation->getMorphClass(),
                'approvable_id' => $mutation->id,
                'step' => ApprovalStep::PEJABAT,
                'sequence' => 1,
                'decision' => ApprovalDecision::MENUNGGU,
            ]);
        }

        $loanAsset = Asset::query()
            ->where('unit_id', $icu->id)
            ->where('status', AssetStatus::SIAP_PAKAI->value)
            ->when($icuAsset, fn ($q) => $q->where('id', '!=', $icuAsset->id))
            ->first();

        if ($loanAsset && $igdRoom && ! Loan::query()->exists()) {
            Loan::query()->create([
                'number' => $numberGenerator->generate('PJM', 'loans'),
                'asset_id' => $loanAsset->id,
                'owner_unit_id' => $icu->id,
                'borrower_unit_id' => $igd->id,
                'borrower_room_id' => $igdRoom->id,
                'requested_by' => $pjIgd->id,
                'reason' => 'Peminjaman sementara untuk ruang observasi IGD.',
                'starts_on' => now('Asia/Jakarta')->subDays(7)->toDateString(),
                'due_on' => now('Asia/Jakarta')->subDays(1)->toDateString(),
                'status' => LoanStatus::DIPINJAM,
                'decided_by' => $pjIcu->id,
                'decided_at' => now()->subDays(7),
                'handed_over_at' => now()->subDays(7),
            ]);
        }
    }

    private function seedSampleDisposals(): void
    {
        if (Disposal::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin_aset')->first();
        $asset = Asset::query()->where('status', AssetStatus::TIDAK_LAIK_PAKAI->value)->first();

        if (! $admin || ! $asset) {
            return;
        }

        $numberGenerator = app(NumberGenerator::class);
        $disposal = Disposal::query()->create([
            'number' => $numberGenerator->generate('HPS', 'disposals'),
            'reason_type' => DisposalReasonType::RUSAK_BERAT,
            'description' => 'Unit mengalami kerusakan berat dan biaya perbaikan melebihi nilai ekonomis.',
            'status' => DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS,
            'requires_management' => false,
            'proposed_by' => $admin->id,
        ]);

        DisposalItem::query()->create([
            'disposal_id' => $disposal->id,
            'asset_id' => $asset->id,
            'previous_status' => $asset->status,
            'book_value_at_proposal' => (float) $asset->acquisition_value,
        ]);
    }

    private function seedSampleStockOpnames(): void
    {
        if (StockOpname::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin_aset')->first();
        $pjIcu = User::query()->where('username', 'pj_unit')->first();
        $icu = Unit::query()->where('code', 'ICU')->first();

        if (! $admin || ! $icu) {
            return;
        }

        $numberGenerator = app(NumberGenerator::class);
        $opname = StockOpname::query()->create([
            'number' => $numberGenerator->generate('SO', 'stock_opnames'),
            'name' => 'Stock Opname Triwulan IV ICU',
            'period_start' => now('Asia/Jakarta')->toDateString(),
            'period_end' => now('Asia/Jakarta')->addDays(7)->toDateString(),
            'scope' => ['unit_ids' => [$icu->id]],
            'status' => StockOpnameStatus::BERJALAN,
            'created_by' => $admin->id,
        ]);

        $icuAssets = Asset::query()
            ->where('unit_id', $icu->id)
            ->whereNull('cancelled_at')
            ->whereNotIn('status', [AssetStatus::DIHAPUSKAN->value, AssetStatus::TERDAFTAR_DRAFT->value])
            ->get();

        foreach ($icuAssets as $idx => $asset) {
            $checked = $idx < 3;
            StockOpnameItem::query()->create([
                'stock_opname_id' => $opname->id,
                'asset_id' => $asset->id,
                'expected_room_id' => $asset->room_id,
                'found_room_id' => $checked ? $asset->room_id : null,
                'result' => $checked ? StockOpnameItemResult::SESUAI : StockOpnameItemResult::BELUM_DICEK,
                'condition_found' => $checked ? $asset->condition : null,
                'label_ok' => true,
                'checked_by' => $checked ? $pjIcu?->id : null,
                'checked_at' => $checked ? now() : null,
            ]);
        }
    }

    private function seedSampleContracts(): void
    {
        if (ServiceContract::query()->exists()) {
            return;
        }

        $vendor = Vendor::query()->first();
        $assets = Asset::query()->where('status', AssetStatus::SIAP_PAKAI->value)->limit(3)->get();

        if (! $vendor || $assets->isEmpty()) {
            return;
        }

        $today = now('Asia/Jakarta')->startOfDay();
        $assets[0]->forceFill(['warranty_ends_on' => $today->copy()->addDays(45)->toDateString()])->save();

        $contract = ServiceContract::query()->create([
            'number' => 'KTR/RSUD/2026/001',
            'vendor_id' => $vendor->id,
            'starts_on' => $today->copy()->subMonths(10)->toDateString(),
            'ends_on' => $today->copy()->addDays(45)->toDateString(),
            'scope' => 'Pemeliharaan berkala dan kalibrasi alat medis ICU.',
            'value' => 45_000_000,
            'is_active' => true,
        ]);

        $contract->assets()->sync($assets->pluck('id')->all());
    }
}
