# Laporan Sprint 01 — Master Data, Pengguna & Konfigurasi

**Tanggal selesai:** 2026-11-21  
**Dikerjakan oleh:** Claude (Antigravity tidak tersedia)  
**Commit / branch:** `master` (belum di-commit saat laporan ditulis)  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
`SUPER_ADMIN` kini dapat mengelola 12 jenis master data (lokasi, kategori aset, kode BMD, merek, vendor, sumber dana, alasan standar, template checklist PM), akun pengguna (role, unit, bidang teknisi, nonaktif, reset kata sandi), delegasi persetujuan (Plt/Plh), dan konfigurasi sistem. Role lain melihat master data hanya-baca. Semua perubahan tercatat di audit log lengkap dengan data sebelum/sesudah, pelaku, IP, dan user agent.

## 2. Checklist Lingkup

### Backend
- [x] Migrasi + model + factory untuk `buildings`, `floors`, `units` (dilengkapi), `rooms`, `asset_categories`, `asset_subcategories`, `bmd_codes`, `brands`, `vendors`, `funding_sources`, `reason_templates`, `settings`, `pm_checklist_templates`, `delegations`.
- [x] Service `App\Support\Settings` (cache, default `architecture.md` §6, normalisasi tipe). Default **tidak** disimpan sebagai baris — tabel hanya berisi nilai yang diubah.
- [x] CRUD per master data dengan izin `master.manage` (tulis) / `master.view` (baca). Tidak ada rute hapus (DELETE → 405); dinonaktifkan via `is_active`.
- [x] Validasi kode unik per tabel; ruangan wajib lantai & unit; sub-kategori wajib kalibrasi ⇒ interval wajib.
- [x] Manajemen pengguna: buat, ubah, nonaktifkan/aktifkan, reset kata sandi, multi-role, multi-unit, `technician_field`, `is_ticket_coordinator`.
  - [x] PJ Unit/Staf Unit wajib ≥ 1 unit; Teknisi wajib bidang.
  - [x] Tidak bisa menonaktifkan diri sendiri / mencabut Super Admin terakhir yang aktif.
- [x] Delegasi + `User::activeDelegatorsFor(date)` (siap dipakai `ApprovalService` Sprint 06).
- [x] Halaman konfigurasi untuk key `architecture.md` §6 dengan validasi tipe.
- [x] Semua model sprint ini memakai `LogsActivity` (trait `HasAuditLog`).
- [x] `MasterDataSeeder`: 3 kategori, 15 sub-kategori RS, 5 sumber dana, 6 kode BMD contoh, 10 merek, 4 vendor, 1 gedung 3 lantai, 8 ruangan untuk ICU/IGD/IPSRS, 9 alasan standar, 3 template checklist PM.

### Frontend
- [x] **Master Data**: tab pill per jenis, DataTable (cari, filter aktif/nonaktif, kartu di mobile), form di Drawer kanan; editor butir checklist.
- [x] **Pengguna & Role**: daftar (role badge, unit, status termasuk "Terkunci" & "Wajib ganti sandi", login terakhir), form, reset kata sandi & nonaktifkan dengan dialog konfirmasi, dialog kata sandi sementara (tampil sekali, tombol salin).
- [x] **Delegasi** (tab di Pengguna untuk Super Admin; menu sendiri untuk Pejabat/Manajemen).
- [x] **Konfigurasi**: form per grup (Instansi, Persetujuan, Pemeliharaan, Tiket & SLA, Aset, Jam Kerja, Keamanan), tabel SLA, pilihan hari kerja, bilah simpan *sticky*.
- [x] Role read-only tidak melihat tombol tambah/ubah.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan |
| :---: | :--- | :---: | :--- |
| 1 | Super Admin membuat gedung → lantai → ruangan → unit, sub-kategori, vendor, user per role | Pass | `/master-data/*` sebagai `super_admin`; diuji di browser (sub-kategori dengan validasi kalibrasi) dan tes `MasterDataTest` |
| 2 | User baru login → dipaksa ganti kata sandi | Pass | `/users` → Tambah Pengguna → kata sandi sementara tampil; tes `super admin creates an account that must change its temporary password` login dengan kata sandi itu → redirect ke `password.force_change` |
| 3 | `AUDITOR`: master data terlihat, tanpa tombol tulis, POST manual → 403 | Pass | Tes dataset 12 jenis master (`canManage=false`) + tes POST/PUT → 403 |

## 4. Hasil Verifikasi Otomatis
```
composer test            → {"result":"passed","tests":104,"passed":104,"assertions":457}
vendor/bin/pint --test   → {"result":"passed"}
npm run lint             → exit 0
npm run types            → exit 0
npm run build            → ✓ built in 1.75s
php artisan migrate:fresh --seed → RoleSeeder, MasterDataSeeder, DemoSeeder DONE
```

