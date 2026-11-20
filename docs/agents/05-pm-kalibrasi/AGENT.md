# Sprint 05 — Preventive Maintenance & Kalibrasi

**Referensi PRD:** FR-05.1–FR-05.3, §3.1 (flag), UAT-04  
**Ketergantungan:** Sprint 02, 03 (`maintenance_schedules`), 04 (tiket otomatis)

## Tujuan
Jadwal PM & kalibrasi terkelola, peringatan jatuh tempo muncul otomatis, hasil tercatat dengan sertifikat, jatuh tempo berikutnya terhitung otomatis, dan alat wajib kalibrasi yang kedaluwarsa otomatis tidak laik pakai.

## Lingkup

### Backend
- [ ] Lengkapi `maintenance_schedules`, buat `maintenance_records` (`architecture.md` §3.6).
- [ ] **Jadwal** (`maintenance.schedule`: Teknisi & Admin Aset): buat/ubah/nonaktifkan per aset; **massal** per sub-kategori/unit (pilih aset → interval → tanggal jatuh tempo pertama); 1 jadwal aktif per (aset, tipe).
- [ ] **Hasil** (`maintenance.record`: Teknisi): tanggal pelaksanaan (≤ hari ini), pelaksana (internal/vendor/institusi penguji + nama), hasil (`LULUS`/`LULUS_DENGAN_CATATAN`/`TIDAK_LULUS`), checklist (dari template sub-kategori), biaya, catatan; KALIBRASI: nomor sertifikat & masa berlaku + **unggah sertifikat wajib** (PDF/JPG).
  - `next_due_on` otomatis = `performed_on + interval_months` (KALIBRASI: pakai `certificate_valid_until` bila diisi). Boleh dikoreksi manual **dengan alasan** (`next_due_override_reason`). Jadwal diperbarui.
  - `TIDAK_LULUS` → buat tiket corrective otomatis (urgensi TINGGI, pelapor = teknisi, sumber = record) + aset `TIDAK_LAIK_PAKAI`.
  - `LULUS`/`LULUS_DENGAN_CATATAN` pada aset `TIDAK_LAIK_PAKAI` karena kalibrasi kedaluwarsa → `SIAP_PAKAI` (oleh teknisi).
- [ ] **Penanda kepatuhan** dihitung (accessor/query, bukan kolom status): `PERLU_KALIBRASI`/`PERLU_SERVIS` bila `next_due_on ≤ hari ini + 30 hari`; varian *lewat* bila `< hari ini`.
- [ ] Perintah `maintenance:check-due` (harian): notifikasi H-30 & H-7 (nilai dari `settings`) ke teknisi bidang, Admin Aset, PJ Unit; aset `requires_calibration` dengan kalibrasi lewat jatuh tempo & status `SIAP_PAKAI` → `TIDAK_LAIK_PAKAI` (sistem, alasan "Kalibrasi kedaluwarsa"). Idempoten (tidak mengirim notifikasi ganda per hari per jadwal).
- [ ] Template checklist PM: CRUD sederhana (Teknisi/Super Admin) per sub-kategori.
- [ ] `DemoSeeder`: jadwal untuk semua aset berparameter, sebagian jatuh tempo ≤ 7 hari, ≤ 30 hari, dan lewat.

### Frontend
- [ ] **PM & Kalibrasi**: tab "Jatuh Tempo" (kelompok: Lewat Jatuh Tempo / ≤ 7 hari / ≤ 30 hari — badge danger/warning), "Semua Jadwal", "Riwayat Pelaksanaan", "Template Checklist". Filter tipe, unit, bidang. Tampilan kalender bulanan sederhana (opsional, boleh daftar per tanggal).
- [ ] **Form jadwal** (tunggal & massal).
- [ ] **Form hasil** dengan checklist dinamis, unggah sertifikat, pratinjau `next_due_on` terhitung + tombol "Koreksi manual" → wajib alasan.
- [ ] Detail aset: tab **Kalibrasi** & **PM** (riwayat + unduh sertifikat), badge flag di header.
- [ ] Daftar aset: filter flag kepatuhan.

## Tes Wajib
- Perhitungan `next_due_on` (interval, masa berlaku sertifikat, override wajib alasan).
- Kalibrasi tanpa sertifikat → error validasi.
- `check-due`: H-30/H-7 kirim notifikasi sekali; kalibrasi lewat → `TIDAK_LAIK_PAKAI`; non-wajib kalibrasi tidak berubah status.
- `TIDAK_LULUS` → tiket otomatis + status aset.
- PJ Unit/Auditor tidak bisa membuat jadwal/hasil (403); Admin Aset bisa jadwal, tidak bisa input hasil.
- Duplikat jadwal aktif per tipe ditolak.

## Kriteria Penerimaan (UAT-04)
1. Atur jadwal kalibrasi USG 12 bulan → muncul di daftar jatuh tempo sesuai tanggal → input hasil Lulus + unggah sertifikat → jatuh tempo berikutnya terbarui otomatis.
2. Ventilator wajib kalibrasi yang lewat jatuh tempo menjadi `TIDAK_LAIK_PAKAI` setelah perintah harian.

## Verifikasi Reviewer
- Jalankan `php artisan maintenance:check-due` pada data demo; cek status & notifikasi.
- Unduh sertifikat sebagai PJ unit lain → 403.
- Cek tampilan badge warning/danger sesuai `design.md`.
