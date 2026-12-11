# Laporan Sprint 03 — Penerimaan Aset Baru (BAST, Uji Fungsi, Penempatan)

**Tanggal selesai:** 2026-12-08  
**Commit / branch:** `master` — commit `sprint 03: penerimaan aset, uji fungsi, penempatan`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Penerimaan Aset Baru (BAST) telah selesai dibangun lengkap untuk mencatat pengadaan/hibah aset, melakukan uji fungsi alat medis oleh teknisi sesuai bidangnya, dan mengonfirmasi penempatan oleh Penanggung Jawab Unit. Setelah item dikonfirmasi, status aset otomatis bertransisi menjadi `SIAP_PAKAI` melalui `AssetStatusService` dengan referensi sumber `AssetReceiptItem`, dan jadwal pemeliharaan preventif (PM) serta kalibrasi awal otomatis dibentuk oleh `MaintenanceScheduler`. Aturan validasi langsung aset medis dari halaman detail aset telah diperketat sehingga aset medis/wajib kalibrasi wajib melewati alur penerimaan & uji fungsi teknisi.

## 2. Checklist Lingkup

### Backend
- [x] Migrasi + model: `asset_receipts`, `asset_receipt_items` (`architecture.md` §3.4), serta `maintenance_schedules` (`architecture.md` §3.6). Nomor dokumen `PNR/YYYY/MM/0001` via `NumberGenerator` (reset bulanan, aman paralel).
- [x] Alur status penerimaan: `DRAF` → (submit) → `MENUNGGU_UJI_FUNGSI` (bila ada item medis/`requires_function_test`) → `MENUNGGU_KONFIRMASI_UNIT` → `SELESAI`.
- [x] `ADMIN_ASET` (`receipt.manage`): buat/ubah penerimaan (no. BAST, tanggal, vendor, sumber dana, kontrak), tambah item = membuat aset baru (`TERDAFTAR_DRAFT`) secara inline atau memilih aset draf yang sudah ada, unggah dokumen BAST ke disk privat `local`.
- [x] `TEKNISI_PEMELIHARAAN` (`receipt.function_test`): isi hasil uji fungsi per item (`LULUS`/`TIDAK_LULUS` + catatan wajib saat `TIDAK_LULUS` + lampiran). Item `TIDAK_LULUS` ditolak saat konfirmasi; aset tetap `TERDAFTAR_DRAFT` dengan catatan & notifikasi ke `ADMIN_ASET`.
- [x] `PENANGGUNG_JAWAB_UNIT` unit tujuan (`receipt.confirm`): konfirmasi penerimaan per item → aset `SIAP_PAKAI` via `AssetStatusService` (`source` = `AssetReceiptItem`).
- [x] Setelah aset `SIAP_PAKAI`: `MaintenanceScheduler::createInitialSchedules($asset)` membentuk jadwal `PM` (bila `pm_interval_months`) & `KALIBRASI` (bila `requires_calibration`) dengan `next_due_on` = tanggal konfirmasi + interval serta tautan template checklist aktif.
- [x] Menutup catatan Sprint 02: `AssetPolicy::validate()` menolak validasi langsung aset medis (`category.code === 'MEDIS'` atau `requires_calibration = true`); hanya aset tanpa kewajiban uji fungsi yang dapat divalidasi langsung.
- [x] Notifikasi database via `NotificationDispatcher`: teknisi bidang terkait saat item menunggu uji fungsi, `ADMIN_ASET` saat uji fungsi `TIDAK_LULUS`, dan kepala unit tujuan saat menunggu konfirmasi.

