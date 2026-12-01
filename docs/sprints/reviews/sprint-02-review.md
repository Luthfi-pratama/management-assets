# Review Sprint 02 — Data Aset, Impor, Label QR & Scan

## Review Ulang — 2026-12-01 (setelah perbaikan)

**Verdict: LULUS DENGAN CATATAN**

> **Catatan independensi:** perbaikan dikerjakan Claude atas permintaan pengguna, jadi review ulang ini tidak independen. Implementasi utama tetap dari Antigravity dan sudah diuji independen pada review awal di bawah.

| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 189/189 (831 assertions) |
| `vendor/bin/pint --test`, `npm run lint`, `npm run types`, `npm run build` | ✅ |
| `php artisan migrate:fresh --seed` | ✅ |

| Temuan | Status | Bukti |
| :--- | :---: | :--- |
| 02-01 Laporan & commit | ✅ | `docs/sprints/reports/sprint-02.md`, README, commit |
| 02-02 Tes gagal | ✅ | 189/189 lulus |
| 02-03 Pencarian 49 px | ✅ | Browser: 320 px di 1280 px, 343 px di 375 px, filter tidak terpotong; pencarian "ventilator" → 4 hasil; halaman Master Data tetap rapi |
| 02-04 Bentrok kode | ✅ | Coba ulang otomatis + tes baru |
| 02-05 Label huruf kecil | ✅ | Dikapitalkan |

**Catatan tersisa:** uji kamera di ponsel nyata via HTTPS; impor ≥ 500 baris; validasi langsung aset medis wajib dibatasi di Sprint 03.

---

## Review Awal

**Reviewer:** Claude  
**Tanggal:** 2026-12-01  
**Yang diuji:** working tree di atas `ef3e219` (Sprint 02 **belum di-commit**)  
**Verdict:** **PERLU PERBAIKAN** (fitur inti berfungsi baik; 3 temuan wajib, dua di antaranya proses)

> Ringkas: implementasi backend kuat — peta transisi status, pembatasan unit, impor dengan pratinjau, label QR, dan scan manual semuanya terbukti bekerja di HTTP & browser. Yang menahan kelulusan: **laporan sprint tidak ada / belum di-commit**, **2 tes gagal**, dan **kotak pencarian daftar aset tidak bisa dipakai** (lebar 49 px).

## 1. Hasil Verifikasi Otomatis
| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ❌ 185/187 lulus — 2 gagal (lihat 02-02) |
| `vendor/bin/pint --test` | ✅ |
| `npm run lint` | ✅ |
| `npm run types` | ✅ |
| `npm run build` | ✅ |
| `php artisan migrate:fresh --seed` | ✅ (62 aset demo di 3 unit) |

## 2. Kriteria Penerimaan (UAT-02) — diuji ulang
| No | Kriteria | Hasil | Bukti |
| :---: | :--- | :---: | :--- |
| 1 | Impor 50+ aset dari template (dengan baris error) | ✅ | File uji 55 baris dibuat dari template unduhan: pratinjau **52 valid / 3 error**, masing-masing dengan nomor baris & pesan jelas (sub-kategori tidak ada, tanggal masa depan, merek+seri ganda). Konfirmasi → 52 aset `TERDAFTAR_DRAFT`, kode urut unik `MED-2026-00025..00076`, 52 riwayat status & lokasi. Konfirmasi kedua ditolak (tidak ada duplikasi). |
| 2 | Input manual & cetak label 50×25 mm dan A4 | ✅ | Halaman cetak 50×25 & A4 tampil hitam-putih: QR, nama RS (dari setting), kode, nama aset, unit. QR berisi `APP_URL/a/{kode}` tanpa nilai perolehan. Cetak ulang wajib alasan (kode). Tombol cetak tidak diklik (membuka dialog OS). |
| 3 | Scan membuka detail aset | ⚠️ sebagian | Input kode manual `MED-2026-00030` → langsung membuka detail. Kamera tidak bisa diuji di panel browser (diblokir); halaman menampilkan pesan yang jelas & fallback manual. **Perlu uji di ponsel nyata via HTTPS.** |
| 4 | PJ ICU tidak dapat melihat aset IGD | ✅ | HTTP nyata sebagai `pj_unit`: `/assets/23` 403, `/a/MED-2025-00004` 403, `/assets/23/photo` 403, pencarian kode & nomor seri → `[]`. `staf_unit`: `acquisition_value` = null di semua baris. |

Tambahan yang dicek: halaman detail (badge status/kondisi/"Garansi Hampir Habis", timeline riwayat, tab), pencarian Ctrl K (hasil per nomor seri), tampilan kartu di 375 px, tanpa error konsol.