## 5. Daftar Tes yang Ditulis (54 tes baru)
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/MasterData/MasterDataTest.php` | Guest → login; 12 jenis bisa dibaca role `master.view`; tulis ditolak tanpa `master.manage`; jenis tak dikenal 404; DELETE 405; create + audit log (causer, IP); nonaktif & filter status; pencarian; kode unik; ruangan wajib lantai/unit; level lantai unik per gedung; interval kalibrasi wajib & dikosongkan; kepala unit harus PJ Unit; kategori tidak bisa ditambah; validasi butir checklist |
| `tests/Feature/Users/UserManagementTest.php` | Hanya Super Admin; buat akun + kata sandi sementara + paksa ganti; unit wajib untuk PJ/Staf; bidang wajib untuk teknisi; bidang dikosongkan untuk non-teknisi; unik username/email/NIP; audit role/unit tanpa kata sandi; tidak bisa nonaktifkan diri; Super Admin terakhir; akun nonaktif tidak bisa login; reset kata sandi membuka kunci & tidak mencatat rahasia |
| `tests/Feature/Users/DelegationTest.php` | Akses ditolak untuk non-penyetuju; pejabat hanya mendelegasikan wewenangnya sendiri; validasi diri sendiri/tanggal; pemberi harus Pejabat/Manajemen; `activeDelegatorsFor` per tanggal & status; pembatalan hanya oleh pemberi/Super Admin |
| `tests/Feature/Settings/SettingsTest.php` | Default arsitektur; hanya Super Admin; simpan & langsung berlaku; validasi jam kerja & enum; penguncian login mengikuti setting |

## 6. Perubahan Database
14 migrasi baru (`2026_11_21_1143xx_*`). Catatan:
- `asset_categories.inventory_prefix` (`MED`/`NMD`/`FAS`) **ditambahkan** untuk token `{CAT}` format kode inventaris (Sprint 02).
- `floors` unik (`building_id`, `level`).
- `delegations.created_by` mencatat pembuat delegasi.
- Semua foreign key master `restrictOnDelete` (mencegah hapus data yang sudah dipakai).

## 7. Rute & Halaman Baru (`routes/modules/administration.php`)
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/master-data` | `master-data.home` | `master.view` | redirect ke Gedung |
| GET | `/master-data/{resource}` | `master-data.index` | `master.view` | `MasterData/Index` |
| POST | `/master-data/{resource}` | `master-data.store` | `master.manage` | — |
| PUT | `/master-data/{resource}/{id}` | `master-data.update` | `master.manage` | — |
| GET/POST | `/users` | `users.index` / `users.store` | `user.manage` | `Users/Index` |
| PUT | `/users/{user}` | `users.update` | `user.manage` | — |
| PATCH | `/users/{user}/status` | `users.status` | `user.manage` | — |
| POST | `/users/{user}/reset-password` | `users.reset-password` | `user.manage` | — |
| GET/POST | `/delegations` | `delegations.index` / `.store` | `DelegationPolicy` | `Users/Delegations` |
| PATCH | `/delegations/{delegation}/cancel` | `delegations.cancel` | `DelegationPolicy` | — |
| GET/PUT | `/settings` | `settings.edit` / `.update` | `settings.manage` | `Settings/Edit` |

`{resource}`: `buildings`, `floors`, `units`, `rooms`, `categories`, `subcategories`, `bmd-codes`, `brands`, `vendors`, `funding-sources`, `reason-templates`, `checklist-templates`.

## 8. Akun Demo
Akun Sprint 00 tetap. Tambahan:
| Role | Username | Catatan |
| :--- | :--- | :--- |
| `TEKNISI_PEMELIHARAAN` | `teknisi_it` | Bidang IT, **koordinator tiket** |
| `PENANGGUNG_JAWAB_UNIT` | `pj_igd` | Kepala unit IGD |

## 9. Asumsi & Keputusan
1. **Satu modul master data berbasis konfigurasi** (`App\Support\MasterData`): tiap jenis cukup mendeklarasikan field, aturan validasi, dan kolom; satu controller, satu form request, satu halaman. Menambah jenis baru = satu kelas resource.
2. **Kategori aset tetap 3** (PRD): bisa diubah nama/prefix, tidak bisa ditambah atau dinonaktifkan.
3. **Kata sandi akun baru & reset dibangkitkan sistem** (12 karakter, huruf besar/kecil + angka), ditampilkan sekali ke Super Admin, dan wajib diganti saat login.
4. **Batas waktu sesi tetap di `.env` (`SESSION_LIFETIME`)**, bukan di halaman konfigurasi, karena sesi dimulai sebelum setting bisa dibaca. Halaman konfigurasi menampilkan nilainya sebagai info. Batas gagal login & lama kunci kini dibaca dari setting.
5. **Seeder tidak mengisi audit log** (logging dimatikan selama `db:seed`), supaya audit log hanya berisi tindakan pengguna.
6. **Penerima delegasi boleh pengguna aktif mana pun** (PRD tidak membatasi). Saran: batasi ke role penyetuju bila kebijakan RSUD mengharuskan — lihat §11.
7. Pesan validasi memakai label berhuruf kapital (mis. "Kode sudah ada sebelumnya.").

## 10. Perubahan di Luar Cakupan
- `components/ui/button.tsx`: default `type="button"` (mencegah tombol di dalam form ikut submit). Semua tombol submit sudah eksplisit.
- `LoginRequest`: batas percobaan & lama kunci dari `Settings`.
- `AppServiceProvider`: setiap entri audit log otomatis menyimpan IP & user agent.
- `DemoSeeder`: unit dipindah ke `MasterDataSeeder`; dua akun demo baru.
- Komponen bersama baru untuk sprint berikutnya: `Drawer`, `ConfirmDialog`, `SelectField`, `TextareaField`, `ToggleField`, `CheckboxGroup`, `PillTabs`, `FilterSelect`, hook `useFilters`.

## 11. Masalah Diketahui / Utang Teknis
| Masalah | Dampak | Usulan |
| :--- | :--- | :--- |
| Penerima delegasi tidak dibatasi role | Staf biasa bisa menerima wewenang persetujuan bila dipilih | Putuskan kebijakan; bila perlu batasi ke Pejabat/Manajemen di Sprint 06 |
| Kode BMD seeder hanya contoh | Belum sesuai kodefikasi pemda | Impor kode BMD resmi sebelum pilot |
| Ikon aksi tabel pengguna kecil (16 px) | Agak sulit dibedakan | Sudah ada `title` & `aria-label`; pertimbangkan menu "⋯" di Sprint 11 |

## 12. Perbaikan
*(Belum ada temuan review)*
