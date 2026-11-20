# Sprint 03 — Penerimaan Aset Baru (BAST, Uji Fungsi, Penempatan)

**Referensi PRD:** FR-03.1–FR-03.3, §3.2 (TERDAFTAR_DRAFT → SIAP_PAKAI)  
**Ketergantungan:** Sprint 02

## Tujuan
Aset baru dari pengadaan/hibah dicatat dalam satu dokumen penerimaan (BAST), alat medis diuji fungsi oleh teknisi, unit tujuan mengonfirmasi, lalu aset menjadi `SIAP_PAKAI` dengan jadwal PM/kalibrasi awal.

## Lingkup

### Backend
- [ ] Migrasi + model: `asset_receipts`, `asset_receipt_items` (`architecture.md` §3.4). Nomor `PNR/YYYY/MM/0001`.
- [ ] Alur status penerimaan: `DRAF` → (submit) → `MENUNGGU_UJI_FUNGSI` (bila ada item medis/`requires_function_test`) → `MENUNGGU_KONFIRMASI_UNIT` → `SELESAI`.
- [ ] `ADMIN_ASET` (`receipt.manage`): buat penerimaan (BAST no., tanggal, vendor, sumber dana, kontrak), tambah item = membuat aset baru (`TERDAFTAR_DRAFT`) atau memilih aset draf yang sudah ada, unggah dokumen BAST.
- [ ] `TEKNISI_PEMELIHARAAN` (`receipt.function_test`): isi hasil uji fungsi per item (`LULUS`/`TIDAK_LULUS` + catatan + lampiran). Item `TIDAK_LULUS` tidak bisa dikonfirmasi; aset tetap draf + catatan (retur ke vendor dicatat di catatan).
- [ ] `PENANGGUNG_JAWAB_UNIT` unit tujuan (`receipt.confirm`): konfirmasi penerimaan per item → aset `SIAP_PAKAI` via `AssetStatusService` (source = receipt item).
- [ ] Setelah aset `SIAP_PAKAI`: panggil `MaintenanceScheduler::createInitialSchedules($asset)` — buat jadwal PM (bila `pm_interval_months`) & KALIBRASI (bila `requires_calibration`) dengan `next_due_on` = tanggal konfirmasi + interval. *(Tabel `maintenance_schedules` dibuat di sprint ini bila belum ada; UI jadwal di Sprint 05.)*
- [ ] Ubah aturan Sprint 02: aksi **Validasi langsung** dari detail aset hanya untuk aset **tanpa** kewajiban uji fungsi; aset medis wajib lewat penerimaan atau uji fungsi.
- [ ] Notifikasi sederhana (database): teknisi bidang terkait saat ada item menunggu uji fungsi; PJ Unit saat menunggu konfirmasi via `NotificationDispatcher` (dibuat di Sprint 00).

### Frontend
- [ ] **Penerimaan Aset**: daftar (nomor, BAST, tanggal, vendor, jumlah item, status), filter status.
- [ ] **Form penerimaan**: header + tabel item (tambah aset baru inline via drawer form aset ringkas, atau pilih aset draf).
- [ ] **Detail penerimaan**: `ApprovalStepper` (Draf → Uji Fungsi → Konfirmasi Unit → Selesai), tabel item dengan status per item dan tombol aksi sesuai role (Uji Fungsi / Konfirmasi), dokumen BAST.
- [ ] Detail aset menampilkan tautan ke dokumen penerimaan.

## Tes Wajib
- Alur bahagia: medis (draf → uji fungsi lulus → konfirmasi → `SIAP_PAKAI` + 2 jadwal terbentuk) dan non-medis (lewati uji fungsi).
- Uji fungsi oleh non-teknisi → 403; konfirmasi oleh PJ unit lain → 403.
- Item `TIDAK_LULUS` tidak dapat dikonfirmasi.
- Aset medis tidak bisa divalidasi langsung tanpa uji fungsi.
- Jadwal awal dihitung benar dari parameter sub-kategori.

## Kriteria Penerimaan
1. Admin Aset membuat BAST berisi 1 patient monitor + 1 PC → teknisi elektromedis uji fungsi monitor → PJ ICU konfirmasi keduanya → status `SIAP_PAKAI`, jadwal kalibrasi monitor muncul.

## Di Luar Lingkup
UI jadwal PM (Sprint 05), halaman & preferensi notifikasi (Sprint 09).

## Verifikasi Reviewer
- Jalankan alur di browser dengan 3 akun berbeda; cek riwayat status aset menunjuk ke penerimaan.
- Cek `maintenance_schedules` terbentuk dengan tanggal benar.
