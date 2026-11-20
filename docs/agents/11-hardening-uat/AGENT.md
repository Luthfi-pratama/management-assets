# Sprint 11 — Hardening Non-Fungsional, Backup & Persiapan UAT

**Referensi PRD:** §5 (seluruh NFR), §6 (risiko), §7 (UAT-01 s.d. UAT-13)  
**Ketergantungan:** Sprint 00–10

## Tujuan
Memastikan sistem aman, cepat, dapat dipulihkan, dan siap diuji pengguna di unit pilot.

## Lingkup

### Keamanan
- [ ] Audit otorisasi: tes otomatis yang meng-*crawl* `route:list` dan memastikan **setiap** rute non-publik memakai middleware `auth` dan setiap rute tulis memiliki policy/permission (laporkan pengecualian).
- [ ] Matriks tes RBAC data-driven: untuk tiap role × rute tulis utama → status yang diharapkan (200/302/403) sesuai PRD §2.1.
- [ ] Header keamanan (CSP dasar, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`), cookie `secure` + `httponly` + `samesite=lax` di production, `APP_DEBUG=false`.
- [ ] Rate limit login & endpoint pencarian.
- [ ] Periksa XSS: tidak ada `dangerouslySetInnerHTML` dengan data pengguna; SQL injection: tidak ada raw query dengan input pengguna tanpa binding.
- [ ] Unggahan: validasi MIME sebenarnya, nama berkas acak, tidak dapat dieksekusi, unduh via rute berotorisasi.
- [ ] Data pribadi (UU PDP): NIP/HP/email hanya tampil untuk Super Admin & pemilik akun.
- [ ] `composer audit` & `npm audit` — tidak ada kerentanan *high/critical* (atau dicatat & dimitigasi).

### Kinerja
- [ ] `PerformanceSeeder`: 5.000 aset, 50 pengguna, 3.000 tiket, 5.000 record PM.
- [ ] Indeks DB untuk kolom filter/foreign key/pencarian; hilangkan N+1 (aktifkan `Model::preventLazyLoading()` di non-production).
- [ ] Target: halaman daftar aset, pencarian, dashboard ≤ 3 detik (ukur dengan dataset kinerja; catat waktu di laporan); ekspor ≤ 30 detik.
- [ ] Build produksi: code-splitting per halaman, ukuran bundel dicatat.

### Keandalan & Backup
- [ ] `spatie/laravel-backup`: DB + `storage/app` harian, retensi 30 hari, disk tujuan terpisah (konfigurasi `.env`), notifikasi gagal ke Super Admin.
- [ ] Dokumen `docs/operations/backup-restore.md`: langkah backup manual, **restore** langkah demi langkah, target RPO ≤ 24 jam / RTO ≤ 4 jam.
- [ ] Uji restore nyata ke database baru, catat waktu & hasil di laporan (UAT-12).
- [ ] Halaman/command health check (`/up` + cek queue & scheduler berjalan).

### Deployment
- [ ] `docs/operations/deployment.md`: kebutuhan server (Ubuntu, Nginx, PHP-FPM 8.4, MySQL 8, Node build), konfigurasi HTTPS (wajib untuk kamera), Supervisor untuk queue worker, cron untuk scheduler, permission folder, langkah update versi.
- [ ] Contoh konfigurasi Nginx & Supervisor di `deploy/`.

### Usability & Konten
- [ ] Periksa seluruh teks UI Bahasa Indonesia, konsisten istilah PRD; tidak ada teks Inggris tersisa (kecuali istilah teknis yang disepakati).
- [ ] Panduan pengguna singkat per role `docs/user-guide/<role>.md` (alur utama + tangkapan layar opsional).
- [ ] Uji responsif seluruh halaman di 360 px / 768 px / 1280 px; perbaiki yang rusak.
- [ ] Aksesibilitas dasar: label form, `aria-label` tombol ikon, kontras AA, navigasi keyboard pada dialog.

### Persiapan UAT
- [ ] `UatSeeder`: data realistis 3 unit pilot (±80 aset campuran, user nyata-dummy per role, tiket/jadwal/mutasi dalam berbagai status) — terpisah dari data kinerja.
- [ ] `docs/uat/uat-script.md`: skrip langkah demi langkah UAT-01 s.d. UAT-13 (akun yang dipakai, data yang dipakai, hasil yang diharapkan, kolom Pass/Fail & catatan).
- [ ] Jalankan sendiri seluruh skrip UAT dan isi hasil awal di laporan sprint.

## Tes Wajib
- Tes crawler rute (auth & otorisasi).
- Matriks RBAC lengkap.
- Header keamanan ada di respons.
- Tes regresi seluruh suite lulus.

## Kriteria Penerimaan
1. Seluruh UAT-01 s.d. UAT-13 dapat dijalankan sesuai skrip tanpa *blocker*.
2. Restore teruji & terdokumentasi.
3. Waktu muat halaman utama ≤ 3 detik pada dataset kinerja.
4. Tidak ada kerentanan *high/critical* terbuka.

## Verifikasi Reviewer
- Jalankan ulang seluruh skrip UAT secara independen di browser (desktop & mobile) dan isi kolom Pass/Fail.
- Uji akses terlarang acak via request langsung.
- Ukur waktu muat halaman utama dengan dataset kinerja.
- Ikuti `backup-restore.md` dari nol untuk memastikan dapat diikuti.