### Frontend
- [x] **Penerimaan Aset (`Receipts/Index`)**: daftar (nomor, BAST, tanggal, vendor, sumber dana, jumlah item dikonfirmasi/total + badge uji fungsi, status), pencarian, filter status, tampilan kartu di mobile.
- [x] **Form Penerimaan (`Receipts/Create`, `Receipts/Edit`, `ReceiptForm`)**: header BAST + unggah file BAST + daftar item dengan Drawer pemilih aset draf dan Drawer tambah aset baru inline.
- [x] **Detail Penerimaan (`Receipts/Show`)**: `ApprovalStepper` 4 tahap (`Draf` → `Uji Fungsi` → `Konfirmasi Unit` → `Selesai`), informasi BAST & unduh/unggah dokumen, tabel item responsif (kartu di mobile) dengan Drawer Uji Fungsi & ConfirmDialog Konfirmasi Terima sesuai izin dan unit.
- [x] **Detail Aset (`Assets/Show`)**: menampilkan kartu tautan Dokumen Penerimaan (BAST) serta peringatan untuk draf aset medis bahwa validasi harus melalui uji fungsi.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | Admin Aset membuat BAST berisi 1 patient monitor + 1 PC → teknisi elektromedis uji fungsi monitor → PJ ICU konfirmasi keduanya → status `SIAP_PAKAI`, jadwal kalibrasi monitor muncul | **Pass** | Login `admin_aset` → `/receipts/create` buat BAST berisi 1 Patient Monitor & 1 PC → Ajukan Penerimaan → login `teknisi` → `/receipts/{id}` Uji Fungsi `LULUS` pada monitor → login `pj_unit` → Konfirmasi kedua item → keduanya `SIAP_PAKAI` dan `maintenance_schedules` terbentuk (`PM` + `KALIBRASI` untuk monitor, `PM` untuk PC). Terbukti otomatis di `AssetReceiptTest`. |

## 4. Hasil Verifikasi Otomatis (output asli setelah perubahan terakhir)
```text
php artisan migrate:fresh --seed:
 2026_12_08_173258_create_asset_receipts_table ......................... 7.21ms DONE
 2026_12_08_173259_create_asset_receipt_items_table .................... 5.10ms DONE
 2026_12_08_173300_create_maintenance_schedules_table .................. 7.23ms DONE
 Database\Seeders\RoleSeeder .......................................... 352 ms DONE
 Database\Seeders\MasterDataSeeder .................................... 206 ms DONE
 Database\Seeders\DemoSeeder ........................................ 1,837 ms DONE

composer test:
 {"tool":"pest","result":"passed","tests":198,"passed":198,"assertions":927,"duration_ms":53959}

vendor\bin\pint --test:
 {"tool":"pint","result":"passed"}

npm run lint:
 eslint resources/js --ext .js,.jsx,.ts,.tsx --ignore-path .gitignore --max-warnings 0 → exit 0

npm run types:
 tsc --noEmit → exit 0

npm run build:
 vite v8.3.8 building client environment for production...
 ✓ 3867 modules transformed.
 ✓ built in 2.72s
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/Receipts/AssetReceiptTest.php` (8 tes baru) | Alur lengkap penerimaan campuran medis + non-medis (uji fungsi + lampiran, konfirmasi unit, riwayat status menunjuk receipt item, jadwal PM + kalibrasi + notifikasi); alur non-medis langsung ke konfirmasi unit; penolakan 403 uji fungsi oleh non-teknisi & konfirmasi oleh PJ unit lain/Admin; penolakan konfirmasi item `TIDAK_LULUS` + catatan wajib + notifikasi Admin; scope unit daftar/detail penerimaan; `NumberGenerator` reset bulanan & idempotensi `MaintenanceScheduler`; edit draf & unduh lampiran BAST per unit; pesan validasi berbahasa Indonesia berlabel kapital. |
| `tests/Feature/Assets/AssetManagementTest.php` (+1 tes baru) | Penutupan catatan Sprint 02: aset medis/wajib kalibrasi tidak dapat divalidasi langsung dari detail aset (`can.validate = false` & POST `assets.validate` → 403), sementara aset non-medis tetap dapat divalidasi langsung dan membentuk jadwal PM awal. |

## 6. Perubahan Database
3 migrasi baru:
1. `2026_12_08_173258_create_asset_receipts_table.php` (`asset_receipts`: `number` unik, `bast_number`, `received_on`, `vendor_id`, `funding_source_id`, `contract_number`, `notes`, `status`, `created_by`).
2. `2026_12_08_173259_create_asset_receipt_items_table.php` (`asset_receipt_items`: `receipt_id`, `asset_id`, `requires_function_test`, `function_test_result`, `function_test_notes`, `tested_by`, `tested_at`, `confirmed_by`, `confirmed_at`, unik `[receipt_id, asset_id]`).
3. `2026_12_08_173300_create_maintenance_schedules_table.php` (`maintenance_schedules`: `asset_id`, `type`, `interval_months`, `next_due_on`, `planned_executor`, `vendor_id`, `checklist_template_id`, `is_active`, unik `[asset_id, type]`).

