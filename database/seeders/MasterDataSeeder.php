<?php

namespace Database\Seeders;

use App\Enums\ReasonContext;
use App\Enums\TechnicianField;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\Building;
use App\Models\FundingSource;
use App\Models\PmChecklistTemplate;
use App\Models\ReasonTemplate;
use App\Models\Room;
use App\Models\Unit;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

/**
 * Realistic master data for the pilot (PRD FR-01.3). Idempotent: safe to run repeatedly.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCategories();
        $this->seedFundingSources();
        $this->seedBmdCodes();
        $this->seedBrandsAndVendors();
        $this->seedLocations();
        $this->seedReasonTemplates();
        $this->seedChecklistTemplates();
    }

    private function seedCategories(): void
    {
        $categories = [
            'MEDIS' => ['Alat Medis', 'MED'],
            'NON_MEDIS' => ['Non-Medis', 'NMD'],
            'FASILITAS' => ['Fasilitas & Utilitas', 'FAS'],
        ];

        foreach ($categories as $code => [$name, $prefix]) {
            AssetCategory::updateOrCreate(['code' => $code], ['name' => $name, 'inventory_prefix' => $prefix]);
        }

        $medis = TechnicianField::ELEKTROMEDIS;
        $sarpras = TechnicianField::SARPRAS;
        $it = TechnicianField::IT;

        // [category, code, name, useful life (months), PM interval, requires calibration, calibration interval, field]
        $subcategories = [
            ['MEDIS', 'PATIENT-MONITOR', 'Patient Monitor', 60, 6, true, 12, $medis],
            ['MEDIS', 'INFUSION-PUMP', 'Infusion Pump', 60, 6, true, 12, $medis],
            ['MEDIS', 'SYRINGE-PUMP', 'Syringe Pump', 60, 6, true, 12, $medis],
            ['MEDIS', 'VENTILATOR', 'Ventilator', 96, 3, true, 12, $medis],
            ['MEDIS', 'DEFIBRILATOR', 'Defibrilator', 96, 3, true, 12, $medis],
            ['MEDIS', 'USG', 'Ultrasonografi (USG)', 96, 6, true, 12, $medis],
            ['MEDIS', 'EKG', 'Elektrokardiograf (EKG)', 60, 6, true, 12, $medis],
            ['MEDIS', 'SUCTION', 'Suction Pump', 60, 6, false, null, $medis],
            ['NON_MEDIS', 'BED-PASIEN', 'Tempat Tidur Pasien', 96, 12, false, null, $sarpras],
            ['NON_MEDIS', 'PC', 'Komputer (PC)', 48, 6, false, null, $it],
            ['NON_MEDIS', 'PRINTER', 'Printer', 48, 6, false, null, $it],
            ['NON_MEDIS', 'MEBEL', 'Mebel & Lemari', 60, null, false, null, $sarpras],
            ['FASILITAS', 'AC', 'Air Conditioner (AC)', 60, 3, false, null, $sarpras],
            ['FASILITAS', 'GENSET', 'Generator Set (Genset)', 120, 3, false, null, $sarpras],
            ['FASILITAS', 'GAS-MEDIS', 'Instalasi Gas Medis', 120, 6, false, null, $sarpras],
        ];

        $categoryIds = AssetCategory::pluck('id', 'code');

        foreach ($subcategories as [$category, $code, $name, $life, $pm, $calibration, $calibrationInterval, $field]) {
            AssetSubcategory::updateOrCreate(['code' => $code], [
                'category_id' => $categoryIds[$category],
                'name' => $name,
                'default_useful_life_months' => $life,
                'pm_interval_months' => $pm,
                'requires_calibration' => $calibration,
                'calibration_interval_months' => $calibrationInterval,
                'technician_field' => $field,
                'is_active' => true,
            ]);
        }
    }

    private function seedFundingSources(): void
    {
        $sources = [
            'APBD' => 'Anggaran Pendapatan dan Belanja Daerah',
            'BLUD' => 'Badan Layanan Umum Daerah',
            'DAK' => 'Dana Alokasi Khusus',
            'HIBAH' => 'Hibah',
            'LAINNYA' => 'Sumber Lainnya',
        ];

        foreach ($sources as $code => $name) {
            FundingSource::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }

    private function seedBmdCodes(): void
    {
        // Contoh kode barang; sesuaikan dengan kodefikasi BMD yang berlaku di pemda.
        $codes = [
            ['1.3.2.08.01.01.001', 'Alat Kedokteran Umum', 60],
            ['1.3.2.08.01.02.001', 'Alat Kedokteran Bedah', 96],
            ['1.3.2.05.02.06.001', 'Peralatan Personal Komputer', 48],
            ['1.3.2.05.01.04.001', 'Meubelair', 60],
            ['1.3.2.05.02.04.001', 'Alat Pendingin', 60],
            ['1.3.2.03.01.02.001', 'Alat Pembangkit Listrik', 120],
        ];

        foreach ($codes as [$code, $name, $life]) {
            BmdCode::updateOrCreate(['code' => $code], ['name' => $name, 'default_useful_life_months' => $life, 'is_active' => true]);
        }
    }

    private function seedBrandsAndVendors(): void
    {
        foreach (['Philips', 'Mindray', 'GE Healthcare', 'Terumo', 'B. Braun', 'Dräger', 'Paramount Bed', 'Lenovo', 'Epson', 'Daikin'] as $brand) {
            Brand::updateOrCreate(['name' => $brand], ['is_active' => true]);
        }

        $vendors = [
            ['PT Medika Sarana Utama', 'Budi Santoso', '021-5550101', 'Servis & kalibrasi alat elektromedis'],
            ['PT Kalibrasi Nusantara', 'Sri Wahyuni', '021-5550202', 'Kalibrasi alat kesehatan terakreditasi'],
            ['CV Teknik Pendingin Jaya', 'Agus Pratama', '0274-555303', 'Pemeliharaan AC & tata udara'],
            ['PT Solusi Komputer Mandiri', 'Dewi Lestari', '021-5550404', 'Perangkat keras & jaringan'],
        ];

        foreach ($vendors as [$name, $contact, $phone, $services]) {
            Vendor::updateOrCreate(['name' => $name], [
                'contact_person' => $contact,
                'phone' => $phone,
                'services' => $services,
                'is_active' => true,
            ]);
        }
    }

    private function seedLocations(): void
    {
        $units = [
            'ICU' => 'Instalasi Perawatan Intensif (ICU)',
            'IGD' => 'Instalasi Gawat Darurat (IGD)',
            'IPSRS' => 'Instalasi Pemeliharaan Sarana Rumah Sakit (IPSRS)',
        ];

        foreach ($units as $code => $name) {
            Unit::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }

        $building = Building::updateOrCreate(['code' => 'GU'], ['name' => 'Gedung Utama', 'is_active' => true]);

        $floors = collect([1 => 'Lantai 1', 2 => 'Lantai 2', 3 => 'Lantai 3'])
            ->mapWithKeys(fn (string $name, int $level) => [
                $level => $building->floors()->updateOrCreate(['level' => $level], ['name' => $name, 'is_active' => true]),
            ]);

        $unitIds = Unit::pluck('id', 'code');

        // [floor level, unit, room code, room name]
        $rooms = [
            [1, 'IGD', 'IGD-TRIASE', 'Ruang Triase IGD'],
            [1, 'IGD', 'IGD-RESUS', 'Ruang Resusitasi IGD'],
            [1, 'IGD', 'IGD-OBS', 'Ruang Observasi IGD'],
            [1, 'IPSRS', 'IPSRS-BENGKEL', 'Bengkel IPSRS'],
            [2, 'ICU', 'ICU-01', 'ICU Bed 1–4'],
            [2, 'ICU', 'ICU-02', 'ICU Bed 5–8'],
            [2, 'ICU', 'ICU-NURSE', 'Nurse Station ICU'],
            [3, 'IPSRS', 'IPSRS-GUDANG', 'Gudang Suku Cadang IPSRS'],
        ];

        foreach ($rooms as [$level, $unit, $code, $name]) {
            Room::updateOrCreate(['code' => $code], [
                'floor_id' => $floors[$level]->id,
                'unit_id' => $unitIds[$unit],
                'name' => $name,
                'is_active' => true,
            ]);
        }
    }

    private function seedReasonTemplates(): void
    {
        $templates = [
            ReasonContext::MUTASI->value => ['Kebutuhan pelayanan di unit tujuan', 'Penataan ulang ruangan', 'Pemerataan alat antar unit'],
            ReasonContext::PENOLAKAN->value => ['Dokumen pendukung belum lengkap', 'Alasan pengajuan tidak memadai'],
            ReasonContext::PENGHAPUSAN->value => ['Rusak berat dan tidak ekonomis diperbaiki', 'Usang/teknologi tidak didukung lagi', 'Hilang berdasarkan hasil stock opname'],
            ReasonContext::PEMBATALAN->value => ['Salah input data', 'Pengajuan ganda'],
        ];

        foreach ($templates as $context => $texts) {
            foreach ($texts as $text) {
                ReasonTemplate::firstOrCreate(['context' => $context, 'text' => $text], ['is_active' => true]);
            }
        }
    }

    private function seedChecklistTemplates(): void
    {
        $templates = [
            'PATIENT-MONITOR' => [
                ['label' => 'Kondisi fisik casing & kabel', 'type' => 'check'],
                ['label' => 'Fungsi alarm', 'type' => 'check'],
                ['label' => 'Akurasi SpO2 terhadap simulator (%)', 'type' => 'number'],
                ['label' => 'Catatan teknisi', 'type' => 'text'],
            ],
            'INFUSION-PUMP' => [
                ['label' => 'Kondisi fisik & pintu pump', 'type' => 'check'],
                ['label' => 'Alarm oklusi & udara', 'type' => 'check'],
                ['label' => 'Akurasi laju alir (%)', 'type' => 'number'],
                ['label' => 'Catatan teknisi', 'type' => 'text'],
            ],
            'VENTILATOR' => [
                ['label' => 'Uji kebocoran sirkuit', 'type' => 'check'],
                ['label' => 'Kalibrasi sensor O2', 'type' => 'check'],
                ['label' => 'Volume tidal terukur (mL)', 'type' => 'number'],
                ['label' => 'Catatan teknisi', 'type' => 'text'],
            ],
        ];

        $subcategoryIds = AssetSubcategory::pluck('id', 'code');

        foreach ($templates as $code => $items) {
            PmChecklistTemplate::updateOrCreate(
                ['subcategory_id' => $subcategoryIds[$code], 'name' => 'Checklist PM Standar'],
                ['items' => $items, 'is_active' => true],
            );
        }
    }
}
