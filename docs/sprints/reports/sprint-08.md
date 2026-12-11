# Laporan Sprint 08 — Stock Opname (Inventarisasi Fisik)

**Tanggal selesai:** 2026-12-11  
**Commit / branch:** `master`  
**Status:** Selesai (menunggu review)

## 1. Ringkasan
Modul Stock Opname (Inventarisasi Fisik) telah selesai dibangun lengkap dari pembuatan sesi (`SO/YYYY/MM/0001`), pembekuan *snapshot* aset dalam cakupan saat sesi dimulai (`BERJALAN`), pemindaian/pengecekan lapangan yang menentukan hasil `SESUAI` atau `LOKASI_LAIN`, pencatatan temuan barang tanpa label, tahap `REKONSILIASI` yang menandai sisa `BELUM_DICEK` menjadi `TIDAK_DITEMUKAN` beserta tindak lanjut tertaut ke mutasi atau usulan penghapusan, hingga penutupan sesi (`DITUTUP`), penandatanganan Berita Acara (`opname.sign`), ekspor Excel, dan cetak PDF Berita Acara.

## 2. Checklist Lingkup

### Backend
- [x] Enum `StockOpnameStatus`, `StockOpnameItemResult`, `StockOpnameFollowUp`; migrasi + model `stock_opnames`, `stock_opname_items`, `stock_opname_findings`.
- [x] Buat sesi (`opname.manage`) + mulai (`BERJALAN`): *snapshot* aset dalam cakupan (kecuali `DIHAPUSKAN`/`TERDAFTAR_DRAFT`), pembatasan maksimal 1 sesi `BERJALAN` per unit.
- [x] Pengecekan (`opname.check`): PJ Unit hanya unitnya, Admin Aset semua; penentuan `SESUAI`/`LOKASI_LAIN`, kondisi fisik, dan status label QR; penolakan aset di luar cakupan.
- [x] Temuan barang tanpa label/tidak terdaftar (`stock_opname_findings`).
- [x] Rekonsiliasi (`REKONSILIASI`): sisa `BELUM_DICEK` → `TIDAK_DITEMUKAN`; penetapan tindak lanjut (`MUTASI`, `CETAK_ULANG_LABEL`, `USULAN_HAPUS`, `DICARI_ULANG`, `LOKASI_BENAR`) serta update kondisi fisik via `AssetStatusService::updateCondition()`.
- [x] Tutup (`DITUTUP`): validasi semua selisih/label rusak memiliki tindak lanjut; tanda tangan BA (`opname.sign`).
- [x] Berita Acara PDF (`stock-opnames.berita-acara`) dan ekspor Excel (`StockOpnameExport`).
- [x] `DemoSeeder`: 1 sesi stock opname berjalan untuk unit ICU.

### Frontend
- [x] `StockOpnames/Index`: daftar sesi dengan progress bar persentase pengecekan & filter status.
- [x] `StockOpnames/Create`: form buat sesi dengan pilihan cakupan unit & kategori.
- [x] `StockOpnames/Show`: `StatCard` ringkasan hasil, filter item per hasil, dropdown tindak lanjut per item selisih, daftar temuan, unduh BA PDF & Excel, serta tombol Tutup/Tandatangani BA.
- [x] `StockOpnames/Scan`: mode pindai mobile-first untuk input kode/QR, pilih ruangan, kondisi, status label QR, serta pencatatan temuan barang tanpa label.
- [x] `Assets/Show`: tombol "Tandai Ditemukan" saat ada sesi `BERJALAN` yang mencakup aset tersebut.

## 3. Kriteria Penerimaan
| No | Kriteria | Hasil | Cara membuktikan (langkah/URL/akun) |
| :---: | :--- | :---: | :--- |
| 1 | UAT-07: Sesi opname unit → pindai sesuai & lokasi lain, 1 tidak dicek → rekonsiliasi → tindak lanjut → tutup → BA PDF tercetak | **Pass** | Terbukti di `StockOpnameTest` dan `/stock-opnames`. |