## 7. Rute & Halaman Baru (`routes/modules/receipts.php`)
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/receipts` | `receipts.index` | `receipt.view` | `Receipts/Index` |
| GET/POST | `/receipts/create`, `/receipts` | `receipts.create` / `receipts.store` | `receipt.manage` | `Receipts/Create` |
| GET | `/receipts/{receipt}` | `receipts.show` | `receipt.view` + `AssetReceiptPolicy::view` | `Receipts/Show` |
| GET/PUT | `/receipts/{receipt}/edit`, `/receipts/{receipt}` | `receipts.edit` / `receipts.update` | `receipt.manage` + `DRAF` | `Receipts/Edit` |
| POST | `/receipts/{receipt}/submit` | `receipts.submit` | `receipt.manage` | — |
| POST | `/receipts/{receipt}/bast` | `receipts.bast` | `receipt.manage` | — |
| POST | `/receipts/{receipt}/items/{item}/function-test` | `receipts.items.function-test` | `receipt.function_test` | — |
| POST | `/receipts/{receipt}/items/{item}/confirm` | `receipts.items.confirm` | `receipt.confirm` + unit tujuan | — |

## 8. Akun Demo untuk Pengujian
Kata sandi seluruh akun: `DEMO_PASSWORD` (`Password123!` di `.env.example`).
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Membuat, mengubah, mengajukan penerimaan, dan mengunggah BAST (`/receipts`). |
| `TEKNISI_PEMELIHARAAN` | `teknisi` | Bidang `ELEKTROMEDIS` — melakukan uji fungsi alat medis (termasuk sampel BAST `MENUNGGU_UJI_FUNGSI` untuk `Suction Pump IGD Observasi`). |
| `PENANGGUNG_JAWAB_UNIT` | `pj_unit` | Kepala unit `ICU` — mengonfirmasi item tujuan ICU (dan melihat BAST selesai `BAST/001/RSUD/2026`). |
| `PENANGGUNG_JAWAB_UNIT` | `pj_igd` | Kepala unit `IGD` — mengonfirmasi item tujuan IGD setelah teknisi menyatakan `LULUS`. |

## 9. Asumsi & Keputusan
1. **Penentuan `requires_function_test`:** Aset dianggap wajib uji fungsi bila berkategori `MEDIS` (`category.code === 'MEDIS'`) atau memiliki flag `requires_calibration = true`. Hal ini mencakup seluruh alat medis termasuk sub-kategori medis non-kalibrasi seperti Suction Pump.
2. **Alur status penerimaan campuran (`LULUS` + `TIDAK_LULUS`):** Dokumen penerimaan berpindah dari `MENUNGGU_UJI_FUNGSI` ke `MENUNGGU_KONFIRMASI_UNIT` apabila seluruh item wajib uji fungsi sudah memiliki hasil uji dan minimal satu item siap dikonfirmasi. Item `TIDAK_LULUS` tetap ditolak jika dicoba dikonfirmasi dan dapat diuji ulang oleh teknisi setelah perbaikan/penggantian dari vendor sebelum item dikonfirmasi.
3. **Jadwal awal saat validasi non-medis:** Validasi langsung aset non-medis di `Assets/Show` juga memanggil `MaintenanceScheduler::createInitialSchedules()` agar aset non-medis dengan interval PM (seperti PC/AC/Bed Pasien) tetap mendapatkan jadwal PM awal secara konsisten.

## 10. Perubahan di Luar Cakupan
- `app/Services/AssetService.php` & `app/Http/Controllers/Assets/AssetController.php`: mengekstrak `masterFormOptions()` ke `AssetService` agar dipakai ulang antara form aset dan form item inline pada penerimaan tanpa duplikasi; menambahkan pemanggilan `MaintenanceScheduler` saat validasi aset non-medis serta daftar tautan `receipts` pada detail aset.
- `app/Policies/AssetPolicy.php`: memperketat `validate()` agar aset medis tidak dapat divalidasi langsung (menutup temuan/catatan 02-06 Sprint 02).
- `resources/js/pages/Assets/Show.tsx`: menampilkan peringatan uji fungsi untuk draf medis dan kartu tautan Dokumen Penerimaan (BAST).
- `database/seeders/DemoSeeder.php`: membangkitkan jadwal PM/kalibrasi awal untuk aset pilot aktif serta 2 dokumen penerimaan BAST contoh (1 `SELESAI`, 1 `MENUNGGU_UJI_FUNGSI`).

## 11. Masalah Diketahui / Utang Teknis
| Masalah | Dampak | Usulan |
| :--- | :--- | :--- |
| Daftar dan pengelolaan `maintenance_schedules` belum memiliki antarmuka tersendiri | Jadwal yang terbentuk di DB belum terlihat di halaman PM & Kalibrasi | Dibangun pada Sprint 05 sesuai lingkup PRD. |
| Halaman lengkap riwayat notifikasi belum tersedia | Notifikasi baru terlihat pada lonceng topbar | Dibangun pada Sprint 09 sesuai lingkup PRD. |

## 12. Perbaikan (diisi saat sprint perbaikan)
| ID temuan review | Perbaikan | Status |
| :--- | :--- | :--- |
| 03-01 Item lintas unit bocor di detail penerimaan | `AssetReceiptController@show` hanya mengirim item yang asetnya di unit pengguna (tanpa `asset.view_all`); jumlah item di daftar penerimaan juga dihitung dari item yang terlihat. Tes: *pj unit sees only their own unit items and counts in a mixed-unit receipt*. | ✅ |
| 03-02 Uji fungsi oleh teknisi bidang lain | `AssetReceiptPolicy::functionTest` mensyaratkan `technician_field` teknisi = bidang sub-kategori aset (default Elektromedis, sama dengan penerima notifikasi). Tes: *function test is limited to technicians of the asset subcategory field*. | ✅ |
| 03-03 BAST dengan item Tidak Lulus menggantung | Aksi baru **Retur ke Vendor** (`POST receipts/{receipt}/items/{item}/return`, izin `receipt.manage`, alasan wajib ≥ 10 karakter). Item dicatat `returned_by/returned_at/return_reason` (migrasi baru), draf asetnya dibatalkan (tidak pernah Siap Pakai, tanpa jadwal), dan dokumen selesai bila semua item sudah dikonfirmasi atau diretur. Bila sisa item lulus, status maju ke Menunggu Konfirmasi Unit dan PJ Unit diberi notifikasi. UI: tombol + drawer Retur, badge "Diretur ke Vendor", stepper "Ada item diretur". Tes: *admin aset returns a failed item to the vendor so the receipt can be completed*. | ✅ |
| 03-04 Pesan 403 berbahasa Inggris | Pesan error diterjemahkan lewat `__()` di `bootstrap/app.php`; `lang/id.json` berisi terjemahan pesan otorisasi Laravel & spatie/permission. Tes: *forbidden page shows the authorization message in indonesian*. | ✅ |

Dikerjakan oleh Claude (kuota Antigravity habis). Verifikasi DoD setelah perubahan terakhir (2026-12-11):

| Perintah | Output |
| :--- | :--- |
| `php artisan test --compact` | `{"tool":"pest","result":"passed","tests":202,"passed":202,"assertions":1006}` |
| `vendor/bin/pint --test` | `{"tool":"pint","result":"passed"}` |
| `npm run lint` | exit 0 |
| `npm run types` | exit 0 |
| `npm run build` | `✓ built in 3.63s` (exit 0) |
| `php artisan migrate:fresh --seed` | `Database\Seeders\DemoSeeder ... DONE` |

Uji browser: `teknisi` mencatat Suction Pump IGD "Tidak Lulus" → `admin_aset` meretur item → toast sukses, dokumen `PNR/2026/12/0001` berstatus Selesai, stepper "Ada item diretur".