## 3. Temuan
| ID | Prioritas | Area | Temuan | Langkah reproduksi | Harapan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 02-01 | **WAJIB PERBAIKI** | Proses | Tidak ada `docs/sprints/reports/sprint-02.md`, status di `docs/sprints/README.md` tidak diperbarui, dan perubahan **tidak di-commit**, padahal diminta di prompt. Kemungkinan sesi terhenti sebelum langkah akhir. | `ls docs/sprints/reports`; `git status` | Laporan lengkap sesuai template (termasuk output DoD asli & catatan aturan validasi aset medis sementara), status README, commit `sprint 02: …`. |
| 02-02 | **WAJIB PERBAIKI** | Tes | 2 tes gagal: `auditor can read assets but is forbidden…` dan `validation rejects duplicate code…`. Penyebab: helper `validAssetPayload()` di `tests/Feature/Assets/AssetManagementTest.php:30` membuat kategori `MED` baru **setiap dipanggil**, sehingga panggilan kedua melanggar unique `inventory_prefix`. Bug di tes, bukan di aplikasi. | `php artisan test tests/Feature/Assets` | Pakai `AssetCategory::firstOrCreate(['code' => 'MEDIS'], [...])` (atau buat sekali di `beforeEach`). Semua tes lulus. |
| 02-03 | **WAJIB PERBAIKI** | UI / FR-02.3 | Kotak pencarian di toolbar Daftar Aset menyusut menjadi **49 px** (hanya ikon) di desktop maupun mobile karena berbagi baris dengan 6 filter; di 375 px filter "Semua unit" terpotong di tepi layar. Pencarian adalah fitur inti FR-02.3. | Buka `/assets` (lebar 1280 px atau 375 px) | Pencarian selebar penuh di baris sendiri (min. ±280 px di desktop, 100% di mobile); filter membungkus di bawahnya tanpa terpotong. |
| 02-04 | DISARANKAN | Data | `AssetService::create()` memanggil `InventoryCodeGenerator::generate()` **di luar** transaksi & lock, sehingga lock dilepas sebelum aset disimpan. Dua penyimpanan bersamaan bisa mendapat kode sama → error 500 dari unique constraint (tidak ada duplikasi data, tetapi gagal kasar). Impor sudah aman karena memakai `reservedCodes`. | Kode: `app/Services/AssetService.php:36` | Bungkus generate + insert dalam satu lock/transaksi, atau tangkap `UniqueConstraintViolationException` dan coba ulang sekali. |
| 02-05 | DISARANKAN | UX | Label atribut validasi di `AssetFormRequest` huruf kecil (mis. `'photo' => 'foto aset'`), sehingga pesan yang berawal `:attribute` tampil "foto aset wajib diisi". Sprint 01 menetapkan label berhuruf kapital. | Kirim form aset kosong | Kapitalkan semua label atribut. |
| 02-06 | CATATAN | Aturan bisnis | Draf **aset medis** saat ini bisa langsung "Validasi Siap Pakai" tanpa uji fungsi (contoh: `MED-2026-00030`). AGENT.md Sprint 02 mengizinkan ini **sementara** — **wajib** dibatasi di Sprint 03 (uji fungsi). | — | Catat di laporan Sprint 02; kerjakan di Sprint 03. |
| 02-07 | CATATAN | Kinerja | Pratinjau 55 baris selesai 0,7 detik. Persyaratan ≥ 500 baris tanpa timeout belum diuji pada skala itu. | — | Uji 500+ baris di Sprint 11 (dataset kinerja). |

## 4. Kesesuaian Desain
Halaman detail, label, scan, dan kartu mobile sesuai `design.md` (badge status/kondisi, tombol pill, timeline, bingkai scan oranye). Penyimpangan hanya pada toolbar daftar aset (02-03).

## 5. Kesimpulan & Langkah Berikutnya
Fitur Sprint 02 secara fungsional **sudah benar**. Perbaiki 02-01 s.d. 02-03 (perkiraan kecil), lalu Sprint 02 bisa dinyatakan lulus.

Prompt untuk Antigravity:
```
Baca AGENTS.md, lalu perbaiki semua temuan WAJIB PERBAIKI (dan sebisa mungkin DISARANKAN) di docs/sprints/reviews/sprint-02-review.md. Jalankan ulang semua perintah Definition of Done setelah perubahan terakhir, tulis docs/sprints/reports/sprint-02.md memakai docs/sprints/REPORT_TEMPLATE.md (isi juga bagian Perbaikan), perbarui status di docs/sprints/README.md, lalu commit dengan git add -A dan pesan "sprint 02: data aset, impor, label QR, scan".
```
