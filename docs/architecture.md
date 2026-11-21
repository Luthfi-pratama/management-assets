# ARCHITECTURE.md — Desain Sistem SIM-Aset RSUD

> Sumber kebutuhan: `prd_sistem_manajemen_aset_rsud.md` (v1.1). Bila dokumen ini bertentangan dengan PRD, **PRD menang** dan agent wajib melaporkannya di laporan sprint.

## 1. Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| Bahasa / Runtime | PHP 8.4, Node.js 24 |
| Framework | **Laravel 13** + **Breeze (React + TypeScript)** dengan Inertia, Tailwind CSS v3 (`tailwind.config.js` memetakan token `design.md`), komponen gaya shadcn/ui (Radix) — *disesuaikan dengan hasil Sprint 00* |
| Database | **MySQL 8** (Laragon di lingkungan dev). Tes otomatis memakai **SQLite in-memory** |
| RBAC | `spatie/laravel-permission` |
| Audit log | `spatie/laravel-activitylog` |
| Excel/CSV | `maatwebsite/excel` |
| PDF | `barryvdh/laravel-dompdf` |
| QR code | `simplesoftwareio/simple-qrcode` (SVG) |
| Backup | `spatie/laravel-backup` |
| Antrean & jadwal | Laravel Queue (driver `database`) + Laravel Scheduler |
| Notifikasi | Laravel Notifications (channel `database`, `mail` opsional) |
| Tes | **Pest** (Feature + Unit) |
| Kualitas kode | Laravel Pint, ESLint, Prettier, `tsc --noEmit` |
| Lingkungan dev | Windows + Laragon, `php artisan serve` + `npm run dev` |

## 2. Struktur Backend

```
app/
├── Enums/                    # AssetStatus, AssetCondition, TicketStatus, Urgency, TechnicianField, ...
├── Models/
├── Http/
│   ├── Controllers/<Modul>/  # controller tipis, satu per resource
│   ├── Requests/<Modul>/     # validasi (pesan Bahasa Indonesia)
│   └── Middleware/
├── Policies/                 # otorisasi per model, termasuk pembatasan unit
├── Services/                 # logika bisnis (lihat §5)
├── Actions/                  # aksi satu-tujuan bila perlu (mis. ApproveMutation)
├── Notifications/
├── Exports/  Imports/        # Laravel Excel
├── Console/Commands/         # job terjadwal
└── Support/                  # helper: Money, NumberGenerator, Settings
database/
├── migrations/
├── factories/
└── seeders/                  # RoleSeeder, MasterDataSeeder, DemoSeeder (data pilot)
lang/id/                      # validation.php, pesan UI backend
tests/
├── Feature/<Modul>/
└── Unit/
```

**Aturan arsitektur:**
1. Controller **tidak** mengandung logika bisnis — panggil Service/Action.
2. **Semua** perubahan status/kondisi aset lewat `AssetStatusService::transition()` (lihat §5.1). Tidak boleh `$asset->update(['status' => ...])` di tempat lain. Tes arsitektur (Pest `arch()`) memastikannya.
3. Setiap aksi tulis dicek oleh **Policy** (`$this->authorize()` / `can` middleware).
4. Data per unit dibatasi oleh **scope** `Asset::visibleTo(User $user)` — dipakai di seluruh query daftar/laporan.
5. Operasi multi-tabel dibungkus `DB::transaction()`.
6. **Tidak ada hard delete** untuk aset & transaksi. Master data memakai `is_active`.
7. Nomor dokumen dibangkitkan oleh `NumberGenerator` dengan format `{PREFIX}/{YYYY}/{MM}/{0001}` (mis. `TKT/2026/11/0001`), reset per bulan, aman dari *race condition* (lock).
8. Uang disimpan `decimal(18,2)`; tanggal disimpan UTC, ditampilkan `Asia/Jakarta`.

## 3. Model Data (Ringkas)

> Kolom standar `id`, `created_at`, `updated_at` tidak ditulis. `FK` = foreign key.

### 3.1 Pengguna & Organisasi
| Tabel | Kolom penting |
| :--- | :--- |
| `users` | name, username (unik), email (unik), nip, phone, password, is_active, must_change_password, failed_login_attempts, locked_until, last_login_at, technician_field (nullable enum `TechnicianField`), is_ticket_coordinator (bool) |
| `unit_user` | user_id FK, unit_id FK |
| `roles`, `permissions`, … | dari spatie |
| `delegations` | delegator_id FK users, delegate_id FK users, starts_on, ends_on, reason, is_active |
| `buildings` | code, name, is_active |
| `floors` | building_id FK, name, level, is_active |
| `units` | code, name, head_user_id (nullable FK), is_active |
| `rooms` | floor_id FK, unit_id FK, code, name, is_active |

