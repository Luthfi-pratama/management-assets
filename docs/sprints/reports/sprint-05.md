# Laporan Sprint 05 — Preventive Maintenance & Kalibrasi

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Preventive Maintenance (PM) & Kalibrasi telah selesai dibangun meliputi pengelolaan jadwal tunggal maupun massal (`maintenance_schedules`), pencatatan hasil pelaksanaan (`maintenance_records`) dengan checklist dinamis, unggah sertifikat wajib untuk kalibrasi, serta perhitungan jatuh tempo otomatis (`performed_on + interval_months` atau `certificate_valid_until`) dengan dukungan koreksi manual beralasan. Hasil `TIDAK_LULUS` otomatis membangkitkan tiket corrective dan mengubah status aset ke `TIDAK_LAIK_PAKAI`, sementara perintah harian `maintenance:check-due` mengirimkan notifikasi idempoten H-30/H-7 dan menandai alat wajib kalibrasi yang kedaluwarsa sebagai `TIDAK_LAIK_PAKAI`.

## 2. Checklist Lingkup

### Backend
- [x] Enum `MaintenanceResult`; migrasi `maintenance_records` dan kolom `last_notified_on` pada `maintenance_schedules`.
- [x] Jadwal (`maintenance.schedule`): buat/ubah/nonaktifkan per aset serta pembuatan massal per sub-kategori/unit; penolakan duplikat jadwal aktif per `(asset_id, type)`.
- [x] Hasil (`maintenance.record`): validasi tanggal `<= hari ini`, pelaksana, hasil (`LULUS`/`LULUS_DENGAN_CATATAN`/`TIDAK_LULUS`), checklist dinamis, biaya, catatan; wajib sertifikat PDF/JPG/PNG untuk `KALIBRASI`; perhitungan `next_due_on` otomatis + koreksi manual wajib alasan (`next_due_override_reason`).
- [x] `TIDAK_LULUS` otomatis membuat tiket corrective (urgensi `TINGGI`) + mengubah aset ke `TIDAK_LAIK_PAKAI`; `LULUS`/`LULUS_DENGAN_CATATAN` pada aset `TIDAK_LAIK_PAKAI` mengembalikan ke `SIAP_PAKAI` oleh teknisi.
- [x] Penanda kepatuhan (`Asset::complianceFlags()`): `KALIBRASI_KEDALUWARSA`, `PERLU_KALIBRASI`, `PERLU_SERVIS`, `GARANSI_HAMPIR_HABIS`.
- [x] Perintah `maintenance:check-due` terjadwal harian `06:00` dengan notifikasi idempoten H-30/H-7 dan transisi otomatis alat wajib kalibrasi kedaluwarsa ke `TIDAK_LAIK_PAKAI`.
- [x] Template checklist PM (`PmChecklistTemplateController`): tambah, ubah, dan aktif/nonaktif per sub-kategori.
- [x] `DemoSeeder`: jadwal PM & kalibrasi untuk aset berparameter (variasi jatuh tempo lewat, `<= 7 hari`, `<= 30 hari`, dan normal) beserta contoh riwayat kalibrasi.

### Frontend
- [x] `Maintenance/Index`: tab "Jatuh Tempo" (kelompok Lewat Jatuh Tempo / `<= 7 Hari` / `<= 30 Hari`), "Semua Jadwal", "Riwayat Pelaksanaan", "Template Checklist" dengan filter jenis, unit, dan bidang.
- [x] `Maintenance/ScheduleForm`: form jadwal tunggal dan jadwal massal.
- [x] `Maintenance/RecordForm`: form hasil dengan checklist dinamis, unggah sertifikat, pratinjau `next_due_on` otomatis, dan tombol koreksi manual wajib alasan.
- [x] `Assets/Show`: tab "Kalibrasi & PM" menampilkan jadwal aktif, riwayat pelaksanaan, dan tombol unduh sertifikat.
- [x] `Assets/Index`: filter kepatuhan (`KALIBRASI_KEDALUWARSA`, `PERLU_KALIBRASI`, `PERLU_SERVIS`, `GARANSI_HAMPIR_HABIS`).

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | UAT-04 (1): Atur jadwal kalibrasi → muncul di jatuh tempo → input hasil Lulus + unggah sertifikat → `next_due_on` terbarui otomatis | **Pass** | Terbukti di `MaintenanceTest` dan `/maintenance/schedules/create` → `/maintenance/records/create`. |
| 2 | UAT-04 (2): Alat wajib kalibrasi yang lewat jatuh tempo menjadi `TIDAK_LAIK_PAKAI` setelah `maintenance:check-due` | **Pass** | Terbukti di `MaintenanceTest` dan `php artisan maintenance:check-due`. |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 216 passed (1088 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/Maintenance/MaintenanceTest.php` (5 tes) | UAT-04 lengkap (jadwal, tolak duplikat, wajib sertifikat, update `next_due_on`, tolak unduh sertifikat unit lain 403), koreksi manual `next_due_on` wajib alasan, `maintenance:check-due` idempoten & transisi kalibrasi kedaluwarsa, `TIDAK_LULUS` membuat tiket otomatis, dan pembatasan izin PJ/Auditor/Admin Aset. |

## 6. Perubahan Database
- `2026_12_11_122027_create_maintenance_records_table.php`: menambah kolom `last_notified_on` di `maintenance_schedules` dan membuat tabel `maintenance_records`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/maintenance` | `maintenance.index` | `maintenance.view` | `Maintenance/Index` |
| GET/POST | `/maintenance/schedules/create`, `/maintenance/schedules` | `maintenance.schedules.create` / `store` | `maintenance.schedule` | `Maintenance/ScheduleForm` |
| POST | `/maintenance/schedules/bulk` | `maintenance.schedules.bulk` | `maintenance.schedule` | — |
| PUT | `/maintenance/schedules/{schedule}` | `maintenance.schedules.update` | `maintenance.schedule` | — |
| GET/POST | `/maintenance/records/create`, `/maintenance/records` | `maintenance.records.create` / `store` | `maintenance.record` | `Maintenance/RecordForm` |
| GET | `/maintenance/records/{record}/certificates/{attachment}` | `maintenance.certificates.download` | `maintenance.view` | — |
| POST/PUT/POST | `/maintenance/templates...` | `maintenance.templates.*` | `maintenance.record` / `master.manage` | — |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Dapat mengatur jadwal, tidak dapat mencatat hasil (403) |
| `TEKNISI_PEMELIHARAAN` | `teknisi` | Bidang Elektromedis (jadwal & catat hasil) |
| `PENANGGUNG_JAWAB_UNIT` | `pj_unit`, `pj_igd` | Lihat jadwal/riwayat & unduh sertifikat unit sendiri |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- Kolom `last_notified_on` ditambahkan pada `maintenance_schedules` untuk menjamin perintah harian `maintenance:check-due` idempoten (tidak mengirim notifikasi ganda di hari yang sama).

## 10. Perubahan di Luar Cakupan
- `app/Http/Controllers/Assets/AssetController.php` & `resources/js/pages/Assets/Index.tsx`: menambahkan filter kepatuhan pada daftar aset dan menampilkan jadwal/riwayat kalibrasi & PM pada tab detail aset.
