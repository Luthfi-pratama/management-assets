# Laporan Sprint 02 — Data Master Aset, Impor, Label QR & Scan

**Tanggal selesai:** 2026-12-01  
**Dikerjakan oleh:** Antigravity (implementasi) · Claude (perbaikan hasil review & laporan ini — sesi Antigravity berhenti sebelum menulis laporan dan commit)  
**Commit / branch:** `master` — commit `sprint 02: data aset, impor, label QR, scan`  
**Status:** Selesai (menunggu review ulang)

## 1. Ringkasan
Aset kini dapat dicatat manual atau diimpor massal dari Excel (dengan pratinjau error per baris), dibatasi per unit, dicetak label QR (50×25 mm & A4), dipindai/dicari, dan dilihat detailnya beserta riwayat status, lokasi, dan dokumen. `AssetStatusService` menjadi satu-satunya jalur perubahan status, lengkap dengan peta transisi PRD §3.2.

## 2. Checklist Lingkup

### Backend
- [x] Enum `AssetStatus`, `AssetCondition` (+ label) dan mirror TS; enum baru `AssetImportStatus`, `AttachmentCategory`.
- [x] Migrasi + model + factory: `assets`, `asset_status_histories`, `asset_location_histories`, `attachments` (polimorfik), `label_prints`, `asset_imports`.
- [x] Scope `Asset::visibleTo(User)`.
- [x] `AssetPolicy`: view (unit), create, update, updateTechnical, validate, cancel, import, printLabel, uploadAttachment.
- [x] `AssetStatusService::transition()` dengan peta transisi penuh, penjaga role teknisi, riwayat + audit log; `InvalidAssetTransition`.
- [x] `InventoryCodeGenerator` (format dari setting, prefix kategori, lock) + **coba ulang otomatis saat bentrok** (perbaikan 02-04).
- [x] Form Request aset dengan seluruh validasi AGENT.md (kode unik, merek+seri unik, nilai ≥ 0, tanggal ≤ hari ini, garansi, aset induk ≠ diri sendiri, default dari sub-kategori, ekstrakomptabel otomatis).
- [x] Aset baru `TERDAFTAR_DRAFT`; aksi **Validasi** → `SIAP_PAKAI`.
- [x] Pembatalan draf dengan alasan (tidak dihapus).
- [x] Riwayat lokasi awal saat dibuat.
- [x] Lampiran & foto: PDF/JPG/PNG ≤ 10 MB, disk privat, unduh lewat rute berotorisasi.
- [x] Impor Excel: template (sheet data + sheet referensi master & petunjuk) → pratinjau per baris → konfirmasi → simpan baris valid saja, per chunk 100; sesi impor tidak bisa dikonfirmasi dua kali.
- [x] Label QR SVG berisi `APP_URL/a/{kode}`, format 50×25 mm & A4, `label_prints`, cetak ulang wajib alasan.
- [x] `/a/{code}` wajib login → redirect ke detail (403 bila di luar unit).
- [x] Endpoint pencarian Command Search (kode, nama, seri; scope unit; maks 10).
- [x] `DemoSeeder`: 62 aset di 3 unit (medis/non-medis/fasilitas, garansi, induk–komponen).

### Frontend
- [x] Daftar Aset: kolom, filter status/kondisi/unit/kategori/sub-kategori, pencarian, pilih banyak → cetak label, impor, tambah; kartu di mobile. **Toolbar diperbaiki** (02-03).
- [x] Form Aset (create/edit) per section.
- [x] Detail Aset: badge status/kondisi/penanda, aksi sesuai izin, profil, QR, tab riwayat status/lokasi/dokumen (+ tab sprint berikutnya kosong).
- [x] Impor: unggah, pratinjau error, konfirmasi, riwayat impor.
- [x] Cetak Label: pilihan format, pratinjau, cetak.
- [x] Scan QR (`/scan`): kamera `html5-qrcode`, bingkai oranye, input manual, pesan jelas bila kamera ditolak.
- [x] `CommandSearch` (Ctrl K) aktif.

## 3. Kriteria Penerimaan (UAT-02)
| No | Kriteria | Hasil | Cara membuktikan |
| :---: | :--- | :---: | :--- |
| 1 | Impor 50+ aset (dengan baris error) | Pass | Unduh template di `/assets/import`, isi ≥ 50 baris + beberapa baris salah; pratinjau menunjukkan nomor baris & pesan, konfirmasi menyimpan baris valid sebagai Draf (diuji: 55 baris → 52 tersimpan, 3 ditolak) |
| 2 | Input manual 10 aset & cetak label 50×25 / A4 | Pass | `/assets/create` sebagai `admin_aset`; pilih aset di daftar → Cetak Label |
| 3 | Scan label dari ponsel → detail | Pass (input manual) · **perlu uji kamera di ponsel via HTTPS** | `/scan` → ketik kode, mis. `MED-2025-00004` |
| 4 | PJ ICU tidak dapat melihat aset IGD | Pass | `pj_unit` → `/assets/23` 403; `/a/MED-2025-00004` 403; pencarian kosong |

## 4. Hasil Verifikasi Otomatis (setelah perbaikan terakhir)
```
composer test            → {"result":"passed","tests":189,"passed":189,"assertions":831}
vendor/bin/pint --test   → {"result":"passed"}
npm run lint             → exit 0
npm run types            → exit 0
npm run build            → ✓ built in 1.71s
php artisan migrate:fresh --seed → RoleSeeder, MasterDataSeeder, DemoSeeder DONE
```

