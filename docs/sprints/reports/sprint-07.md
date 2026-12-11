# Laporan Sprint 07 — Usulan & Persetujuan Penghapusan Aset

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Usulan & Persetujuan Penghapusan Aset telah selesai dibangun lengkap dari pembuatan draf multi-aset (`HPS/YYYY/MM/0001`), permintaan rekomendasi teknis ke teknisi bidang terkait, pengajuan persetujuan berjenjang melalui `ApprovalService`, hingga pencatatan SK Penghapusan dan tindak lanjut yang secara resmi mentransisikan aset ke status arsip permanen `DIHAPUSKAN` serta menonaktifkan jadwal pemeliharaannya. Aset berstatus `DIHAPUSKAN` terlindungi dari seluruh aksi tulis (ubah, mutasi, peminjaman, tiket) dan menampilkan banner informasi SK pada halaman detail aset.

## 2. Checklist Lingkup

### Backend
- [x] Enum `DisposalStatus`, `DisposalReasonType`, `DisposalFollowUpType`; migrasi + model `disposals`, `disposal_items`.
- [x] Draf (`disposal.propose`, Admin Aset): pilih aset `SIAP_PAKAI` atau `TIDAK_LAIK_PAKAI`, simpan `previous_status` dan `book_value_at_proposal` (sementara memakai `acquisition_value`, akan diperbarui dengan `DepreciationCalculator` pada Sprint 10).
- [x] Minta rekomendasi teknis → `MENUNGGU_REKOMENDASI_TEKNIS`, aset → `DIUSULKAN_HAPUS`, notifikasi ke teknisi bidang terkait.
- [x] Rekomendasi teknis per item (`disposal.recommend`, Teknisi, min 20 karakter + lampiran opsional); alasan `HILANG` dapat langsung diajukan tanpa rekomendasi teknis.
- [x] Ajukan (`DIAJUKAN`) → `ApprovalService::createSteps` (1 atau 2 langkah berdasarkan total nilai perolehan).
- [x] Ditolak → status `DITOLAK`, semua aset kembali ke `previous_status`.
- [x] Disetujui → wajib mengisi nomor & tanggal SK, bentuk tindak lanjut, dan unggah dokumen SK → aset → `DIHAPUSKAN` (oleh sistem) dan `maintenance_schedules` dinonaktifkan.
- [x] Berita Acara Usulan Penghapusan PDF (`disposals.berita-acara`).
- [x] `DemoSeeder`: 1 usulan penghapusan sampel pada status `MENUNGGU_REKOMENDASI_TEKNIS`.

### Frontend
- [x] `Disposals/Index`: daftar usulan penghapusan + pencarian & filter status.
- [x] `Disposals/Create`: pilih multi-aset dengan saran filter `RUSAK_BERAT` / `TIDAK_LAIK_PAKAI`, alasan, dan lampiran.
- [x] `Disposals/Show`: `ApprovalStepper`, form rekomendasi teknis inline per item untuk teknisi, form pencatatan SK setelah disetujui, serta unduh PDF Berita Acara.
- [x] `Assets/Show`: banner abu "Aset ini telah dihapuskan berdasarkan SK No. ... tanggal ...".
- [x] `Tickets/Show`: tombol "Usulkan Penghapusan" untuk Admin Aset pada tiket dengan hasil `TIDAK_LAIK`.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | UAT-08: Usulan penghapusan 2 aset rusak berat → rekomendasi teknisi → disetujui pejabat & manajemen → SK diisi → `DIHAPUSKAN` permanen & read-only | **Pass** | Terbukti di `DisposalTest` dan `/disposals`. |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 226 passed (1185 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/Disposals/DisposalTest.php` (3 tes) | Alur penuh UAT-08 dengan 2 langkah persetujuan (`>=` ambang), penolakan ajukan sebelum rekomendasi lengkap, pengisian SK sebelum `DIHAPUSKAN`, penolakan semua aksi tulis pada aset `DIHAPUSKAN`, penolakan aset `DALAM_MUTASI`, pengecualian rekomendasi untuk `HILANG`, rollback saat ditolak, dan pembatasan izin role. |

## 6. Perubahan Database
- `2026_12_11_123141_create_disposals_table.php`: tabel `disposals` dan `disposal_items`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET/POST | `/disposals`, `/disposals/create`, `/disposals/{disposal}` | `disposals.*` | `disposal.view` / `propose` | `Disposals/Index`, `Create`, `Show` |
| POST | `/disposals/{disposal}/request-recommendations` | `disposals.request-recommendations` | `disposal.propose` | — |
| POST | `/disposals/{disposal}/items/{item}/recommend` | `disposals.items.recommend` | `disposal.recommend` | — |
| POST | `/disposals/{disposal}/submit` | `disposals.submit` | `disposal.propose` | — |
| POST | `/disposals/{disposal}/finalize` | `disposals.finalize` | `disposal.propose` | — |
| GET | `/disposals/{disposal}/berita-acara` | `disposals.berita-acara` | `disposal.view` | PDF |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Buat draf, ajukan, dan finalisasi SK |
| `TEKNISI_PEMELIHARAAN` | `teknisi` | Isi rekomendasi teknis per item |
| `PEJABAT_PERSETUJUAN` | `pejabat` | Persetujuan tahap 1 |
| `MANAJEMEN` | `manajemen` | Persetujuan tahap 2 (`>=` Rp 100 jt) |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- `book_value_at_proposal` sementara diisi dengan `acquisition_value` sesuai catatan pada `AGENT.md` dan akan disempurnakan menggunakan `DepreciationCalculator` pada Sprint 10.
- Penambahan kolom `finalized_at` pada `disposals` membedakan usulan yang sudah `DISETUJUI` namun belum memiliki SK dari usulan yang sudah difinalisasi SK-nya.

## 10. Perubahan di Luar Cakupan
- `app/Http/Controllers/Assets/AssetController.php`, `resources/js/pages/Assets/Show.tsx`: menampilkan banner informasi SK Penghapusan pada aset berstatus `DIHAPUSKAN`.
- `app/Http/Controllers/Tickets/TicketController.php`, `resources/js/pages/Tickets/Show.tsx`: menambahkan tombol pintas "Usulkan Penghapusan" untuk Admin Aset pada tiket hasil `TIDAK_LAIK`.