## 4. Hasil Verifikasi Otomatis
```text
composer test           → Tests: 228 passed (1216 assertions)
vendor/bin/pint --test  → PASS
npm run lint            → 0 errors, 0 warnings
npm run types           → 0 errors
npm run build           → OK
php artisan migrate:fresh --seed → OK
```

## 5. Daftar Tes yang Ditulis
| Berkas tes | Yang diuji |
| :--- | :--- |
| `tests/Feature/StockOpnames/StockOpnameTest.php` (2 tes) | Alur penuh UAT-07: snapshot cakupan, penolakan sesi kedua `BERJALAN` pada unit sama, hasil `SESUAI`/`LOKASI_LAIN`, penolakan aset luar cakupan, rekonsiliasi ke `TIDAK_DITEMUKAN`, validasi tutup sesi sebelum tindak lanjut lengkap, pembuatan `Mutation` & `Disposal` tertaut, tanda tangan BA & PDF, serta pembatasan akses unit/auditor (403). |

## 6. Perubahan Database
- `2026_12_11_123539_create_stock_opnames_table.php`: tabel `stock_opnames`, `stock_opname_items`, dan `stock_opname_findings`.

## 7. Rute & Halaman Baru
| Metode | URL | Nama rute | Permission | Halaman |
| :--- | :--- | :--- | :--- | :--- |
| GET/POST | `/stock-opnames`, `/stock-opnames/create`, `/stock-opnames/{stockOpname}` | `stock-opnames.*` | `opname.view` / `manage` | `StockOpnames/Index`, `Create`, `Show` |
| GET/POST | `/stock-opnames/{stockOpname}/scan`, `/check`, `/findings` | `stock-opnames.scan`, `check`, `findings.store` | `opname.check` | `StockOpnames/Scan` |
| POST | `/stock-opnames/{stockOpname}/start`, `/reconcile`, `/close` | `stock-opnames.start`, `reconcile`, `close` | `opname.manage` | — |
| POST | `/stock-opnames/{stockOpname}/items/{item}/follow-up` | `stock-opnames.items.follow-up` | `opname.manage` | — |
| POST | `/stock-opnames/{stockOpname}/sign` | `stock-opnames.sign` | `opname.sign` | — |
| GET | `/stock-opnames/{stockOpname}/berita-acara`, `/export` | `stock-opnames.berita-acara`, `export` | `opname.view` | PDF / Excel |

## 8. Akun Demo untuk Pengujian
| Role | Username | Catatan data |
| :--- | :--- | :--- |
| `ADMIN_ASET` | `admin_aset` | Buat sesi, mulai, rekonsiliasi, tindak lanjut, tutup |
| `PENANGGUNG_JAWAB_UNIT` | `pj_unit` | Pengecekan aset ICU |
| `PEJABAT_PERSETUJUAN` | `pejabat` | Tanda tangan Berita Acara (`opname.sign`) |

(Kata sandi mengikuti `DEMO_PASSWORD` di `.env.example`.)

## 9. Asumsi & Keputusan
- Penambahan method `AssetStatusService::updateCondition()` untuk memperbarui kondisi fisik aset dari hasil stock opname tanpa mengubah status operasionalnya.
- Pada `StockOpnameFollowUp`, ditambahkan nilai `DICARI_ULANG` dan `LOKASI_BENAR` agar seluruh opsi tindak lanjut rekonsiliasi di `AGENT.md` terakomodasi secara eksplisit.

## 10. Perubahan di Luar Cakupan
- `app/Services/AssetStatusService.php`: penambahan `updateCondition()`.
- `app/Http/Controllers/Assets/AssetController.php` & `resources/js/pages/Assets/Show.tsx`: penambahan tombol "Tandai Ditemukan" bila aset termasuk sesi opname `BERJALAN`.
