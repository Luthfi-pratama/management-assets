# Review Sprint 03 — Penerimaan Aset Baru (BAST, Uji Fungsi, Penempatan)

## Review Ulang — 2026-12-11 (setelah perbaikan)

**Verdict: LULUS**

> **Catatan independensi:** perbaikan dikerjakan Claude atas permintaan pengguna (kuota Antigravity habis), jadi review ulang ini tidak independen. Implementasi utama tetap dari Antigravity dan sudah diuji independen pada review awal di bawah.

| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 202/202 (1006 assertions) |
| `vendor/bin/pint --test`, `npm run lint`, `npm run types`, `npm run build` | ✅ |
| `php artisan migrate:fresh --seed` | ✅ |

| Temuan | Status | Bukti |
| :--- | :---: | :--- |
| 03-01 Item lintas unit bocor | ✅ | Detail & daftar penerimaan disaring per unit; tes BAST campuran ICU + IGD (PJ ICU hanya melihat 1 item, nomor seri IGD tidak ada di respons) |
| 03-02 Bidang teknisi | ✅ | Teknisi IT (koordinator sekalipun) ditolak 403 menguji alat medis; tes baru |
| 03-03 Retur ke vendor | ✅ | Aksi Retur + migrasi kolom retur; browser: item Tidak Lulus diretur → dokumen Selesai; tes baru |
| 03-04 Pesan 403 | ✅ | "Anda tidak berwenang melakukan tindakan ini."; tes baru |

**Catatan tersisa:** 03-05 (jalankan `php artisan queue:work` agar notifikasi terkirim; Supervisor di Sprint 11).

---

## Review Awal

**Reviewer:** Claude  
**Tanggal:** 2026-12-08  
**Commit yang diuji:** `e80be15` (Antigravity)  
**Verdict:** **PERLU PERBAIKAN** (1 temuan wajib, kecil; selebihnya berfungsi sangat baik)

> Ringkas: sprint ini rapi — laporan lengkap, di-commit, DoD lulus, alur BAST → uji fungsi → konfirmasi unit → `SIAP_PAKAI` + jadwal awal terbukti di browser dengan tiga akun. Satu kebocoran data lintas unit di halaman detail penerimaan harus ditutup sebelum lulus.

## 1. Hasil Verifikasi Otomatis (dijalankan ulang reviewer)
| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 198/198 (927 assertions) |
| `vendor/bin/pint --test` | ✅ |
| `npm run lint` | ✅ |
| `npm run types` | ✅ |
| `npm run build` | ✅ |
| `php artisan migrate:fresh --seed` | ✅ (2 BAST contoh: 1 `SELESAI`, 1 `MENUNGGU_UJI_FUNGSI`) |

## 2. Kriteria Penerimaan — diuji ulang di browser
| Langkah | Akun | Hasil |
| :--- | :--- | :--- |
| Buka `PNR/2026/12/0001` (Suction Pump IGD) | `teknisi` | ✅ Stepper di "Uji Fungsi", tombol Uji Fungsi tersedia |
| Pilih **Tidak Lulus** tanpa catatan | `teknisi` | ✅ Catatan menjadi wajib (tidak bisa disimpan) |
| Simpan **Lulus** + catatan | `teknisi` | ✅ Toast sukses; status → "Menunggu Konfirmasi Unit" |
| Buka penerimaan IGD | `pj_unit` (ICU) | ✅ 403 |
| Konfirmasi Terima | `pj_igd` | ✅ Dialog konfirmasi jelas → status "Selesai" |
| Cek data | — | ✅ Aset `SIAP_PAKAI`; riwayat `TERDAFTAR_DRAFT → SIAP_PAKAI` bersumber `AssetReceiptItem` oleh `pj_igd`; jadwal **PM 6 bulan** (Suction Pump tidak wajib kalibrasi — benar) |
| Notifikasi ke kepala unit | — | ✅ Terkirim setelah queue worker dijalankan (lihat 03-05) |

Penutupan catatan Sprint 02: aset medis/wajib kalibrasi tidak bisa lagi divalidasi langsung (`AssetPolicy::validate` + tes) ✅.

