# Sprint 04 — Pelaporan Kerusakan & Corrective Maintenance

**Referensi PRD:** FR-04.1–FR-04.5, §3.2, UAT-03  
**Ketergantungan:** Sprint 02 (Sprint 03 disarankan)

## Tujuan
Unit dapat melaporkan kerusakan (langsung dari scan QR), tiket dirutekan ke teknisi sesuai bidang, dikerjakan dengan pencatatan lengkap & SLA, lalu ditutup sehingga status aset kembali benar dan riwayat servis tercatat.

## Lingkup

### Backend
- [ ] Enum `TicketStatus`, `Urgency`; migrasi + model `tickets`, `ticket_status_histories`. Nomor `TKT/YYYY/MM/0001`.
- [ ] `SlaService`: hitung `response_due_at` & `resolution_due_at` dari `settings.ticket.sla` + `work_hours` (KRITIS dihitung 24/7; lainnya jam kerja).
- [ ] **Buat tiket** (`ticket.create`, PJ Unit & Staf Unit, aset dalam unitnya): aset, urgensi, gejala (min 10 karakter), `usability`, foto (opsional). `technician_field` diambil dari sub-kategori aset.
  - Tolak bila aset `DIHAPUSKAN`/`DIUSULKAN_HAPUS`.
  - Bila aset sudah punya tiket aktif (bukan `DITUTUP`/`DIBATALKAN`) → kembalikan peringatan + tautan tiket (pengguna boleh lanjut dengan konfirmasi eksplisit `force=true`).
  - Bila urgensi `KRITIS` **atau** `usability=TIDAK` → aset `TIDAK_LAIK_PAKAI` (sementara) via `AssetStatusService`.
- [ ] **Siklus** (PRD FR-04.3) dengan validasi transisi tiket:
  `BARU → DITUGASKAN → DIKERJAKAN ⇄ (MENUNGGU_SUKU_CADANG | DI_VENDOR) → SELESAI → DITUTUP`; `BARU/DITUGASKAN → DIBATALKAN` (alasan wajib, oleh pelapor atau koordinator); `DITUTUP → DIKERJAKAN` (buka kembali ≤ `ticket.reopen_days`, oleh pelapor/PJ Unit, `reopened_count++`).
- [ ] Penugasan: teknisi bidang sama mengambil sendiri (`ambil tiket`), atau koordinator (`is_ticket_coordinator`) menugaskan ke teknisi tertentu. `responded_at` = saat DITUGASKAN.
- [ ] **Mulai kerja** (`DIKERJAKAN`): aset → `DALAM_PERBAIKAN`. Teknisi mengisi diagnosa, tindakan, suku cadang (teks), biaya aktual, vendor, tanggal kirim/kembali vendor.
- [ ] Bila aset masih bergaransi (`warranty_ends_on ≥ hari ini`) tampilkan peringatan garansi + kontak vendor pada data tiket.
- [ ] **Selesai** (`SELESAI`, teknisi): wajib hasil uji fungsi (`LAIK`/`TIDAK_LAIK`) + kondisi akhir aset + berita acara/foto opsional.
  - `LAIK` → aset `SIAP_PAKAI` (hanya teknisi) + kondisi sesuai input.
  - `TIDAK_LAIK` → aset `TIDAK_LAIK_PAKAI` + kondisi `RUSAK_BERAT` (siap diusulkan hapus).
- [ ] **Konfirmasi** pelapor/PJ Unit (`ticket.confirm`) → `DITUTUP`. Perintah terjadwal `tickets:auto-close` menutup `SELESAI` > `ticket.auto_close_workdays` hari kerja.
- [ ] Perintah `tickets:check-sla` (5 menit): set `is_sla_breached`, kirim notifikasi eskalasi ke koordinator & Admin Aset.
- [ ] Notifikasi: tiket baru → teknisi bidang terkait; ditugaskan → teknisi; selesai → pelapor & PJ Unit.
- [ ] Riwayat servis aset = daftar tiket aset (dipakai tab "Servis" detail aset).
- [ ] `DemoSeeder`: ±15 tiket dalam berbagai status, beberapa lewat SLA.

### Frontend
- [ ] **Tiket Kerusakan**: tampilan tab — "Tiket Saya" (pelapor), "Antrean" (teknisi: bidang saya, belum ditugaskan), "Dikerjakan Saya", "Semua" (sesuai izin). Kolom: nomor, aset, unit, urgensi (badge, KRITIS berdenyut), status, SLA (sisa waktu / "Lewat SLA" merah), teknisi.
- [ ] **Form lapor kerusakan** — dioptimalkan mobile (dapat dibuka dari detail aset & hasil scan QR dengan aset terisi otomatis): pilihan urgensi sebagai tombol besar berwarna, gejala, "Apakah alat masih bisa dipakai?", foto dari kamera.
- [ ] **Detail tiket**: header (nomor, badge status & urgensi, SLA), kartu aset, `Timeline` riwayat status, form kerja teknisi per tahap, tombol aksi kontekstual (Ambil, Tugaskan, Mulai, Tunggu Suku Cadang, Kirim ke Vendor, Selesaikan, Konfirmasi, Buka Kembali, Batalkan → `ReasonDialog`).
- [ ] Detail aset: aktifkan tombol **"Laporkan Kerusakan"** & tab **Servis**.
- [ ] Badge hitungan sidebar "Tiket Kerusakan" = antrean bidang (teknisi) atau tiket aktif unit (PJ).

## Tes Wajib
- Alur bahagia penuh dengan perubahan status aset di tiap tahap (UAT-03).
- Staf Unit membuat tiket untuk aset unit lain → 403; Staf Unit tidak bisa konfirmasi.
- Hanya teknisi yang bisa mengubah aset ke `SIAP_PAKAI`; PJ Unit mencoba → 403.
- Transisi tiket tidak sah ditolak (mis. BARU → SELESAI).
- KRITIS/usability TIDAK → aset `TIDAK_LAIK_PAKAI`.
- Perhitungan SLA (unit test, termasuk lintas akhir pekan untuk non-kritis).
- Auto-close & check-sla command (gunakan `travel()`).
- Reopen setelah batas hari ditolak.
- Peringatan tiket ganda.

## Kriteria Penerimaan (UAT-03)
1. Staf ICU scan QR infus pump → lapor Tinggi → tiket masuk antrean teknisi elektromedis (bukan IT) → teknisi ambil, kerjakan, selesaikan LAIK → PJ ICU konfirmasi → aset kembali `SIAP_PAKAI`, riwayat servis & waktu respons tercatat, notifikasi diterima.

## Di Luar Lingkup
Persediaan suku cadang, PM (Sprint 05).

## Verifikasi Reviewer
- Jalankan alur dengan 4 akun (staf, teknisi elektromedis, teknisi IT, PJ) — teknisi IT tidak melihat tiket elektromedis di antrean.
- Uji form lapor di viewport 360 px.
- Manipulasi `travel` / ubah waktu untuk cek tanda lewat SLA di UI.
