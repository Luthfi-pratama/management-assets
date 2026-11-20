# Sprint 09 — Garansi & Kontrak Vendor, Notifikasi Lengkap

**Referensi PRD:** FR-08.1, FR-08.2, FR-09.1, FR-09.2  
**Ketergantungan:** Sprint 00 (infrastruktur notifikasi), 02, 04

## Tujuan
Garansi & kontrak servis tercatat dengan pengingat; seluruh notifikasi dari modul sebelumnya dirapikan, dapat dikelola pengguna, dan opsional dikirim via email.

## Lingkup

### Backend — Garansi & Kontrak
- [ ] Migrasi + model `service_contracts`, `asset_service_contract`.
- [ ] CRUD kontrak (`contract.manage`, Admin Aset): nomor, vendor, periode, cakupan, nilai, aset terkait (pilih banyak), unggah dokumen kontrak.
- [ ] Penanda `GARANSI_HAMPIR_HABIS` (accessor) bila `warranty_ends_on` atau kontrak aktif berakhir ≤ `settings.warranty.warning_days`.
- [ ] Perintah `warranty:check` (harian) → notifikasi Admin Aset H-60 (sekali per aset/kontrak).
- [ ] Info garansi/kontrak aktif + kontak vendor ditampilkan di data tiket (perluas Sprint 04: ambil juga dari kontrak).

### Backend — Notifikasi
- [ ] Audit seluruh pemicu notifikasi PRD FR-09.1 di modul sebelumnya; lengkapi yang belum ada. Daftar pemicu final dicantumkan di laporan sprint (tabel: peristiwa → penerima → kanal).
- [ ] Semua notifikasi melalui `NotificationDispatcher` dengan tipe terdaftar (enum `NotificationType`), payload standar: `title`, `body`, `url`, `icon`, `variant`.
- [ ] Preferensi pengguna per tipe: in-app (selalu aktif), email (opsional, default mati). Tabel `notification_preferences` atau kolom json di `users`.
- [ ] Kanal `mail` via queue; template email sederhana Bahasa Indonesia. Kegagalan email tidak memblokir aksi.
- [ ] Endpoint: daftar notifikasi (paginasi), jumlah belum dibaca, tandai dibaca (satu/semua).

### Frontend
- [ ] **Garansi & Kontrak**: daftar kontrak + filter (aktif/akan berakhir/berakhir), form, detail dengan daftar aset; daftar aset dengan garansi akan habis.
- [ ] Detail aset: kartu Garansi & Kontrak.
- [ ] **Lonceng notifikasi** (topbar): dropdown 10 terbaru (ikon, judul, waktu relatif "5 menit lalu"), titik indigo bila ada belum dibaca, "Tandai semua dibaca", "Lihat semua". Polling 60 detik.
- [ ] **Halaman Notifikasi** (`/notifications`) + bottom nav mobile.
- [ ] **Profil → Preferensi Notifikasi**: toggle email per tipe.

## Tes Wajib
- Kontrak: CRUD hanya Admin Aset; validasi tanggal akhir ≥ awal.
- `warranty:check` mengirim sekali per aset di jendela H-60.
- Setiap pemicu di tabel laporan memiliki tes yang memastikan penerima benar (gunakan `Notification::fake()`).
- Preferensi email dihormati; kegagalan mail tidak menggagalkan request.
- Pengguna hanya bisa membaca/menandai notifikasinya sendiri.

## Kriteria Penerimaan
1. Aset dengan garansi berakhir 45 hari lagi menampilkan badge & muncul di notifikasi Admin Aset.
2. Membuat tiket memunculkan notifikasi di lonceng teknisi bidang terkait dalam ≤ 60 detik.

## Verifikasi Reviewer
- Cocokkan tabel pemicu notifikasi dengan PRD FR-09.1.
- Uji lonceng & halaman notifikasi di desktop & mobile.
- Konfigurasi `MAIL_MAILER=log` dan cek email tercatat untuk pengguna yang mengaktifkan email.
