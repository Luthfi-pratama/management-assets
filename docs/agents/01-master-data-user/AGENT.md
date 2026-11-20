# Sprint 01 — Master Data, Pengguna & Konfigurasi

**Referensi PRD:** FR-01.2, FR-01.3, FR-01.4, §2.2 (delegasi)  
**Ketergantungan:** Sprint 00

## Tujuan
`SUPER_ADMIN` dapat mengelola seluruh master data, akun pengguna, delegasi persetujuan, dan parameter sistem. Role lain dapat melihat master data (read-only).

## Lingkup

### Backend
- [ ] Migrasi + model + factory: `buildings`, `floors`, `units` (lengkapi), `rooms`, `asset_categories`, `asset_subcategories`, `bmd_codes`, `brands`, `vendors`, `funding_sources`, `reason_templates`, `settings`, `pm_checklist_templates`, `delegations` (lihat `architecture.md` §3).
- [ ] Service `Settings` (cache, default dari `architecture.md` §6) + seeder default.
- [ ] CRUD per master data dengan Policy: `master.manage` (tulis), `master.view` (baca). **Nonaktifkan, bukan hapus**; master yang sudah dipakai tidak bisa dihapus (tidak ada tombol hapus sama sekali).
- [ ] Validasi unik kode per tabel; ruangan wajib punya lantai & unit; sub-kategori: bila `requires_calibration` maka `calibration_interval_months` wajib.
- [ ] Manajemen pengguna (`user.manage`): buat, ubah, nonaktifkan, reset kata sandi (set `must_change_password=true`), atur role (multi), unit (multi), `technician_field`, `is_ticket_coordinator`.
  - Validasi: role `PENANGGUNG_JAWAB_UNIT`/`STAF_UNIT` wajib minimal 1 unit; role `TEKNISI_PEMELIHARAAN` wajib `technician_field`.
  - `SUPER_ADMIN` tidak dapat menonaktifkan dirinya sendiri atau mencabut role `SUPER_ADMIN` terakhir.
- [ ] Delegasi: `SUPER_ADMIN` (atau pejabat untuk dirinya sendiri) membuat delegasi `delegator → delegate` dengan rentang tanggal; method `User::activeDelegatorsFor(date)` untuk dipakai `ApprovalService` nanti.
- [ ] Halaman konfigurasi (`settings.manage`) untuk key di `architecture.md` §6 dengan validasi tipe.
- [ ] Semua model di sprint ini memakai `LogsActivity`.
- [ ] `MasterDataSeeder`: 3 kategori, ±15 sub-kategori realistis RS (Patient Monitor, Infusion Pump, Syringe Pump, USG, Ventilator, Defibrilator, Tempat Tidur Pasien, AC, PC, Printer, Genset, dll.) dengan parameter umur ekonomis/PM/kalibrasi/bidang teknisi, 5 sumber dana, beberapa merek & vendor, 1 gedung 3 lantai, ruangan untuk unit ICU/IGD/IPSRS, template checklist PM untuk 3 sub-kategori medis.

### Frontend
- [ ] Halaman **Master Data** dengan navigasi tab/sub-menu per jenis; setiap jenis: index (DataTable, cari, filter aktif/nonaktif) + form di Drawer kanan.
- [ ] Halaman **Pengguna & Role**: daftar (kolom nama/username, role sebagai badge, unit, status), form buat/ubah, aksi reset kata sandi & nonaktifkan dengan dialog konfirmasi.
- [ ] Halaman **Delegasi** (sub-tab di Pengguna).
- [ ] Halaman **Konfigurasi**: form per grup (Persetujuan, Pemeliharaan, Tiket/SLA, Aset, Keamanan, Jam Kerja).
- [ ] Untuk role read-only: tombol tambah/ubah tidak tampil.

## Aturan Bisnis Kunci
- Tidak ada hard delete master data.
- Perubahan user & konfigurasi tercatat di audit log (sebelum/sesudah). Kata sandi **tidak** pernah masuk log.

## Tes Wajib
- Non-`SUPER_ADMIN` → 403 untuk semua aksi tulis master/user/settings; `AUDITOR` & role lain bisa GET index master.
- Validasi unik & aturan wajib (unit untuk PJ Unit, bidang untuk teknisi, interval kalibrasi).
- Tidak bisa menonaktifkan diri sendiri / super admin terakhir.
- Reset kata sandi memaksa ganti saat login.
- Delegasi aktif terbaca benar berdasarkan tanggal.
- Settings tersimpan & tervalidasi; nilai default terbaca saat tabel kosong.

## Kriteria Penerimaan
1. Super Admin dapat membuat gedung → lantai → ruangan → unit, sub-kategori dengan parameter, vendor, user per role.
2. User baru login → dipaksa ganti kata sandi.
3. Login sebagai `AUDITOR`: master data terlihat, tidak ada tombol tulis, POST manual → 403.

## Di Luar Lingkup
Data aset (Sprint 02), alur persetujuan (Sprint 06).

## Verifikasi Reviewer
- Uji CRUD tiap master di browser + coba POST/PUT langsung sebagai role lain.
- Cek audit log berisi perubahan user (tanpa kata sandi).
- Cek seeder realistis & parameter sub-kategori sesuai PRD FR-01.3.
