# Sprint 02 — Data Master Aset, Impor, Label QR & Scan

**Referensi PRD:** §3 (status/kondisi), FR-02.1–FR-02.4, UAT-02, UAT-01 (sebagian)  
**Ketergantungan:** Sprint 00, 01

## Tujuan
Aset dapat dicatat (manual & impor Excel), dibatasi per unit, dicetak label QR, dipindai via ponsel, dan memiliki halaman detail dengan riwayat. Inti `AssetStatusService` dibangun di sprint ini.

## Lingkup

### Backend
- [ ] Enum `AssetStatus`, `AssetCondition` (+ `label()`), mirror TS.
- [ ] Migrasi + model + factory: `assets`, `asset_status_histories`, `asset_location_histories`, `attachments` (polimorfik), `label_prints`, `asset_imports`.
- [ ] Scope `Asset::visibleTo(User)`: tanpa `asset.view_all` → hanya `unit_id` milik user.
- [ ] `AssetPolicy`: view (scope unit), create/update (`asset.create`/`asset.update`), updateTechnical (`asset.update_technical`), cancel (`asset.cancel`, hanya status `TERDAFTAR_DRAFT`).
- [ ] **`AssetStatusService::transition()`** lengkap sesuai `architecture.md` §5.1 (peta transisi penuh — modul lain memakainya nanti) + `InvalidAssetTransition`. Tulis history + activity log.
- [ ] `InventoryCodeGenerator` (format dari settings, prefix kategori `MED`/`NMD`/`FAS`, aman paralel).
- [ ] Form Request aset: field wajib & opsional PRD FR-02.1; validasi: kode unik, (brand_id, serial_number) unik, nilai ≥ 0, tanggal perolehan ≤ hari ini, garansi akhir ≥ awal, parent asset bukan dirinya sendiri; default `useful_life_months` & `requires_calibration` dari sub-kategori; `is_extracomptable` otomatis bila nilai < `asset.capitalization_threshold`.
- [ ] Aset baru berstatus `TERDAFTAR_DRAFT`, kondisi `BAIK`. Aksi **Validasi** (Admin Aset) → `SIAP_PAKAI` lewat service (untuk aset **non-medis**; aset medis menunggu uji fungsi di Sprint 03 — untuk sementara izinkan dengan catatan di laporan bila Sprint 03 belum ada).
- [ ] Pembatalan draf dengan alasan (set `cancelled_at`, tidak dihapus).
- [ ] Riwayat lokasi: saat aset dibuat, buat entri lokasi awal.
- [ ] Lampiran: unggah foto/dokumen (PDF/JPG/PNG, maks 10 MB, validasi MIME), simpan di disk `local` privat, unduh via rute berotorisasi.
- [ ] **Impor Excel** (`asset.import`): template unduhan (header + sheet referensi kode master), unggah → validasi per baris → **pratinjau** (baris valid & error dengan nomor baris + pesan) → konfirmasi → simpan baris valid saja sebagai `TERDAFTAR_DRAFT`. Catat di `asset_imports`. Proses ≥ 500 baris tanpa timeout (chunk/queue).
- [ ] **Label QR**: QR SVG berisi URL `/a/{inventory_code}` (absolut dari `APP_URL`), tanpa nilai perolehan. Halaman cetak untuk 1 atau banyak aset: format **50×25 mm** dan **A4 grid** (`design.md` §4.17), via halaman cetak browser (CSS `@page`) dan/atau PDF dompdf. Catat `label_prints`; cetak ulang wajib alasan.
- [ ] Rute `/a/{code}` → wajib login → redirect ke detail (403 bila di luar unit user).
- [ ] Endpoint pencarian untuk `CommandSearch` (kode, nama, nomor seri; hormati scope unit; maks 10 hasil).
- [ ] `DemoSeeder`: ±60 aset di 3 unit (campuran medis/non-medis/fasilitas, beberapa dengan garansi & parent-child).

### Frontend
- [ ] **Daftar Aset**: DataTable (kolom: nama+kode, kategori, unit/ruangan, status, kondisi, flag), filter (status, kondisi, unit, kategori, sub-kategori), pencarian, pilih banyak → "Cetak Label", tombol "Impor", "+ Tambah Aset". Mobile → kartu.
- [ ] **Form Aset** (create/edit) dengan section: Identitas, Lokasi & Penanggung Jawab, Perolehan & Nilai, Teknis & Kalibrasi, Garansi, Lampiran. Select ruangan memfilter unit otomatis.
- [ ] **Detail Aset**: header (nama, kode, badge status + kondisi + flag, tombol aksi sesuai izin: Ubah, Validasi, Cetak Label, Batalkan Draf, dan placeholder "Laporkan Kerusakan" disembunyikan hingga Sprint 04), kartu profil, kartu QR kecil, tab Riwayat Status / Riwayat Lokasi / Dokumen (tab Servis/Kalibrasi/Peminjaman disiapkan kosong dengan EmptyState).
- [ ] **Impor**: unggah, pratinjau tabel error (baris merah + pesan), tombol konfirmasi, ringkasan hasil.
- [ ] **Cetak Label**: pilihan format, pratinjau, tombol cetak.
- [ ] **Scan QR** (`/scan`): kamera `html5-qrcode` (kamera belakang default), bingkai oranye, input kode manual, hasil → buka detail. Pesan jelas bila kamera ditolak/tidak di HTTPS.
- [ ] `CommandSearch` (Ctrl K) aktif mencari aset.

## Aturan Bisnis Kunci
- PRD §3.2: transisi di luar peta ditolak; `DIHAPUSKAN` final.
- PJ Unit/Staf Unit hanya melihat aset unitnya, termasuk via URL QR, pencarian, dan unduh lampiran.
- Nilai perolehan **tidak** tampil untuk `STAF_UNIT`.

## Tes Wajib
- Unit test peta transisi: setiap pasangan sah lolos, setiap pasangan tidak sah melempar exception (data-driven, semua 8×8).
- PJ Unit unit A: GET aset unit B (show, `/a/{code}`, lampiran, pencarian) → 403/tidak muncul.
- `AUDITOR` POST/PUT aset → 403.
- Validasi duplikat kode & serial, tanggal masa depan, MIME lampiran.
- Impor: file dengan 3 baris valid + 2 error → pratinjau benar, hanya 3 tersimpan.
- Kode inventaris unik & sesuai format.
- Label: halaman cetak memuat QR dengan URL benar; cetak ulang tanpa alasan → error.
- `arch()`: kolom `status` aset tidak di-update di luar `AssetStatusService` (cek tidak ada `'status' =>` pada `Asset::update/create` di luar service & seeder/factory — boleh pakai pendekatan grep-based arch test).

## Kriteria Penerimaan (UAT-02)
1. Impor 50+ aset dari template (dengan baris error) → error jelas, data valid tersimpan.
2. Input manual 10 aset, cetak label QR 50×25 mm & A4.
3. Scan label dari ponsel (HTTPS/`localhost` tunnel) → langsung membuka detail aset.
4. PJ Unit ICU tidak dapat melihat aset IGD.

## Di Luar Lingkup
Penerimaan BAST & uji fungsi (Sprint 03), tiket (04), jadwal PM (05), nilai buku (10).

## Verifikasi Reviewer
- Jalankan DoD + uji impor dengan file uji buatan reviewer (baris rusak, kode master tidak ada, duplikat).
- Scan QR di browser mobile emulasi; cek URL QR & tidak ada data sensitif.
- Coba akses lintas unit via URL langsung, pencarian Ctrl K, dan unduh lampiran.
- Cetak label: cek ukuran 50×25 mm di pratinjau cetak.
