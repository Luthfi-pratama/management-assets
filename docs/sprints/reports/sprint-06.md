# Laporan Sprint 06 — Mesin Persetujuan, Mutasi & Peminjaman

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Mesin persetujuan berjenjang (`ApprovalService`) telah dibangun untuk mendukung persetujuan 1 tahap (`PEJABAT`) maupun 2 tahap berurutan (`PEJABAT` → `MANAJEMEN` bila nilai perolehan `>= approval.management_threshold`), lengkap dengan larangan menyetujui diri sendiri (`SelfApprovalNotAllowed`), dukungan delegasi aktif (`on_behalf_of_id`), serta perintah pengingat `approvals:remind`. Di atasnya, modul Mutasi Permanen (beserta Berita Acara PDF via `barryvdh/laravel-dompdf`) dan modul Peminjaman Sementara antar unit (beserta visibilitas sementara peminjam & perintah `loans:check-overdue`) telah selesai dan terverifikasi.

## 2. Checklist Lingkup

### Backend
- [x] Migrasi + model `approvals`, `mutations`, `loans`; enum `ApprovalStep`, `ApprovalDecision`, `MutationStatus`, `LoanStatus`.
- [x] `ApprovalService`: `createSteps`, `checkEligibility`, `decide` (urutan berjenjang, delegasi aktif, larangan diri sendiri `SelfApprovalNotAllowed`, event `ApprovalCompleted`).
- [x] Perintah `approvals:remind` (harian `08:00`) dan halaman antrean persetujuan `/approvals` + badge dinamis di sidebar.
- [x] Mutasi (`MUT/YYYY/MM/0001`): pengajuan untuk aset `SIAP_PAKAI`, proses oleh Admin Aset (`DALAM_MUTASI`, satu unit langsung siap terima, lintas unit lewat `ApprovalService`), konfirmasi terima oleh PJ unit tujuan (update `room_id`/`unit_id`, tutup & buat `asset_location_histories`, aset → `SIAP_PAKAI`), pembatalan/penolakan mengembalikan aset, dan unduh PDF Berita Acara Serah Terima.
- [x] Peminjaman (`PJM/YYYY/MM/0001`): pengajuan unit lain, keputusan oleh PJ unit pemilik, serah terima (`DIPINJAM`, `unit_id` tetap, visibilitas sementara untuk unit peminjam di `Asset::visibleTo` & `AssetPolicy`/`TicketPolicy`), konfirmasi pengembalian + kondisi fisik, dan perintah `loans:check-overdue`.
- [x] `DemoSeeder`: data demo mutasi lintas unit menunggu persetujuan dan peminjaman lewat tanggal kembali.

### Frontend
- [x] `Approvals/Index`: antrean persetujuan dengan badge delegasi `a.n. {pejabat}`, tombol Setujui (`ConfirmDialog`) & Tolak (`ReasonDialog`).
- [x] `Mutations/Index`, `Create`, `Show`: daftar + filter status, form bertingkat gedung → lantai → ruangan + template alasan, detail dengan `ApprovalStepper`, aksi Proses/Terima/Batalkan, dan unduh PDF Berita Acara.
- [x] `Loans/Index`, `Create`, `Show`: tab "Pinjaman Unit Saya" & "Permintaan Masuk", badge "Lewat tanggal kembali", aksi Setujui/Tolak/Serahkan/Konfirmasi Kembali.
- [x] `Assets/Show`: tab "Peminjaman" menampilkan daftar riwayat peminjaman aset.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | UAT-05: Mutasi lintas unit disetujui pejabat/manajemen → dikonfirmasi PJ tujuan → aset pindah & BA PDF tercetak; penolakan & pengaju=pejabat ditolak | **Pass** | Terbukti di `MutationAndApprovalTest` dan `/mutations` + `/approvals`. |
| 2 | UAT-06: Peminjaman antar unit → disetujui pemilik → lewat tanggal → pengingat → dikembalikan `SIAP_PAKAI` | **Pass** | Terbukti di `LoanTest` dan `/loans`. |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 223 passed (1151 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/ApprovalsMutationsLoans/MutationAndApprovalTest.php` (6 tes) | Mutasi satu unit tanpa approval, mutasi lintas unit `>=` ambang 2 langkah berurutan + PDF BA, larangan self-approval (403), delegasi aktif vs kedaluwarsa, penolakan wajib alasan & rollback aset, aset `DALAM_PERBAIKAN` ditolak, dan `approvals:remind`. |
| `tests/Feature/ApprovalsMutationsLoans/LoanTest.php` (1 tes) | Siklus penuh UAT-06: hanya pemilik yang bisa memutuskan (403 untuk peminjam), `unit_id` tetap, visibilitas sementara peminjam saat `DIPINJAM` & dicabut setelah kembali, dan `loans:check-overdue`. |

## 6. Perubahan Database
- `2026_12_11_122531_create_approvals_mutations_loans_tables.php`: tabel `approvals`, `mutations`, dan `loans`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET/POST | `/approvals`, `/approvals/{approval}/decide` | `approvals.index`, `approvals.decide` | `mutation.approve` / `disposal.approve` | `Approvals/Index` |
| GET/POST | `/mutations`, `/mutations/create`, `/mutations/{mutation}` | `mutations.*` | `mutation.view` / `request` / `process` / `receive` | `Mutations/Index`, `Create`, `Show` |
| GET | `/mutations/{mutation}/berita-acara` | `mutations.berita-acara` | `mutation.view` | PDF |
| GET/POST | `/loans`, `/loans/create`, `/loans/{loan}` | `loans.*` | `loan.view` / `request` / `decide` / `process` | `Loans/Index`, `Create`, `Show` |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Proses mutasi |
| `PENANGGUNG_JAWAB_UNIT` | `pj_unit`, `pj_igd` | Pengajuan & terima mutasi / peminjaman |
| `PEJABAT_PERSETUJUAN` | `pejabat` | Persetujuan tahap 1 |
| `MANAJEMEN` | `manajemen` | Persetujuan tahap 2 (`>=` Rp 100 jt) |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- Menambahkan `barryvdh/laravel-dompdf` sesuai daftar stack pada `docs/architecture.md` §1 untuk pencetakan PDF Berita Acara Serah Terima Mutasi.

## 10. Perubahan di Luar Cakupan
- `app/Models/Asset.php`, `app/Policies/AssetPolicy.php`, `app/Policies/TicketPolicy.php`: memperluas visibilitas aset ke unit peminjam selama status peminjaman `DIPINJAM`.
- `app/Http/Middleware/HandleInertiaRequests.php` & `resources/js/lib/navigation.ts`: mengaktifkan badge dinamis `pending_approvals` pada menu Persetujuan.
