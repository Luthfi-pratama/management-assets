# Laporan Sprint 10 — Penyusutan, Dashboard, Laporan, Audit Log

**Tanggal:** 2026-12-11
**Status:** Selesai

---

## 1. Ringkasan Pekerjaan

Sprint 10 menyelesaikan modul kalkulasi penyusutan garis lurus (`DepreciationCalculator`), dashboard operasional & eksekutif per peran/unit/periode dengan grafik Recharts, modul laporan operasional/eksekutif dengan ekspor Excel (`.xlsx`) dan PDF (`.pdf`) serta opsi ekspor latar belakang (*queued export*), dan halaman Audit Log terfilter dengan ekspor Excel.

---

## 2. Daftar Berkas yang Dibuat / Diubah

### Backend & Konfigurasi
- `app/Support/Settings.php` — Menambahkan kunci `depreciation.start` (`NEXT_MONTH` / `SAME_MONTH`).
- `app/Services/DepreciationCalculator.php` — Implementasi kalkulator penyusutan garis lurus (`bookValueAt()`).
- `app/Services/DisposalService.php` — Integrasi `DepreciationCalculator` untuk mencatat `book_value_at_proposal` saat pengusulan penghapusan aset.
- `app/Http/Controllers/Assets/AssetController.php` — Menyertakan `book_value`, `accumulated_depreciation`, dan `period_depreciation` pada detail aset.
- `app/Services/DashboardService.php` — Agregasi KPI, tren bulanan, distribusi status, dan pengingat kepatuhan yang di-cache per peran/unit/periode serta dibatasi `Asset::visibleTo($user)`.
- `app/Http/Controllers/DashboardController.php` & `routes/web.php` — Endpoint dashboard terfilter (`period`, `unit_id`).
- `app/Services/ReportService.php` — Query & penyusunan data laporan KIR, Rekap Aset per Unit/Kategori, Riwayat Servis & Biaya, Kepatuhan Kalibrasi/PM, dan Penyusutan/Nilai Buku.
- `app/Exports/TabularReportExport.php` — Ekspor laporan ke `.xlsx` via Maatwebsite Excel.
- `app/Jobs/GenerateReportExportJob.php` — Job antrean untuk ekspor laporan berukuran besar ke penyimpanan privat + notifikasi unduhan.
- `resources/views/pdf/report.blade.php` — Template PDF laporan berbasis DomPDF.
- `app/Http/Controllers/Reports/ReportController.php` & `routes/modules/reports.php` — Rute indeks, pratinjau, ekspor sinkron/antrean, dan unduhan file hasil antrean.
- `app/Exports/AuditLogExport.php` — Ekspor log aktivitas Spatie ke `.xlsx`.
- `app/Http/Controllers/AuditLogs/AuditLogController.php` & `routes/modules/audit-logs.php` — Daftar, filter (pengguna, subjek, event, rentang tanggal), detail perubahan sebelum/sesudah, dan ekspor Audit Log.

### Frontend (Inertia React TS)
- `resources/js/pages/Assets/Show.tsx` — Menampilkan nilai buku & akumulasi penyusutan pada detail aset.
- `resources/js/pages/Dashboard/Index.tsx` — Dashboard KPI, filter periode & unit, grafik Recharts (`LineChart` & `BarChart`), dan daftar prioritas tindak lanjut.
- `resources/js/pages/Reports/Index.tsx` & `resources/js/pages/Reports/Show.tsx` — Katalog laporan, filter parameter, pratinjau tabel, ekspor `.xlsx`/`.pdf`, dan pemicu ekspor latar belakang.
- `resources/js/pages/AuditLogs/Index.tsx` — Tabel Audit Log dengan filter dan drawer/detail diff `old` vs `attributes`.

### Tes
- `tests/Unit/DepreciationCalculatorTest.php` — Unit test perhitungan penyusutan garis lurus (`NEXT_MONTH` vs `SAME_MONTH`, batas nilai sisa/nol, aset non-depresiasi).
- `tests/Feature/DashboardReportsAudit/DashboardReportAuditTest.php` — Feature test otorisasi & isolasi unit dashboard, pratinjau/ekspor laporan `.xlsx`/`.pdf`, dan filter/otorisasi Audit Log.

---

## 3. Verifikasi UAT

