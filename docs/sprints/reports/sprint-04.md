# Laporan Sprint 04 — Pelaporan Kerusakan & Corrective Maintenance

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Pelaporan Kerusakan & Corrective Maintenance telah selesai dibangun lengkap dengan penomoran otomatis `TKT/YYYY/MM/0001`, perhitungan tenggat SLA respons & penyelesaian berbasis jam kerja (`SlaService`, khusus `KRITIS` 24/7), perutean antrean teknisi sesuai bidang (`ELEKTROMEDIS`/`SARPRAS`/`IT`), serta alur status tiket hingga penutupan dan pembukaan kembali. Perubahan status operasional aset di setiap tahap dilakukan melalui `AssetStatusService`, dilengkapi perintah terjadwal `tickets:check-sla` dan `tickets:auto-close`, notifikasi database, serta integrasi tombol lapor dan tab riwayat servis di halaman detail aset.

## 2. Checklist Lingkup

### Backend
- [x] Enum `TicketStatus`, `Urgency`, `TicketUsability`, `TicketFunctionTestResult`; migrasi + model `tickets`, `ticket_status_histories`. Nomor `TKT/YYYY/MM/0001`.
- [x] `SlaService`: hitung `response_due_at` & `resolution_due_at` dari `settings.ticket.sla` + `work_hours` (`KRITIS` dihitung 24/7; lainnya jam kerja).
- [x] Buat tiket (`ticket.create`, PJ Unit & Staf Unit, aset dalam unitnya): aset, urgensi, gejala (min 10 karakter), `usability`, foto opsional; `technician_field` diambil dari sub-kategori aset; penolakan untuk aset `DIHAPUSKAN`/`DIUSULKAN_HAPUS`/`TERDAFTAR_DRAFT`; peringatan tiket aktif ganda dengan konfirmasi `force=true`; urgensi `KRITIS` atau `usability=TIDAK` otomatis mengubah aset `SIAP_PAKAI` menjadi `TIDAK_LAIK_PAKAI`.
- [x] Siklus tiket (`BARU → DITUGASKAN → DIKERJAKAN ⇄ (MENUNGGU_SUKU_CADANG | DI_VENDOR) → SELESAI → DITUTUP`, pembatalan dari `BARU`/`DITUGASKAN`, dan buka kembali `DITUTUP → DIKERJAKAN` ≤ `ticket.reopen_days`).
- [x] Penugasan mandiri (`claim`) oleh teknisi bidang sama atau penugasan oleh koordinator (`is_ticket_coordinator`) dengan pencatatan `responded_at`.
- [x] Mulai kerja (`DIKERJAKAN` → aset `DALAM_PERBAIKAN`), pencatatan diagnosa, tindakan, suku cadang, biaya, vendor, tanggal kirim/kembali vendor, serta peringatan masa garansi aset.
- [x] Selesai (`SELESAI`, khusus `TEKNISI_PEMELIHARAAN`) dengan wajib hasil uji fungsi (`LAIK`/`TIDAK_LAIK`) + kondisi akhir + lampiran opsional.
- [x] Konfirmasi pelapor/PJ Unit (`ticket.confirm`) → `DITUTUP` + perintah terjadwal `tickets:auto-close` & `tickets:check-sla`.
- [x] Notifikasi database via `NotificationDispatcher` (tiket baru, penugasan, selesai, eskalasi lewat SLA).
- [x] Riwayat servis aset pada tab "Servis" di detail aset.
- [x] `DemoSeeder`: 15 tiket demo dalam berbagai status termasuk tiket lewat SLA.