## 3. Temuan
| ID | Prioritas | Area | Temuan | Langkah reproduksi | Harapan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 03-01 | **WAJIB PERBAIKI** | Keamanan / RBAC | Halaman detail penerimaan mengirim **semua** item ke PJ Unit yang boleh membukanya. Pada BAST campuran (mis. 1 aset ICU + 1 aset IGD), PJ ICU ikut melihat aset IGD: nama, nomor seri, ruangan, **nilai perolehan**, dan hasil uji fungsi. Melanggar PRD §2 "PJ Unit hanya melihat unitnya" (UAT-01). | `AssetReceiptController@show` baris ±161: `$receipt->items->map(...)` tanpa filter unit | Untuk pengguna tanpa `asset.view_all`, hanya kirim item yang asetnya di unit pengguna (dan hitung ringkasan/jumlah item dari item yang terlihat). Tambahkan tes BAST campuran 2 unit. |
| 03-02 | DISARANKAN | Aturan bisnis | Uji fungsi bisa dilakukan teknisi **bidang apa pun** (mis. teknisi IT menguji ventilator). Laporan menyebut "sesuai bidangnya", tetapi policy `functionTest` tidak memeriksa `technician_field`; hanya notifikasinya yang per bidang. | `AssetReceiptPolicy::functionTest` | Batasi ke teknisi dengan `technician_field` = bidang sub-kategori aset (koordinator boleh semua), atau ubah klaim di laporan. |
| 03-03 | DISARANKAN | Aturan bisnis | BAST yang memiliki item `TIDAK_LULUS` tidak pernah bisa `SELESAI`, karena tidak ada aksi untuk mengeluarkan/meretur item setelah diajukan. Dokumen akan menggantung di "Menunggu Konfirmasi Unit". | Uji fungsi Tidak Lulus pada salah satu item | Tambahkan aksi "Retur ke vendor" (Admin Aset, alasan wajib) yang menutup item tanpa menjadikan aset `SIAP_PAKAI`, sehingga dokumen bisa selesai. |
| 03-04 | DISARANKAN | UX | Halaman 403 menampilkan pesan bawaan Inggris "This action is unauthorized." | Buka penerimaan unit lain | Tambah `lang/id.json` berisi terjemahan pesan otorisasi Laravel (mis. "Anda tidak berwenang melakukan tindakan ini."). |
| 03-05 | CATATAN | Operasional | Notifikasi memakai antrean (`ShouldQueue`, `QUEUE_CONNECTION=database`). Tanpa `php artisan queue:work`, notifikasi tidak pernah sampai (tes otomatis tidak menangkap ini karena memakai `Notification::fake()`). | Jalankan alur tanpa worker → tabel `notifications` kosong, 1 job tertunda | Dev: jalankan `php artisan queue:work` berdampingan dengan `php artisan serve`. Produksi: Supervisor (Sprint 11). |
| 03-06 | CATATAN | UX | Gelembung validasi bawaan browser ("Please fill out this field.") mengikuti bahasa browser; pesan validasi server sudah Bahasa Indonesia. | — | Tidak perlu tindakan. |

## 4. Kesesuaian Desain
Stepper persetujuan 4 tahap, drawer uji fungsi, dialog konfirmasi, badge status, dan toast sesuai `design.md`. Tidak ada error konsol.

## 5. Kesimpulan & Langkah Berikutnya
Perbaiki **03-01** (kecil: filter item per unit + tes), sebaiknya sekalian 03-02 s.d. 03-04, lalu Sprint 03 lulus.

Prompt untuk Antigravity:
```
Baca AGENTS.md, lalu perbaiki temuan WAJIB PERBAIKI 03-01 (dan sebisa mungkin 03-02, 03-03, 03-04) di docs/sprints/reviews/sprint-03-review.md. Tambahkan tes untuk tiap perbaikan. Jalankan ulang semua perintah Definition of Done setelah perubahan terakhir, isi bagian "Perbaikan" di docs/sprints/reports/sprint-03.md dengan output aslinya, lalu commit dengan git add -A dan pesan "sprint 03: perbaikan hasil review".
```