### 3.2 Master Data
| Tabel | Kolom penting |
| :--- | :--- |
| `asset_categories` | code (`MEDIS`/`NON_MEDIS`/`FASILITAS`), name, inventory_prefix (`MED`/`NMD`/`FAS`, untuk token `{CAT}`) — tetap 3 baris, tidak bisa ditambah |
| `asset_subcategories` | category_id FK, code, name, default_useful_life_months, pm_interval_months (nullable), requires_calibration (bool), calibration_interval_months (nullable), technician_field, is_active |
| `bmd_codes` | code (unik), name, default_useful_life_months (nullable), is_active |
| `brands` | name, is_active |
| `vendors` | name, contact_person, phone, email, address, services (text), is_active |
| `funding_sources` | code (`APBD`/`BLUD`/`DAK`/`HIBAH`/`LAINNYA`), name |
| `reason_templates` | context (`MUTASI`/`PENOLAKAN`/`PENGHAPUSAN`/`PEMBATALAN`), text, is_active |
| `settings` | key (unik), value (json) — lihat §6 |
| `pm_checklist_templates` | subcategory_id FK, name, items (json: `[{label, type: 'check'|'text'|'number'}]`) |

### 3.3 Aset
| Tabel | Kolom penting |
| :--- | :--- |
| `assets` | inventory_code (unik), name, subcategory_id FK, bmd_code_id FK, brand_id FK, model, serial_number, room_id FK, unit_id FK, acquisition_date, acquisition_value, residual_value (default 0), useful_life_months, funding_source_id FK, contract_number, vendor_id (nullable FK), warranty_starts_on, warranty_ends_on, permit_number (AKL/AKD), risk_class, requires_calibration, manufacture_year, parent_asset_id (nullable FK self), **status** (`AssetStatus`), **condition** (`AssetCondition`), is_extracomptable, photo_path, cancelled_at, cancelled_reason, created_by FK. Unik gabungan: (brand_id, serial_number) bila serial tidak kosong |
| `asset_status_histories` | asset_id, from_status, to_status, from_condition, to_condition, reason, changed_by (nullable = sistem), source_type, source_id (morph: Ticket, Mutation, …) |
| `asset_location_histories` | asset_id, room_id, unit_id, started_at, ended_at (nullable), source_type, source_id |
| `attachments` | attachable_type, attachable_id (morph), category (`FOTO`/`BAST`/`MANUAL`/`SERTIFIKAT`/`BERITA_ACARA`/`LAINNYA`), path, original_name, mime, size, uploaded_by |
| `label_prints` | asset_id, printed_by, is_reprint, reason (nullable) |
| `asset_imports` | file_path, uploaded_by, total_rows, success_rows, failed_rows, errors (json), status |

### 3.4 Penerimaan
| Tabel | Kolom penting |
| :--- | :--- |
| `asset_receipts` | number, bast_number, received_on, vendor_id, funding_source_id, contract_number, notes, status (`DRAF`/`MENUNGGU_UJI_FUNGSI`/`MENUNGGU_KONFIRMASI_UNIT`/`SELESAI`), created_by |
| `asset_receipt_items` | receipt_id FK, asset_id FK, requires_function_test, function_test_result (`LULUS`/`TIDAK_LULUS`/null), function_test_notes, tested_by, tested_at, confirmed_by, confirmed_at |

### 3.5 Tiket Kerusakan
| Tabel | Kolom penting |
| :--- | :--- |
| `tickets` | number, asset_id, reporter_id, urgency, symptom, usability (`YA`/`TERBATAS`/`TIDAK`), status (`TicketStatus`), technician_field, assigned_to (nullable), response_due_at, resolution_due_at, responded_at, started_at, completed_at, closed_at, cancelled_reason, diagnosis, action_taken, spare_parts, cost, vendor_id, sent_to_vendor_at, returned_from_vendor_at, function_test_result, reopened_count, is_sla_breached |
| `ticket_status_histories` | ticket_id, from_status, to_status, note, changed_by |

