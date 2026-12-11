# Laporan Sprint 09 — Garansi & Kontrak Vendor, Notifikasi Lengkap

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Garansi & Kontrak Servis Vendor (`service_contracts`, `asset_service_contract`) serta sistem notifikasi lengkap (`NotificationType`, preferensi email per tipe di profil pengguna, kanal `mail` via queue yang tahan kegagalan, lonceng polling 60 detik, dan halaman `/notifications`) telah selesai dibangun. Perintah harian `warranty:check` mengirimkan peringatan H-60 secara idempoten kepada `ADMIN_ASET`, sementara `Asset::complianceFlags()` dan halaman detail tiket turut membaca kontrak servis aktif.

## 2. Checklist Lingkup

### Backend — Garansi & Kontrak
- [x] Migrasi + model `service_contracts`, `asset_service_contract`, `last_warranty_warned_on` pada `assets`, dan `notification_preferences` pada `users`.
- [x] CRUD kontrak (`contract.manage`, Admin Aset): nomor, vendor, periode (`ends_on >= starts_on`), cakupan, nilai, relasi multi-aset, dan unggah dokumen kontrak.
- [x] Penanda `GARANSI_HAMPIR_HABIS` memeriksa `warranty_ends_on` aset maupun kontrak aktif yang berakhir `<= settings.warranty.warning_days`.
- [x] Perintah `warranty:check` terjadwal harian `06:30` mengirim notifikasi H-60 sekali per aset/kontrak.
- [x] Info garansi/kontrak aktif + kontak vendor ditampilkan pada detail tiket dan detail aset.

### Backend — Notifikasi
- [x] Enum `NotificationType` dengan payload standar `title`, `body`, `url`, `icon`, `variant` melalui `NotificationDispatcher`.
- [x] Preferensi email per tipe pada `users.notification_preferences` (in-app selalu aktif, email opsional default mati); kegagalan pengiriman email tidak memblokir aksi.
- [x] Endpoint daftar notifikasi (`/notifications`), belum dibaca (`/notifications/unread`), tandai dibaca (`/notifications/{id}/read`, `/notifications/mark-all-read`), dan simpan preferensi (`/profile/notifications`).

### Daftar Pemicu Notifikasi (PRD FR-09.1)
| Peristiwa (`NotificationType`) | Penerima | Kanal |
| :--- | :--- | :--- |
| `ticket.created` | Teknisi bidang terkait | database (+ mail opsional) |
| `ticket.assigned` | Teknisi yang ditugaskan | database (+ mail opsional) |
| `ticket.completed` | Pelapor & PJ Unit aset | database (+ mail opsional) |
| `ticket.sla_breached` | Koordinator tiket & Admin Aset | database (+ mail opsional) |
| `maintenance.due` | Teknisi bidang, Admin Aset, PJ Unit | database (+ mail opsional) |
| `approval.reminder` | Pejabat/Manajemen & delegasi aktif | database (+ mail opsional) |
| `mutation.requested` | Admin Aset | database (+ mail opsional) |
| `mutation.ready_to_receive` | PJ Unit tujuan | database (+ mail opsional) |
| `mutation.rejected` | Pengaju mutasi | database (+ mail opsional) |
| `loan.requested` | PJ Unit pemilik aset | database (+ mail opsional) |
| `loan.decided` | Pemohon peminjaman | database (+ mail opsional) |
| `loan.overdue` | Pemohon, PJ peminjam, PJ pemilik | database (+ mail opsional) |
| `disposal.recommend_requested` | Teknisi bidang terkait | database (+ mail opsional) |
| `disposal.approved` | Admin Aset | database (+ mail opsional) |
| `disposal.rejected` | Pengusul penghapusan | database (+ mail opsional) |
| `warranty.expiring` | Admin Aset | database (+ mail opsional) |
| `contract.expiring` | Admin Aset | database (+ mail opsional) |

### Frontend
- [x] `Contracts/Index`, `Form`, `Show`: daftar kontrak + filter aktif/akan berakhir/berakhir, daftar aset garansi akan habis, form CRUD, dan detail kontrak.
- [x] `Assets/Show`: kartu Kontrak Servis Terkait.
- [x] `NotificationBell`: dropdown 10 terbaru, waktu relatif, polling 60 detik, tombol tandai semua dibaca, dan tautan "Lihat semua notifikasi".
- [x] `Notifications/Index`: halaman pusat notifikasi dengan filter Semua / Belum Dibaca.
- [x] `Profile/Edit`: bagian Preferensi Notifikasi Email per tipe.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | Aset garansi 45 hari lagi menampilkan badge `GARANSI_HAMPIR_HABIS` & notifikasi Admin Aset | **Pass** | Terbukti di `ContractAndNotificationTest` dan `/contracts` + `php artisan warranty:check`. |
| 2 | Tiket baru memunculkan notifikasi di lonceng teknisi bidang terkait (polling ≤ 60 detik) | **Pass** | Terbukti di `TicketLifecycleTest` dan `NotificationBell` polling 60 detik. |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 231 passed (1235 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/ContractsNotifications/ContractAndNotificationTest.php` (3 tes) | Otorisasi CRUD kontrak (`ADMIN_ASET` saja) & validasi tanggal, `warranty:check` idempoten H-60, preferensi email per tipe, dan isolasi baca/tandai notifikasi milik sendiri (404 untuk milik user lain). |

## 6. Perubahan Database
- `2026_12_11_123929_create_service_contracts_table.php`: tabel `service_contracts`, `asset_service_contract`, kolom `last_warranty_warned_on` di `assets`, dan kolom `notification_preferences` di `users`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET/POST/PUT | `/contracts`, `/contracts/create`, `/contracts/{contract}` | `contracts.*` | `contract.view` / `contract.manage` | `Contracts/Index`, `Form`, `Show` |
| GET | `/notifications` | `notifications.index` | auth | `Notifications/Index` |
| PATCH | `/profile/notifications` | `profile.notifications.update` | auth | `Profile/Edit` |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Kelola kontrak & terima peringatan garansi |
| Semua role | `*` | Halaman `/notifications` & `/profile` preferensi email |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- Pengiriman notifikasi di `NotificationDispatcher::send()` dibungkus `try/catch` agar kegagalan konfigurasi SMTP/mail tidak menggagalkan transaksi bisnis utama.

## 10. Perubahan di Luar Cakupan
- `app/Http/Controllers/Tickets/TicketController.php`: memperluas pemeriksaan garansi aktif agar turut membaca `service_contracts` aktif.