## 5. Daftar Tes
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Unit/AssetStatusServiceTest.php` (4) | Seluruh pasangan transisi 8×8 sah/tidak sah, penjaga role teknisi, riwayat & audit, penolakan usulan hapus hanya kembali ke status sebelumnya |
| `tests/Feature/Assets/AssetManagementTest.php` (11) | Buat draf + default + kode otomatis + ekstrakomptabel + riwayat; **coba ulang kode saat bentrok**; **kode manual ganda ditolak**; format kode dari setting; validasi & batal draf; isolasi unit (show, QR, pencarian, foto, lampiran); nilai tersembunyi untuk Staf Unit; Auditor read-only; validasi lengkap |
| `tests/Feature/Assets/AssetImportTest.php` (4) | Template, pratinjau 3 valid + 2 error, hanya baris valid tersimpan, konfirmasi sekali |
| `tests/Feature/Assets/AssetLabelAndScanTest.php` (3) | QR berisi URL benar tanpa nilai, cetak ulang wajib alasan, `/a/{code}` |
| `tests/Unit/ArchitectureTest.php` | Kolom `status` aset hanya diubah di `AssetStatusService`; `status` tidak `fillable` |

## 6. Perubahan Database
6 migrasi `2026_12_01_2156xx_*`: `assets` (unik `inventory_code`, unik merek+seri), `asset_status_histories`, `asset_location_histories`, `attachments`, `label_prints`, `asset_imports`.

## 7. Rute & Halaman Baru (`routes/modules/assets.php`)
| Metode | URL | Nama rute | Izin | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/assets` | `assets.index` | `asset.view` | `Assets/Index` |
| GET/POST | `/assets/create`, `/assets` | `assets.create` / `.store` | `asset.create` | `Assets/Create` |
| GET | `/assets/{asset}` | `assets.show` | `asset.view` + policy unit | `Assets/Show` |
| GET/PUT | `/assets/{asset}/edit`, `/assets/{asset}` | `assets.edit` / `.update` | `asset.update` | `Assets/Edit` |
| POST | `/assets/{asset}/validate` · `/cancel` · `/technical-status` | — | `asset.update` · `asset.cancel` · `asset.update_technical` | — |
| GET | `/assets/{asset}/photo` | `assets.photo` | policy view | — |
| POST | `/assets/{asset}/attachments` | `assets.attachments.store` | policy uploadAttachment | — |
| GET | `/attachments/{attachment}/download` | `attachments.download` | policy view induk | — |
| GET | `/assets/search` | `assets.search` | `asset.view` + scope unit | JSON Ctrl K |
| GET/POST | `/assets/import`, `/template`, `/preview`, `/{import}/confirm` | `assets.import.*` | `asset.import` | `Assets/Import` |
| GET/POST | `/assets/labels` | `assets.labels.*` | `asset.label_print` | `Assets/Labels` |
| GET | `/scan` | `scan.index` | login | `Scan/Index` |
| GET | `/a/{code}` | `assets.qr` | login + policy view | redirect |

## 8. Akun Demo
Sama seperti Sprint 01 (kata sandi `DEMO_PASSWORD`, default `Password123!`). Data aset: ICU 22, IGD 24, IPSRS 16.

## 9. Asumsi & Keputusan
1. **Validasi langsung aset medis masih diizinkan sementara.** Draf alat medis (mis. Infusion Pump) bisa divalidasi ke `SIAP_PAKAI` tanpa uji fungsi. Sesuai AGENT.md Sprint 02, ini **wajib** dibatasi di Sprint 03 (penerimaan & uji fungsi).
2. Nilai perolehan disembunyikan bagi pengguna yang hanya memiliki role `STAF_UNIT`.
3. Teknisi dapat mengubah status teknis (Siap Pakai / Dalam Perbaikan / Tidak Laik Pakai) langsung dari detail aset (PRD §2.1 "Update Status Teknis"), tetap melalui `AssetStatusService`.
4. Rute `/scan` hanya butuh login; pembatasan unit diterapkan saat membuka aset.

## 10. Perubahan di Luar Cakupan
- `components/data/data-table.tsx`: toolbar disusun ulang (pencarian lebar tetap 320 px / penuh di mobile; filter membungkus) — memengaruhi semua halaman daftar.
- `components/data/filter-select.tsx`: lebar maks 15 rem, teks terpotong rapi.
- `components/app/topbar.tsx`: Command Search (Ctrl K).

## 11. Masalah Diketahui / Utang Teknis
| Masalah | Dampak | Usulan |
| :--- | :--- | :--- |
| Kamera scan belum diuji di ponsel nyata | Butuh HTTPS untuk akses kamera | Uji via HTTPS (Sprint 11 deployment) atau tunnel lokal |
| Impor ≥ 500 baris belum diuji pada skala itu | Pratinjau dijalankan sinkron | Uji dengan dataset kinerja Sprint 11 |
| Kode BMD seeder masih contoh | — | Impor kodefikasi resmi pemda |

## 12. Perbaikan
| ID temuan review | Perbaikan | Status |
| :--- | :--- | :--- |
| 02-01 | Laporan ini ditulis, status README diperbarui, perubahan di-commit | Selesai |
| 02-02 | `validAssetPayload()` memakai `AssetCategory::firstOrCreate(['code' => 'MEDIS'])`; 189/189 tes lulus | Selesai |
| 02-03 | Toolbar `DataTable` disusun ulang: pencarian 320 px di desktop, 343 px (penuh) di 375 px; filter tidak terpotong (`maxSelectRight` 359 < 375); pencarian "ventilator" memfilter 4 aset | Selesai |
| 02-04 | `AssetService::create()` mencoba ulang (maks 3×) bila kode hasil pembangkitan bentrok di unique index; kode manual tidak dicoba ulang. Tes baru dengan mock generator | Selesai |
| 02-05 | Semua label atribut di request aset & aksi status teknis dikapitalkan | Selesai |