### 3.6 PM & Kalibrasi
| Tabel | Kolom penting |
| :--- | :--- |
| `maintenance_schedules` | asset_id, type (`PM`/`KALIBRASI`), interval_months, next_due_on, planned_executor (`INTERNAL`/`VENDOR`/`INSTITUSI_PENGUJI`), vendor_id, checklist_template_id, is_active |
| `maintenance_records` | schedule_id, asset_id, type, performed_on, executor_type, executor_name, vendor_id, result (`LULUS`/`LULUS_DENGAN_CATATAN`/`TIDAK_LULUS`), certificate_number, certificate_valid_until, checklist_answers (json), cost, notes, next_due_on, next_due_override_reason, performed_by, generated_ticket_id |

### 3.7 Peminjaman, Mutasi, Penghapusan, Persetujuan
| Tabel | Kolom penting |
| :--- | :--- |
| `loans` | number, asset_id, owner_unit_id, borrower_unit_id, borrower_room_id, requested_by, reason, starts_on, due_on, status (`DIAJUKAN`/`DISETUJUI`/`DITOLAK`/`DIPINJAM`/`DIKEMBALIKAN`/`DIBATALKAN`), decided_by, decided_at, decision_reason, handed_over_at, returned_at, return_condition, return_notes |
| `mutations` | number, asset_id, from_room_id, from_unit_id, to_room_id, to_unit_id, reason, is_cross_unit, requires_management, status (`DIAJUKAN`/`DISETUJUI`/`DITOLAK`/`DITERIMA`/`DIBATALKAN`), requested_by, previous_status, received_by, received_at |
| `disposals` | number, reason_type (`RUSAK_BERAT`/`TIDAK_EKONOMIS`/`HILANG`/`USANG`/`LAINNYA`), description, status (`DRAF`/`MENUNGGU_REKOMENDASI_TEKNIS`/`DIAJUKAN`/`DISETUJUI`/`DITOLAK`), requires_management, proposed_by, sk_number, sk_date, follow_up_type (`PEMUSNAHAN`/`PENJUALAN`/`HIBAH`/`LAINNYA`), follow_up_notes |
| `disposal_items` | disposal_id, asset_id, previous_status, book_value_at_proposal, technical_recommendation, recommended_by, recommended_at |
| `approvals` | approvable_type, approvable_id (morph: Mutation, Disposal), step (`PEJABAT`/`MANAJEMEN`), sequence, approver_id, on_behalf_of_id (nullable, delegasi), decision (`MENUNGGU`/`DISETUJUI`/`DITOLAK`), reason, decided_at |

### 3.8 Stock Opname, Kontrak
| Tabel | Kolom penting |
| :--- | :--- |
| `stock_opnames` | number, name, period_start, period_end, scope (json: unit_ids, room_ids, category_ids), status (`DRAF`/`BERJALAN`/`REKONSILIASI`/`DITUTUP`), created_by, closed_by, closed_at, signed_by |
| `stock_opname_items` | stock_opname_id, asset_id, expected_room_id, found_room_id, result (`BELUM_DICEK`/`SESUAI`/`LOKASI_LAIN`/`TIDAK_DITEMUKAN`), condition_found, label_ok (bool), checked_by, checked_at, follow_up (`TIDAK_ADA`/`MUTASI`/`CETAK_ULANG_LABEL`/`USULAN_HAPUS`), follow_up_ref |
| `stock_opname_findings` | stock_opname_id, room_id, description, photo_path, created_by (aset tanpa label/tidak terdaftar) |
| `service_contracts` | number, vendor_id, starts_on, ends_on, scope, value, notes, is_active |
| `asset_service_contract` | asset_id, service_contract_id |

### 3.9 Sistem
`notifications` (Laravel), `activity_log` (spatie), `jobs`, `failed_jobs`, `sessions`, `cache`.

## 4. Enum Utama

```php
enum AssetStatus: string {
  case TERDAFTAR_DRAFT = 'TERDAFTAR_DRAFT'; case SIAP_PAKAI = 'SIAP_PAKAI';
  case DALAM_PERBAIKAN = 'DALAM_PERBAIKAN'; case TIDAK_LAIK_PAKAI = 'TIDAK_LAIK_PAKAI';
  case DALAM_MUTASI = 'DALAM_MUTASI'; case DIPINJAM = 'DIPINJAM';
  case DIUSULKAN_HAPUS = 'DIUSULKAN_HAPUS'; case DIHAPUSKAN = 'DIHAPUSKAN';
}
enum AssetCondition: string { case BAIK='BAIK'; case RUSAK_RINGAN='RUSAK_RINGAN'; case RUSAK_BERAT='RUSAK_BERAT'; }
enum Urgency: string { case RENDAH='RENDAH'; case SEDANG='SEDANG'; case TINGGI='TINGGI'; case KRITIS='KRITIS'; }
enum TechnicianField: string { case ELEKTROMEDIS='ELEKTROMEDIS'; case SARPRAS='SARPRAS'; case IT='IT'; }
enum TicketStatus: string {
  case BARU='BARU'; case DITUGASKAN='DITUGASKAN'; case DIKERJAKAN='DIKERJAKAN';
  case MENUNGGU_SUKU_CADANG='MENUNGGU_SUKU_CADANG'; case DI_VENDOR='DI_VENDOR';
  case SELESAI='SELESAI'; case DITUTUP='DITUTUP'; case DIBATALKAN='DIBATALKAN';
}
```
Setiap enum memiliki method `label(): string` (Bahasa Indonesia). Mirror TypeScript di `resources/js/types/enums.ts`.

