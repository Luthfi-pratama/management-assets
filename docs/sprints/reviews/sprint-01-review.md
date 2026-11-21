# Review Sprint 01 — Master Data, Pengguna & Konfigurasi

**Reviewer:** Claude  
**Tanggal:** 2026-11-21  
**Commit yang diuji:** working tree di atas `a5fcad0` (belum di-commit)  
**Verdict:** **LULUS DENGAN CATATAN**

> **Catatan independensi:** sprint ini dikerjakan dan direview oleh Claude sendiri, jadi review ini **tidak independen**. Bukti di bawah berasal dari perintah yang dijalankan dan uji browser nyata, bukan dari laporan.

## 1. Hasil Verifikasi Otomatis
| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 104 lulus (457 assertions), 54 di antaranya tes baru sprint ini |
| `vendor/bin/pint --test` | ✅ |
| `npm run lint` | ✅ |
| `npm run types` | ✅ |
| `npm run build` | ✅ |
| `php artisan migrate:fresh --seed` | ✅ |

## 2. Kriteria Penerimaan (uji ulang)
| No | Kriteria | Hasil | Bukti |
| :---: | :--- | :---: | :--- |
| 1 | Kelola gedung → ruangan → unit, sub-kategori, vendor, user | ✅ | Browser: tambah sub-kategori "Pompa Uji" — pesan interval kalibrasi wajib tampil di field, lalu tersimpan + toast. Tes mencakup ruangan, lantai, unit, vendor. |
| 2 | User baru dipaksa ganti kata sandi | ✅ | Browser: buat `rina.perawat` → pesan "wajib dikaitkan ke minimal satu unit" saat unit kosong → tersimpan, dialog kata sandi sementara, status "Wajib ganti sandi". Tes login dengan kata sandi sementara → `force-change-password`. |
| 3 | Auditor read-only, POST manual → 403 | ✅ | Tes 12 jenis master + POST/PUT 403. |

Tambahan yang dicek di browser:
- Konfigurasi: ubah nama RS → tersimpan; audit log mencatat `created by super_admin ip=127.0.0.1` beserta nilai baru.
- Delegasi sebagai `pejabat` di lebar 375 px: pemberi terkunci ke diri sendiri, simpan berhasil, kartu "Berlaku" + tombol Batalkan.

## 3. Temuan
| ID | Prioritas | Area | Temuan | Usulan |
| :--- | :--- | :--- | :--- | :--- |
| 01-01 | DISARANKAN | Kebijakan | Penerima delegasi boleh pengguna aktif mana pun, termasuk Staf Unit. | Minta keputusan RSUD; bila perlu batasi di `DelegationRequest` sebelum Sprint 06 memakai delegasi untuk persetujuan. |
| 01-02 | CATATAN | Data | Kode barang BMD di seeder hanyalah contoh. | Impor kodefikasi resmi pemda sebelum pilot. |
| 01-03 | CATATAN | UI | Bilah gulir horizontal tab master data terlihat di Windows; ikon aksi di tabel pengguna kecil. | Kosmetik; rapikan di Sprint 11. |

Tidak ada temuan WAJIB PERBAIKI.

## 4. Kesesuaian Desain
Tab pill hitam/putih, tombol pill oranye, drawer kanan 480 px dengan footer, badge status hijau/abu/kuning, toast kanan atas, kartu tanpa bayangan — sesuai `design.md`. Tampilan kartu di mobile (375 px) dan bottom nav berfungsi.

## 5. Kesimpulan
Sprint 01 lulus. Sprint 02 (Data Aset, Impor, Label QR) dapat dimulai; ia bisa langsung memakai master data, `Settings` (`asset.inventory_code_format`, `asset.capitalization_threshold`), `asset_categories.inventory_prefix`, dan komponen form baru.