### Frontend
- [x] `Tickets/Index`: tab "Tiket Saya", "Antrean Bidang", "Dikerjakan Saya", "Semua Tiket", filter status/urgensi/SLA, badge `KRITIS` berdenyut, dan tampilan kartu mobile.
- [x] `Tickets/Create`: form lapor kerusakan mobile-first (dapat dibuka dari detail aset dengan aset terisi otomatis), tombol urgensi besar berwarna, kelayakan pakai, kamera/foto, dan peringatan tiket aktif ganda.
- [x] `Tickets/Show`: informasi laporan & SLA, peringatan garansi, `Timeline` riwayat status, form kerja teknisi, dialog uji fungsi selesai, `ConfirmDialog` konfirmasi, dan `ReasonDialog` pembatalan/buka kembali.
- [x] `Assets/Show`: tombol "Laporkan Kerusakan" dan daftar riwayat tiket di tab "Servis".
- [x] Badge hitungan sidebar "Tiket Kerusakan" dinamis dari `HandleInertiaRequests`.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | UAT-03: Staf ICU lapor kerusakan → masuk antrean teknisi elektromedis (bukan IT) → ambil, kerjakan, selesaikan LAIK → PJ ICU konfirmasi → aset kembali `SIAP_PAKAI` | **Pass** | Terbukti otomatis di `TicketLifecycleTest` dan dapat diuji manual via `/tickets/create` (`staf_unit` → `teknisi` → `pj_unit`). |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 211 passed (1058 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Unit/SlaServiceTest.php` (2 tes) | Perhitungan SLA 24/7 untuk `KRITIS` dan lintas jam kerja/akhir pekan untuk non-`KRITIS`. |
| `tests/Feature/Tickets/TicketLifecycleTest.php` (7 tes) | Alur penuh UAT-03, pembatasan unit (403), otorisasi konfirmasi & penyelesaian ke `SIAP_PAKAI`, transisi status tidak sah, efek `KRITIS`/`TIDAK` ke `TIDAK_LAIK_PAKAI`, peringatan tiket ganda, command `tickets:check-sla` & `tickets:auto-close` dengan `travel()`, dan batas hari reopen. |

## 6. Perubahan Database
- `2026_12_11_121113_create_tickets_table.php`: tabel `tickets` (`number`, `asset_id`, `reporter_id`, `urgency`, `symptom`, `usability`, `status`, `technician_field`, `assigned_to`, SLA & work fields) dan `ticket_status_histories`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/tickets` | `tickets.index` | `ticket.view` | `Tickets/Index` |
| GET/POST | `/tickets/create`, `/tickets` | `tickets.create` / `tickets.store` | `ticket.create` | `Tickets/Create` |
| GET | `/tickets/{ticket}` | `tickets.show` | `ticket.view` | `Tickets/Show` |
| POST | `/tickets/{ticket}/claim` | `tickets.claim` | `ticket.process` | — |
| POST | `/tickets/{ticket}/assign` | `tickets.assign` | `ticket.process` (koordinator) | — |
| POST | `/tickets/{ticket}/start` | `tickets.start` | `ticket.process` | — |
| POST | `/tickets/{ticket}/work` | `tickets.work` | `ticket.process` | — |
| POST | `/tickets/{ticket}/complete` | `tickets.complete` | `ticket.process` | — |
| POST | `/tickets/{ticket}/confirm` | `tickets.confirm` | `ticket.confirm` | — |
| POST | `/tickets/{ticket}/reopen` | `tickets.reopen` | `ticket.create` / `ticket.confirm` | — |
| POST | `/tickets/{ticket}/cancel` | `tickets.cancel` | `ticket.create` / `ticket.confirm` / koordinator | — |
| GET | `/tickets/{ticket}/attachments/{attachment}` | `tickets.attachments.download` | `ticket.view` | — |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `STAF_UNIT` | `staf_unit` | Unit ICU (buat tiket) |
| `PENANGGUNG_JAWAB_UNIT` | `pj_unit` | Unit ICU (konfirmasi & tutup tiket) |
| `TEKNISI_PEMELIHARAAN` | `teknisi` | Bidang Elektromedis |
| `TEKNISI_PEMELIHARAAN` | `teknisi_it` | Bidang IT + Koordinator Tiket |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- Penolakan pembuatan tiket juga diterapkan pada aset berstatus `TERDAFTAR_DRAFT` (selain `DIHAPUSKAN` dan `DIUSULKAN_HAPUS`) agar aset yang belum diterima/ditempatkan tidak dilaporkan rusak.
- Saat tiket yang sebelumnya mengubah aset ke `TIDAK_LAIK_PAKAI` dibatalkan oleh pelapor/PJ, sistem mengembalikan status aset ke `SIAP_PAKAI` atas nama sistem (`changed_by = null`) sesuai aturan `AssetStatusService`.

## 10. Perubahan di Luar Cakupan
- `resources/js/components/app/sidebar.tsx` & `app/Http/Middleware/HandleInertiaRequests.php`: mengganti angka badge statis `3` menjadi badge dinamis `badges.unread_tickets`.
- `resources/js/components/display/status-badge.tsx`: menambahkan efek `animate-pulse` pada titik badge urgensi `KRITIS` sesuai `design.md` §2.4.