## 5. Service Inti

### 5.1 `AssetStatusService`
```php
transition(Asset $asset, AssetStatus $to, User|null $by, string $reason, ?Model $source = null, ?AssetCondition $condition = null): void
```
* Memvalidasi transisi terhadap **peta transisi** PRD §3.2 dan role pelaku; transisi tidak sah → `InvalidAssetTransition` (ditampilkan sebagai pesan error ramah).
* Menulis `asset_status_histories` + activity log dalam satu transaksi.
* Peta transisi (kunci = dari, nilai = tujuan yang sah):

| Dari | Tujuan sah |
| :--- | :--- |
| TERDAFTAR_DRAFT | SIAP_PAKAI |
| SIAP_PAKAI | DALAM_PERBAIKAN, TIDAK_LAIK_PAKAI, DALAM_MUTASI, DIPINJAM, DIUSULKAN_HAPUS |
| DALAM_PERBAIKAN | SIAP_PAKAI, TIDAK_LAIK_PAKAI |
| TIDAK_LAIK_PAKAI | SIAP_PAKAI, DALAM_PERBAIKAN, DIUSULKAN_HAPUS |
| DALAM_MUTASI | SIAP_PAKAI |
| DIPINJAM | SIAP_PAKAI |
| DIUSULKAN_HAPUS | DIHAPUSKAN, *(status sebelumnya — saat ditolak)* |
| DIHAPUSKAN | — (final) |

* Hanya role `TEKNISI_PEMELIHARAAN` (atau sistem atas hasil kalibrasi/PM lulus) yang boleh ke `SIAP_PAKAI` dari `DALAM_PERBAIKAN`/`TIDAK_LAIK_PAKAI`.

### 5.2 Service lain
| Service | Tanggung jawab |
| :--- | :--- |
| `ApprovalService` | Membuat langkah persetujuan (PEJABAT, + MANAJEMEN bila nilai ≥ ambang), memproses keputusan, cek larangan menyetujui diri sendiri, resolusi delegasi aktif |
| `NumberGenerator` | Nomor dokumen unik per prefix & bulan |
| `InventoryCodeGenerator` | Kode inventaris sesuai format di `settings` |
| `SlaService` | Hitung `response_due_at`/`resolution_due_at` per urgensi & jam kerja |
| `MaintenanceScheduler` | Bangkitkan jadwal awal, hitung jatuh tempo berikutnya |
| `DepreciationCalculator` | Nilai buku garis lurus per tanggal (lihat Sprint 10) |
| `NotificationDispatcher` | Titik tunggal pengiriman notifikasi |
| `Settings` (`App\Support\Settings`) | Baca/tulis tabel `settings` dengan cache; default di kode, tabel hanya berisi nilai yang diubah; `normalize()` meng-cast nilai form ke tipe setting |
| `MasterDataRegistry` (`App\Support\MasterData`) | Definisi 12 jenis master data (field, validasi, kolom) untuk satu controller/halaman generik; jenis baru = satu kelas `MasterResource` |
| `UserAccountService` | Buat/ubah/nonaktifkan akun, reset kata sandi sementara, penjaga Super Admin terakhir |

## 6. Konfigurasi (`settings`) & Nilai Default

| Key | Default |
| :--- | :--- |
| `approval.management_threshold` | `100000000` (Rp) |
| `approval.reminder_after_workdays` | `3` |
| `maintenance.warning_days` | `[30, 7]` |
| `warranty.warning_days` | `60` |
| `ticket.sla` | `{KRITIS:{response_min:30, resolve_hours:24}, TINGGI:{response_min:120, resolve_hours:72}, SEDANG:{response_min:480, resolve_hours:120}, RENDAH:{response_min:1440, resolve_hours:240}}` |
| `ticket.auto_close_workdays` | `3` |
| `ticket.reopen_days` | `7` |
| `asset.inventory_code_format` | `{CAT}-{YYYY}-{SEQ:5}` (mis. `MED-2026-00012`) |
| `asset.capitalization_threshold` | `1000000` (Rp) — **konfirmasi keuangan** |
| `depreciation.period` | `MONTHLY` (`MONTHLY`/`SEMESTER`/`YEARLY`) — **konfirmasi keuangan** |
| `work_hours` | `{start:'07:30', end:'16:00', days:[1,2,3,4,5]}` |
| `security.max_login_attempts` | `5` |
| `security.lockout_minutes` | `15` |