### UAT-09 — Sampel Perhitungan Nilai Buku 5 Aset (`DepreciationCalculator::bookValueAt`, per 2026-12-11, metode garis lurus `NEXT_MONTH`)

| Kode Inventaris | Nama Aset | Tanggal Perolehan | Nilai Perolehan (Rp) | Masa Manfaat (Bulan) | Penyusutan / Bulan (Rp) | Akumulasi Penyusutan (Rp) | Nilai Buku (Rp) |
|---|---|---|---:|---:|---:|---:|---:|
| `MED-2026-00001` | Patient Monitor ICU Bed 1 | 2026-11-11 | 125.000.000 | 60 | 2.083.333 | 2.083.333 | 122.916.667 |
| `MED-2026-00002` | Patient Monitor ICU Bed 2 | 2026-10-11 | 125.000.000 | 60 | 2.083.333 | 4.166.667 | 120.833.333 |
| `MED-2026-00003` | Patient Monitor ICU Bed 3 | 2026-09-11 | 110.000.000 | 60 | 1.833.333 | 5.500.000 | 104.500.000 |
| `MED-2026-00004` | Patient Monitor ICU Bed 4 | 2026-08-11 | 110.000.000 | 60 | 1.833.333 | 7.333.333 | 102.666.667 |
| `MED-2026-00005` | Ventilator ICU 01 | 2026-07-11 | 380.000.000 | 96 | 3.958.333 | 19.791.667 | 360.208.333 |

### UAT-10 — Laporan KIR, Ekspor Servis, & Audit Log
- Pratinjau dan ekspor `.xlsx` serta `.pdf` untuk laporan KIR, Rekap Aset, Servis, Kepatuhan, dan Penyusutan terverifikasi melalui `DashboardReportAuditTest`.
- Audit Log menampilkan jejak aktivitas Spatie (`causer`, `subject_type`, `event`, perubahan atribut) dengan filter dan ekspor `.xlsx`.

---

## 4. Hasil Pengujian & Pemeriksaan Kualitas

Seluruh pemeriksaan dijalankan setelah perubahan terakhir:

1. **`vendor/bin/pint --test`**
   ```json
   {"tool":"pint","result":"passed"}
   ```
2. **`php artisan migrate:fresh --seed --ansi`**
   - Seluruh migrasi berjalan hingga selesai, dilanjutkan `RoleSeeder`, `MasterDataSeeder`, dan `DemoSeeder` tanpa error.
3. **`composer test`**
   ```json
   {"tool":"pest","result":"passed","tests":244,"passed":244,"assertions":1318,"duration_ms":49001}
   ```
4. **`npm run lint`**
   - `eslint resources/js --ext .js,.jsx,.ts,.tsx --ignore-path .gitignore --max-warnings 0` — lulus tanpa error atau warning.
5. **`npm run types`**
   - `tsc --noEmit` — lulus tanpa error.
6. **`npm run build`**
   - `tsc && vite build` — `✓ 4290 modules transformed`, `✓ built in 2.49s`.

---

## 5. Akun Demo & Halaman untuk Diuji

- **URL Utama:**
  - Dashboard: `/dashboard`
  - Laporan: `/reports` (`/reports/{type}`)
  - Audit Log: `/audit-logs`
  - Detail Aset (nilai buku & penyusutan): `/assets/{id}`
- **Akun Demo (`DemoSeeder`):**
  - Gunakan akun demo peran `SUPER_ADMIN`, `MANAGER_ASSET`, `TEKNISI_ELEKTROMEDIS`, `HEAD_OF_UNIT`, atau `AUDITOR` yang tercantum pada seeder proyek (kata sandi standar demo sesuai `DemoSeeder` / `.env.example`).

---

## 6. Asumsi & Perubahan di Luar Cakupan

- **Asumsi:** Jika aset tidak memiliki `acquisition_value` atau `useful_life_months`, `DepreciationCalculator::bookValueAt()` mengembalikan akumulasi `0` dan nilai buku `0` tanpa melempar error agar daftar laporan dan detail aset tetap dapat dirender.
- **Perubahan di luar cakupan:** Tidak ada penambahan dependensi baru; perubahan pada `AssetController.php`, `DisposalService.php`, dan `Assets/Show.tsx` dilakukan sesuai kebutuhan integrasi penyusutan pada Sprint 10.