> Batas waktu sesi **tidak** ada di tabel ini: diatur `SESSION_LIFETIME` di `.env` (30 menit), karena sesi dimulai sebelum setting dapat dibaca.
| `organization.name` / `organization.address` | `RSUD` / `''` — kop laporan & label |

## 7. Role & Permission

Role: `SUPER_ADMIN`, `ADMIN_ASET`, `PENANGGUNG_JAWAB_UNIT`, `STAF_UNIT`, `TEKNISI_PEMELIHARAAN`, `PEJABAT_PERSETUJUAN`, `MANAJEMEN`, `AUDITOR`.

Permission berformat `<modul>.<aksi>`. Daftar lengkap & pemetaan role → permission **wajib** dibuat di `RoleSeeder` sesuai PRD §2.1:

```
master.view  master.manage  user.manage  settings.manage
asset.view  asset.view_all  asset.create  asset.update  asset.update_technical  asset.import  asset.label_print  asset.cancel
receipt.view  receipt.manage  receipt.function_test  receipt.confirm
ticket.view  ticket.create  ticket.process  ticket.confirm
maintenance.view  maintenance.schedule  maintenance.record
loan.view  loan.request  loan.decide  loan.process
mutation.view  mutation.request  mutation.process  mutation.approve  mutation.receive
disposal.view  disposal.propose  disposal.recommend  disposal.approve
opname.view  opname.manage  opname.check  opname.sign
contract.view  contract.manage
report.asset  report.unit  report.service  report.executive  report.export
audit.view  audit.export
dashboard.executive
```
* `asset.view_all` = boleh melihat semua unit (Admin Aset, Teknisi, Pejabat, Manajemen, Auditor, Super Admin). Tanpanya, data dibatasi ke unit milik user.
* `AUDITOR` **tidak** memiliki permission tulis apa pun.

## 8. Rute & Konvensi Penamaan

* Rute web Inertia `routes/web.php` dipecah per modul: `routes/modules/<modul>.php`.
* Nama rute: `assets.index`, `assets.show`, `tickets.process`, `mutations.approve`, dst.
* URL Bahasa Inggris (`/assets`, `/tickets`), teks UI Bahasa Indonesia.
* URL publik QR: `/a/{inventory_code}` → redirect ke `assets.show` (wajib login).

## 9. Penjadwalan (Scheduler)

| Perintah | Jadwal | Fungsi |
| :--- | :--- | :--- |
| `maintenance:check-due` | harian 06:00 | Set penanda jatuh tempo, notifikasi H-30/H-7, ubah alat wajib kalibrasi yang lewat ke `TIDAK_LAIK_PAKAI` |
| `tickets:check-sla` | tiap 5 menit | Tandai tiket lewat SLA, eskalasi |
| `tickets:auto-close` | harian 01:00 | Tutup tiket `SELESAI` > N hari kerja |
| `approvals:remind` | harian 08:00 | Pengingat persetujuan tertunda |
| `loans:check-overdue` | harian 08:00 | Pengingat peminjaman lewat tanggal |
| `warranty:check` | harian 06:30 | Peringatan garansi/kontrak H-60 |
| `backup:run` / `backup:clean` | harian 23:00 / 23:30 | Backup DB & berkas |

## 10. Strategi Pengujian

* **Tiap sprint** wajib menyertakan tes Pest: (a) tes izin — role berhak vs tidak berhak (403), termasuk akses unit lain; (b) tes aturan bisnis & transisi status; (c) tes validasi form; (d) tes alur bahagia end-to-end modul.
* Factory untuk setiap model; `DemoSeeder` menghasilkan data pilot (3 unit, ±60 aset, user per role — kata sandi demo hanya di `.env.example`/seeder, bukan di kode produksi).
* Perintah verifikasi standar (harus lulus semua sebelum sprint dinyatakan selesai):
  ```
  composer test            # php artisan test
  vendor/bin/pint --test
  npm run lint
  npm run types            # tsc --noEmit
  npm run build
  ```
