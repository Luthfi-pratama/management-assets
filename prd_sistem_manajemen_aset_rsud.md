# Product Requirements Document (PRD)
## Sistem Manajemen Aset RSUD (*RSUD Asset Management System* — SIM-Aset RSUD)

**Versi Dokumen:** 1.1 (Siap Uji Coba / *Pilot & UAT*)  
**Target Pengguna:** RSUD / Fasilitas Kesehatan Rujukan Daerah  
**Cakupan:** Manajemen Aset Medis, Non-Medis, Fasilitas/Utilitas, Penerimaan, Pemeliharaan, Kalibrasi, Peminjaman, Mutasi, *Stock Opname*, Penghapusan, dan Audit Kepatuhan

### Riwayat Perubahan Dokumen
| Versi | Tanggal | Ringkasan Perubahan |
| :--- | :--- | :--- |
| 1.0 | — | Draf awal. |
| 1.1 | 2026-11-20 | Melengkapi: ruang lingkup di luar pilot, metrik keberhasilan, pemisahan *status* vs *kondisi* aset, matriks transisi status lengkap, siklus status tiket/mutasi/penghapusan, modul penerimaan aset, *stock opname*, peminjaman, garansi & kontrak vendor, impor data awal, notifikasi, KPI pemeliharaan, aturan persetujuan & delegasi, kebutuhan non-fungsional terukur, glosarium, serta skenario UAT tambahan. Memperbaiki inkonsistensi RBAC (ADMIN_ASET pada jadwal PM) dan perhitungan jatuh tempo otomatis. |

---

## 1. Ringkasan Produk & Tujuan Uji Coba

### 1.1 Latar Belakang & Masalah
Pengelolaan aset di RSUD sering menghadapi kendala: pencatatan tersebar di *spreadsheet* berbeda, lokasi alat medis yang berpindah-pindah sulit dilacak, jadwal pemeliharaan preventif dan kalibrasi alat kesehatan terlewat, serta proses pelaporan kerusakan antar unit dan teknisi (IPS RS) lambat. Selain itu, kebutuhan audit Barang Milik Daerah (BMD), pemeriksaan SPI/BPK, serta standar akreditasi rumah sakit menuntut jejak riwayat aset yang akurat dan terdokumentasi.

### 1.2 Tujuan Produk
Membangun sistem manajemen aset terpusat yang mampu mencatat siklus hidup aset (penerimaan → penggunaan → pemeliharaan → mutasi → penghapusan), melacak lokasi dan status laik pakai, mengelola pemeliharaan preventif/korektif dan kalibrasi, mengatur alur mutasi, peminjaman serta persetujuan, dan menyediakan laporan siap audit.

### 1.3 Ruang Lingkup Uji Coba (*Pilot & UAT*)
* **Unit Pilot:** 2–3 unit layanan (misalnya: Rawat Inap / ICU, Instalasi Gawat Darurat / Poli, dan IPS RS / Sarpras).
* **Jenis Aset Uji Coba:** Minimal 50–100 aset sampel (kombinasi alat medis seperti *patient monitor*/infus pump/USG, aset non-medis seperti PC/AC/tempat tidur pasien, dan fasilitas/utilitas).
* **Durasi Pilot:** Disarankan 4–8 minggu operasional nyata setelah data awal dimigrasikan, agar minimal satu siklus jatuh tempo PM/kalibrasi dan beberapa tiket kerusakan dapat teramati.
* **Skenario End-to-End:** Impor/input aset + cetak label QR -> scan/pencarian aset -> pelaporan kerusakan -> penanganan teknisi -> penjadwalan/pencatatan pemeliharaan & kalibrasi -> peminjaman/mutasi & persetujuan -> *stock opname* -> usulan penghapusan -> rekap laporan & *audit log*.

### 1.4 Di Luar Ruang Lingkup Pilot (*Out of Scope*)
Hal berikut **tidak** dikerjakan pada fase pilot, namun desain data harus memungkinkan pengembangan berikutnya:
* Integrasi langsung (API) dengan SIMRS, aplikasi BMD/keuangan daerah (mis. SIPD/SIMDA BMD), atau e-katalog/pengadaan — pada pilot cukup melalui **ekspor/impor file** (Excel/CSV).
* Modul pengadaan/perencanaan kebutuhan (RKBMD) dan penganggaran.
* Manajemen persediaan barang habis pakai (BHP) & gudang farmasi; suku cadang hanya dicatat sebagai teks/biaya pada tiket.
* Pelacakan lokasi *real-time* (RFID/RTLS/BLE).
* Aplikasi *mobile native* dan mode *offline* penuh (pilot memakai *mobile browser* responsif).
* Notifikasi via WhatsApp/SMS (pilot: notifikasi dalam aplikasi, email opsional).
* Proses lelang/penjualan aset hasil penghapusan (sistem hanya mencatat hasil akhir & nomor dokumen).

### 1.5 Metrik Keberhasilan Pilot
| Metrik | Target Pilot |
| :--- | :--- |
| Aset sampel tercatat lengkap (field wajib terisi) & berlabel QR | 100% |
| Akurasi lokasi saat *stock opname* (aset ditemukan di ruangan sesuai sistem) | ≥ 95% |
| Tiket kerusakan tercatat di sistem (bukan via telepon/kertas) di unit pilot | ≥ 90% |
| Waktu respons tiket Kritis (dibuat → diterima teknisi) | ≤ 30 menit (jam kerja) |
| Kepatuhan PM/kalibrasi (dikerjakan ≤ tanggal jatuh tempo) | ≥ 90% |
| Kepuasan pengguna (survei skala 1–5) | ≥ 4,0 |
| *Bug* kritis (*blocker*) terbuka saat akhir UAT | 0 |

---

## 2. Role Pengguna & Hak Akses (*RBAC*)

Sistem menerapkan *Role-Based Access Control* dengan pemisahan tugas (*segregation of duties*):

| Kode Role | Jabatan Terkait | Hak Akses Utama |
| :--- | :--- | :--- |
| `SUPER_ADMIN` | Staf IT / Administrator Sistem | Kelola akun & role, master data (gedung, ruangan, kategori, vendor), konfigurasi sistem, lihat *audit log*. **Tidak** dapat mengubah data transaksi aset. |
| `ADMIN_ASET` | Pengurus Barang / Staf Aset | Input & edit data master aset, impor data, penerimaan aset baru, cetak label QR/barcode, proses mutasi & peminjaman, kelola jadwal PM/kalibrasi, kelola data penyusutan & usulan penghapusan, *stock opname*. |
| `PENANGGUNG_JAWAB_UNIT` | Kepala Ruangan / Kepala Instalasi / Kepala Poli | Lihat daftar aset di unitnya, ajukan peminjaman/mutasi, konfirmasi penerimaan/mutasi aset ke unit, buat & pantau tiket kerusakan, konfirmasi hasil perbaikan, lakukan pengecekan *stock opname* unit. |
| `STAF_UNIT` *(opsional)* | Perawat / Staf Ruangan | Pindai QR, lihat detail aset di unitnya, dan buat tiket kerusakan (tanpa hak konfirmasi/persetujuan). Ditambahkan karena pelapor kerusakan di lapangan sering bukan kepala ruangan. |
| `TEKNISI_PEMELIHARAAN` | Teknisi Elektromedis / Sarpras / IPS RS / IT | Terima & kerjakan tiket kerusakan (*corrective*), kelola jadwal & hasil *preventive maintenance* dan kalibrasi, ubah status laik pakai, beri rekomendasi teknis penghapusan, unggah dokumen teknis. Teknisi memiliki **bidang keahlian** (Elektromedis / Sarpras / IT) untuk perutean tiket. |
| `PEJABAT_PERSETUJUAN` | Kabag/Kabid/PPK/Pengelola BMD | Setujui/tolak mutasi lintas unit, validasi usulan penghapusan aset, tinjau kepatuhan administrasi. |
| `MANAJEMEN` | Direktur / Wadir / Kabag Umum & Keuangan | Pantau *dashboard* eksekutif, setujui pengajuan di atas ambang batas (lihat §2.2), tinjau laporan biaya pemeliharaan & kesiapan alat. |
| `AUDITOR` | SPI / Inspektorat / Tim Akreditasi | Akses *read-only* seluruh riwayat aset, pemeliharaan, kalibrasi, mutasi, dan *audit log*; ekspor laporan audit. |

**Ketentuan umum:**
* Satu pengguna dapat memiliki lebih dari satu role; `PENANGGUNG_JAWAB_UNIT` dan `STAF_UNIT` dapat dikaitkan ke satu atau lebih unit.
* Seluruh pembatasan akses diterapkan di sisi server (bukan hanya menyembunyikan menu).

### 2.1 Matriks Hak Akses (CRUD) per Modul

| Modul Sistem | `SUPER_ADMIN` | `ADMIN_ASET` | `PENANGGUNG_JAWAB_UNIT` | `TEKNISI_PEMELIHARAAN` | `PEJABAT_PERSETUJUAN` / `MANAJEMEN` | `AUDITOR` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Master Data & User** | **CRUD** | Read | Read | Read | Read | Read |
| **Data Master Aset & Impor** | Read | **Create / Update** | Read (Unit sendiri) | Read & Update Status Teknis | Read | Read |
| **Penerimaan Aset Baru** | Read | **Create / Process** | Confirm (Unit sendiri) | Uji Fungsi (alat medis) | Read | Read |
| **Peminjaman Aset** | Read | **Process** | **Create / Confirm** | Read | Read | Read |
| **Mutasi Aset** | Read | **Create / Process** | Create Request / Confirm (Unit sendiri) | Read | **Approve** | Read |
| **Tiket Kerusakan** | Read | Read | **Create / Monitor / Confirm** | **Process / Close** | Read | Read |
| **Kalibrasi & PM** | Read | **Create / Update Jadwal** | Read (Unit sendiri) | **Create / Update Jadwal & Hasil** | Read | Read |
| **Garansi & Kontrak Vendor** | Read | **CRUD** | Read | Read | Read | Read |
| **Stock Opname** | Read | **Create / Process / Close** | Pengecekan (Unit sendiri) | Read | Read & Tanda Tangan BA | Read |
| **Penghapusan Aset** | Read | **Draft / Propose** | Read | **Rekomendasi Teknis** | **Approve** | Read |
| **Laporan & Audit Log** | **Full Log** | Laporan Aset | Laporan Unit | Laporan Servis | **Dashboard & Laporan** | **Export Laporan & Log** |

> `STAF_UNIT` mengikuti `PENANGGUNG_JAWAB_UNIT` khusus *Read* (unit sendiri) dan *Create* tiket kerusakan; tanpa *Confirm*.

### 2.2 Aturan Persetujuan, Ambang Batas & Delegasi
* **Mutasi dalam satu unit** (antar ruangan pada unit yang sama): cukup diproses `ADMIN_ASET` + konfirmasi `PENANGGUNG_JAWAB_UNIT`, tanpa persetujuan pejabat.
* **Mutasi lintas unit:** wajib persetujuan `PEJABAT_PERSETUJUAN`.
* **Ambang batas nilai** (dapat dikonfigurasi `SUPER_ADMIN`): pengajuan mutasi/penghapusan aset dengan nilai perolehan ≥ *Rp X* (default diusulkan Rp 100.000.000) memerlukan persetujuan tambahan `MANAJEMEN` setelah `PEJABAT_PERSETUJUAN`.
* **Larangan persetujuan diri sendiri:** pengguna yang membuat/mengajukan suatu dokumen tidak boleh menyetujui dokumen yang sama, meskipun memiliki role penyetuju.
* **Penolakan wajib disertai alasan**, dan pengaju menerima notifikasi.
* **Delegasi (Plt/Plh):** pejabat penyetuju dapat mendelegasikan wewenang persetujuan ke pengguna lain untuk periode tertentu; seluruh persetujuan oleh delegasi tercatat atas nama delegasi "a.n." pejabat asal di *audit log*.
* **Batas waktu (SLA) persetujuan:** pengajuan yang belum diproses > 3 hari kerja memicu pengingat ke penyetuju.

---

## 3. Status, Kondisi Aset & Aturan Transisi

### 3.1 Pemisahan Status Operasional dan Kondisi Fisik
Untuk kebutuhan pelaporan BMD (kondisi **Baik / Rusak Ringan / Rusak Berat**) dan operasional rumah sakit, sistem menyimpan dua atribut terpisah:

* **Kondisi Fisik** (sesuai pelaporan BMD): `BAIK`, `RUSAK_RINGAN`, `RUSAK_BERAT`.
* **Status Operasional** (satu nilai aktif pada satu waktu):
  1. `TERDAFTAR_DRAFT`: Data aset baru diinput, belum divalidasi/ditempatkan penuh.
  2. `SIAP_PAKAI` (*Laik Pakai*): Aset aktif dan aman digunakan sesuai fungsinya.
  3. `DALAM_PERBAIKAN`: Sedang ditangani melalui tiket *corrective maintenance* atau servis vendor.
  4. `TIDAK_LAIK_PAKAI`: Tidak boleh digunakan (mis. kalibrasi kedaluwarsa pada alat wajib kalibrasi, rusak berat menunggu keputusan, atau ditarik/*recall*).
  5. `DALAM_MUTASI`: Dalam proses perpindahan antar unit/lokasi yang menunggu konfirmasi/persetujuan.
  6. `DIPINJAM`: Sementara digunakan oleh unit lain melalui modul peminjaman.
  7. `DIUSULKAN_HAPUS`: Usulan penghapusan sedang diproses.
  8. `DIHAPUSKAN`: Telah disetujui dihapuskan; tidak aktif operasional namun tetap tersimpan di arsip audit (tidak dapat dihapus permanen).

* **Penanda Kepatuhan (*flag*)**, dapat aktif bersamaan dengan status apa pun dan ditampilkan sebagai lencana/peringatan:
  * `PERLU_KALIBRASI` dan `PERLU_SERVIS`: muncul otomatis saat mendekati (H-30) atau melewati jatuh tempo.
  * `GARANSI_HAMPIR_HABIS`: H-60 sebelum masa garansi/kontrak servis berakhir.

> **Alasan perubahan:** pada v1.0, `PERLU_KALIBRASI`/`PERLU_SERVIS` digabung sebagai status, padahal aset yang sedang dipakai (`SIAP_PAKAI`) bisa sekaligus mendekati jatuh tempo kalibrasi. Status tunggal akan saling menimpa.

### 3.2 Matriks Transisi Status Operasional

| Dari | Ke | Pemicu | Dilakukan oleh |
| :--- | :--- | :--- | :--- |
| `TERDAFTAR_DRAFT` | `SIAP_PAKAI` | Validasi data + konfirmasi penerimaan unit (+ uji fungsi untuk alat medis) | `ADMIN_ASET` (+ `TEKNISI_PEMELIHARAAN` untuk alat medis) |
| `SIAP_PAKAI` | `DALAM_PERBAIKAN` | Tiket kerusakan diterima teknisi / dikirim ke vendor | `TEKNISI_PEMELIHARAAN` |
| `SIAP_PAKAI` | `TIDAK_LAIK_PAKAI` | Tiket urgensi Kritis/alat berhenti beroperasi; atau kalibrasi kedaluwarsa (otomatis, alat wajib kalibrasi) | `PENANGGUNG_JAWAB_UNIT` (sementara) / Sistem / `TEKNISI_PEMELIHARAAN` |
| `DALAM_PERBAIKAN` | `SIAP_PAKAI` | Perbaikan selesai & lulus uji fungsi | **Hanya** `TEKNISI_PEMELIHARAAN` |
| `DALAM_PERBAIKAN` | `TIDAK_LAIK_PAKAI` | Diagnosa rusak berat / tidak ekonomis diperbaiki | `TEKNISI_PEMELIHARAAN` |
| `TIDAK_LAIK_PAKAI` | `SIAP_PAKAI` | Kalibrasi/perbaikan lulus | **Hanya** `TEKNISI_PEMELIHARAAN` |
| `SIAP_PAKAI` | `DALAM_MUTASI` | Pengajuan mutasi diproses | `ADMIN_ASET` |
| `DALAM_MUTASI` | `SIAP_PAKAI` | Mutasi dikonfirmasi unit tujuan **atau** ditolak/dibatalkan (kembali ke lokasi asal) | Sistem |
| `SIAP_PAKAI` | `DIPINJAM` | Peminjaman disetujui & diserahterimakan | `ADMIN_ASET` / `PENANGGUNG_JAWAB_UNIT` pemilik |
| `DIPINJAM` | `SIAP_PAKAI` | Pengembalian dikonfirmasi unit pemilik | `PENANGGUNG_JAWAB_UNIT` pemilik |
| `SIAP_PAKAI` / `TIDAK_LAIK_PAKAI` | `DIUSULKAN_HAPUS` | Usulan penghapusan diajukan | `ADMIN_ASET` |
| `DIUSULKAN_HAPUS` | `DIHAPUSKAN` | Persetujuan penghapusan final | `PEJABAT_PERSETUJUAN` / `MANAJEMEN` |
| `DIUSULKAN_HAPUS` | Status sebelumnya | Usulan ditolak | Sistem |

**Aturan tambahan:**
* Transisi di luar tabel ditolak oleh sistem dengan pesan yang jelas.
* Aset berstatus `DALAM_PERBAIKAN`, `DALAM_MUTASI`, `DIPINJAM`, atau `DIUSULKAN_HAPUS` **tidak dapat** diajukan mutasi/peminjaman baru (mencegah proses ganda).
* Aset `DIHAPUSKAN` bersifat final dan hanya dapat dibaca.
* Setiap perubahan status dan kondisi wajib mencatat alasan dan tercatat di *audit log*.
* Perubahan kondisi fisik (`BAIK`/`RUSAK_RINGAN`/`RUSAK_BERAT`) dilakukan `TEKNISI_PEMELIHARAAN` (dari hasil diagnosa) atau `ADMIN_ASET` (dari *stock opname*).

---

## 4. Spesifikasi Fitur & Kebutuhan Fungsional

### Modul 1: Autentikasi, Role & Master Data
* **FR-01.1 Login & Keamanan Akun:** Login menggunakan *username*/email dan kata sandi; penguncian sementara 15 menit setelah 5 kali percobaan gagal berturut-turut; *session timeout* setelah 30 menit tidak aktif (dapat dikonfigurasi); kebijakan kata sandi minimal 8 karakter kombinasi huruf & angka; wajib ganti kata sandi saat login pertama; fitur reset kata sandi oleh `SUPER_ADMIN` atau via email.
* **FR-01.2 Manajemen Pengguna & Role:** `SUPER_ADMIN` dapat membuat/mengubah/menonaktifkan akun (bukan menghapus permanen), mengaitkan user ke satu atau lebih unit kerja, menetapkan bidang keahlian teknisi, dan mengatur delegasi persetujuan.
* **FR-01.3 Master Data:** Pengelolaan data Gedung, Lantai, Ruangan, Unit Kerja (satu unit memiliki banyak ruangan), Kategori Aset (Medis, Non-Medis, Fasilitas/Utilitas), Sub-kategori (dengan parameter default umur ekonomis, interval PM, wajib kalibrasi Ya/Tidak, interval kalibrasi, bidang teknisi penanggung jawab), Kode Barang BMD, Merek/Tipe, Vendor/Penyedia (kontak, layanan), Sumber Dana, dan alasan standar (mutasi, penolakan, penghapusan). Master data yang sudah dipakai transaksi tidak dapat dihapus, hanya dinonaktifkan.
* **FR-01.4 Konfigurasi Sistem:** Parameter yang dapat diatur: ambang batas nilai persetujuan, H-x peringatan jatuh tempo, format kode inventaris, SLA tiket per urgensi, batas kapitalisasi aset, dan jam kerja.

### Modul 2: Data Master Aset, Impor & Pelabelan (QR / Barcode)
* **FR-02.1 Pencatatan Aset:** Form input aset memuat:
  * **Wajib:** Kode/Nomor Inventaris (unik, dapat dibangkitkan otomatis), Nama Aset, Kategori & Sub-kategori, Kode Barang BMD, Merek, Tipe/Model, Nomor Seri, Lokasi/Ruangan saat ini, Unit Penanggung Jawab, Tanggal Perolehan, Nilai Perolehan, Sumber Dana (APBD/BLUD/DAK/Hibah/lainnya), Kondisi & Status Awal.
  * **Opsional / sesuai kategori:** Nomor Kontrak/BAST, Vendor/Penyedia, Masa Garansi (tanggal mulai–akhir), Umur Ekonomis (default dari sub-kategori), Nilai Residu, Nomor Izin Edar (AKL/AKD) untuk alat kesehatan, Kelas Risiko alat, Wajib Kalibrasi (Ya/Tidak), Tahun Pembuatan, Foto aset, dokumen lampiran (manual book, BAST, faktur), serta **Aset Induk** (relasi induk–komponen, mis. USG dengan *probe*-nya).
  * Validasi: Kode Inventaris dan kombinasi Merek+Nomor Seri tidak boleh duplikat; nilai perolehan ≥ 0; tanggal perolehan tidak boleh di masa depan.
  * **Tidak ada hapus permanen**; aset yang salah input berstatus `TERDAFTAR_DRAFT` dapat dibatalkan dengan alasan (tercatat di log).
* **FR-02.2 Cetak Label:** Sistem menghasilkan label siap cetak (QR code dan/atau barcode) berisi kode aset, nama aset, unit, serta logo/nama RSUD. Mendukung cetak massal (pilih banyak aset) dan ukuran label yang dapat dipilih (mis. 50×25 mm untuk printer label, dan format A4 berisi banyak label). Isi QR berupa **URL ke halaman detail aset** (wajib login; tidak memuat data sensitif seperti nilai perolehan). Tersedia **cetak ulang label** (label rusak/hilang) yang tercatat di log.
* **FR-02.3 Pencarian & Detail Aset:** Pencarian cepat berdasarkan kode aset, nama, nomor seri, ruangan, atau kategori, dengan filter status/kondisi/unit/flag kepatuhan. Pemindaian QR via kamera *mobile browser* langsung membuka detail. Halaman detail menampilkan profil, status & kondisi, riwayat lokasi, riwayat servis/kalibrasi, peminjaman, nilai buku terkini, garansi/kontrak, dan dokumen lampiran, dengan tombol aksi cepat sesuai role (mis. "Laporkan Kerusakan").
* **FR-02.4 Impor Data Awal (Migrasi):** `ADMIN_ASET` dapat mengunggah template Excel/CSV standar untuk impor aset secara massal. Sistem melakukan validasi per baris (field wajib, duplikasi, referensi master data), menampilkan pratinjau & daftar error sebelum disimpan, dan menyimpan hanya baris valid. Aset hasil impor berstatus `TERDAFTAR_DRAFT` hingga divalidasi.

### Modul 3: Penerimaan Aset Baru
* **FR-03.1 Penerimaan & BAST:** `ADMIN_ASET` mencatat penerimaan aset dari pengadaan/hibah (nomor BAST/kontrak, tanggal, vendor, daftar item) dan mengunggah dokumen BAST.
* **FR-03.2 Uji Fungsi (Alat Medis):** Untuk alat medis, `TEKNISI_PEMELIHARAAN` mencatat hasil uji fungsi/*commissioning* sebelum aset dapat berstatus `SIAP_PAKAI`.
* **FR-03.3 Penempatan:** Unit tujuan mengonfirmasi penerimaan; status aset menjadi `SIAP_PAKAI` dan jadwal PM/kalibrasi awal dibangkitkan otomatis sesuai parameter sub-kategori.

### Modul 4: Pelaporan Kerusakan & *Corrective Maintenance*
* **FR-04.1 Pembuatan Tiket Kerusakan:** `PENANGGUNG_JAWAB_UNIT`/`STAF_UNIT` membuat tiket (dapat langsung dari hasil scan QR) dengan memilih aset, tingkat urgensi (*Rendah / Sedang / Tinggi / Kritis*), deskripsi gejala, apakah alat masih dapat digunakan (Ya/Terbatas/Tidak), dan unggah foto (opsional/disarankan). Sistem memperingatkan bila aset tersebut sudah memiliki tiket aktif (mencegah duplikasi).
* **FR-04.2 Perutean, Penugasan & Penanganan Teknisi:** Tiket otomatis masuk ke antrean sesuai **bidang teknisi** dari sub-kategori aset (Elektromedis/Sarpras/IT) dan memicu notifikasi. Koordinator/teknisi dapat mengambil atau menugaskan tiket. Teknisi mencatat tanggal mulai tindakan, diagnosa, tindakan perbaikan, suku cadang yang digunakan, biaya aktual, serta penggunaan vendor/garansi bila diperlukan (termasuk tanggal kirim & kembali dari vendor).
* **FR-04.3 Siklus Status Tiket:** `BARU` → `DITUGASKAN` → `DIKERJAKAN` → (`MENUNGGU_SUKU_CADANG` / `DI_VENDOR`) → `SELESAI` → `DITUTUP`; atau `DIBATALKAN` (dengan alasan). Setiap perubahan status tiket tercatat dengan waktu untuk menghitung waktu respons dan MTTR.
* **FR-04.4 Penyelesaian & Penutupan Tiket:** Teknisi mengisi hasil uji fungsi/laik pakai, mengunggah berita acara/foto perbaikan (bila ada), dan menandai `SELESAI` sehingga status & kondisi aset terbarui. Pelapor/`PENANGGUNG_JAWAB_UNIT` mengonfirmasi penerimaan kembali alat; bila tidak dikonfirmasi dalam 3 hari kerja, tiket otomatis `DITUTUP`. Pelapor dapat **membuka kembali** tiket dalam 7 hari bila kerusakan sama berulang.
* **FR-04.5 SLA Tiket:** Target waktu respons & penyelesaian per urgensi dapat dikonfigurasi (default usulan: Kritis respons ≤ 30 menit, Tinggi ≤ 2 jam, Sedang ≤ 1 hari kerja, Rendah ≤ 3 hari kerja). Tiket yang melewati SLA ditandai dan dieskalasi via notifikasi.

### Modul 5: *Preventive Maintenance* & Kalibrasi
* **FR-05.1 Penjadwalan Berkala:** `TEKNISI_PEMELIHARAAN` atau `ADMIN_ASET` dapat mengatur jadwal perawatan rutin atau kalibrasi per aset atau massal per sub-kategori (misalnya per 3, 6, atau 12 bulan), termasuk pelaksana yang direncanakan (internal/vendor/institusi penguji kalibrasi).
* **FR-05.2 Peringatan Jatuh Tempo:** Sistem menampilkan daftar aset yang akan jatuh tempo (H-30 dan H-7, dapat dikonfigurasi) serta yang sudah lewat jatuh tempo, dengan notifikasi ke teknisi, `ADMIN_ASET`, dan `PENANGGUNG_JAWAB_UNIT` terkait. Alat **wajib kalibrasi** yang melewati jatuh tempo otomatis berstatus `TIDAK_LAIK_PAKAI`.
* **FR-05.3 Pencatatan Hasil:** Teknisi mencatat tanggal pelaksanaan, pelaksana (internal/vendor), hasil pemeriksaan/kalibrasi (*Lulus / Lulus dengan catatan / Tidak Lulus*), nomor sertifikat & masa berlaku, *checklist* PM per jenis alat (template dapat diatur), dan unggah dokumen/sertifikat (PDF/JPG). **Tanggal jatuh tempo berikutnya dihitung otomatis** dari tanggal pelaksanaan + interval (atau masa berlaku sertifikat), dan dapat dikoreksi manual dengan alasan. Hasil *Tidak Lulus* otomatis membuat tiket *corrective* dan status `TIDAK_LAIK_PAKAI`.

### Modul 6: Peminjaman, Mutasi & Penghapusan (*Disposal*)
* **FR-06.1 Peminjaman Aset (Sementara):** Unit peminjam mengajukan peminjaman aset unit lain (alasan, tanggal mulai & rencana kembali). Disetujui `PENANGGUNG_JAWAB_UNIT` pemilik, diserahterimakan, lalu status `DIPINJAM` dan lokasi sementara tercatat. Sistem mengingatkan saat lewat tanggal kembali. Pengembalian dikonfirmasi unit pemilik termasuk kondisi saat kembali.
* **FR-06.2 Mutasi Aset (Permanen):** Pengajuan perpindahan aset dari ruangan/unit asal ke ruangan/unit tujuan, dilengkapi alasan mutasi dan persetujuan sesuai §2.2. Siklus status mutasi: `DIAJUKAN` → `DISETUJUI` / `DITOLAK` → `DITERIMA` (konfirmasi unit tujuan) / `DIBATALKAN`. Setelah `DITERIMA`, lokasi dan unit penanggung jawab aset berubah, riwayat lokasi tercatat, dan **Berita Acara Serah Terima** dapat dicetak (PDF).
* **FR-06.3 Usulan Penghapusan:** `ADMIN_ASET` membuat usulan penghapusan (satu atau banyak aset sekaligus) dengan alasan (rusak berat/tidak ekonomis/hilang/usang), disertai rekomendasi teknis dari `TEKNISI_PEMELIHARAAN`, nilai buku saat usulan, dan lampiran foto/BA. Siklus: `DRAF` → `MENUNGGU_REKOMENDASI_TEKNIS` → `DIAJUKAN` → `DISETUJUI` / `DITOLAK`. Setelah disetujui, dicatat nomor & tanggal SK Penghapusan serta bentuk tindak lanjut (pemusnahan/penjualan/hibah/lainnya); status aset menjadi `DIHAPUSKAN`.

### Modul 7: *Stock Opname* (Inventarisasi Fisik)
* **FR-07.1 Sesi Opname:** `ADMIN_ASET` membuat sesi *stock opname* per periode dan cakupan (unit/ruangan/kategori). Sistem membekukan daftar aset yang seharusnya ada.
* **FR-07.2 Pengecekan Lapangan:** Petugas memindai QR aset di ruangan melalui *mobile browser*; sistem menandai *Ditemukan sesuai lokasi*, *Ditemukan di lokasi lain*, atau *Tidak ditemukan*, serta mencatat kondisi fisik terkini. Aset tanpa label/tidak terdaftar dapat dicatat sebagai temuan.
* **FR-07.3 Rekonsiliasi & Berita Acara:** Sistem menyajikan selisih (aset hilang, salah lokasi, kondisi berubah, label rusak), `ADMIN_ASET` menindaklanjuti (koreksi lokasi via mutasi, cetak ulang label, usulan penghapusan untuk aset hilang), lalu menutup sesi dan mencetak Berita Acara Hasil Opname.

### Modul 8: Garansi & Kontrak Vendor
* **FR-08.1 Garansi & Kontrak Servis:** Pencatatan masa garansi dan kontrak servis/pemeliharaan (nomor kontrak, vendor, periode, cakupan, aset terkait, nilai kontrak).
* **FR-08.2 Pengingat:** Peringatan H-60 sebelum garansi/kontrak berakhir. Saat tiket dibuat untuk aset yang masih bergaransi, sistem menampilkan informasi garansi & kontak vendor agar teknisi tidak membuka perangkat yang dapat membatalkan garansi.

### Modul 9: Notifikasi
* **FR-09.1 Notifikasi Dalam Aplikasi:** Ikon lonceng dengan daftar notifikasi belum dibaca untuk peristiwa: tiket baru/ditugaskan/selesai/melewati SLA, pengajuan yang menunggu persetujuan, mutasi/peminjaman menunggu konfirmasi, jatuh tempo PM/kalibrasi, garansi hampir habis, peminjaman lewat tanggal kembali.
* **FR-09.2 Email (Opsional pada Pilot):** Notifikasi yang sama dapat dikirim via email sesuai preferensi pengguna. Kanal WhatsApp di luar cakupan pilot.

### Modul 10: Penyusutan, *Dashboard*, Laporan & *Audit Log*
* **FR-10.1 Perhitungan Penyusutan:** Sistem menghitung nilai buku aset berdasarkan nilai perolehan, nilai residu, umur ekonomis (default per sub-kategori/kode barang, dapat dikoreksi), dan metode garis lurus. Aturan: penyusutan dihitung per bulan/semester/tahun sesuai konfigurasi kebijakan akuntansi RSUD; aset di bawah batas kapitalisasi ditandai *ekstrakomptabel* dan tidak disusutkan; penyusutan berhenti saat nilai buku mencapai nilai residu atau aset `DIHAPUSKAN`. Sistem menampilkan akumulasi penyusutan dan nilai buku per tanggal laporan. *(Parameter wajib dikonfirmasi dengan bagian keuangan/akuntansi RSUD sesuai Standar Akuntansi Pemerintahan & kebijakan pemda yang berlaku.)*
* **FR-10.2 *Dashboard* Ringkasan:** Menampilkan metrik utama dengan filter unit & periode: total aset & nilai, distribusi status dan kondisi, jumlah tiket kerusakan aktif & melewati SLA, jadwal kalibrasi/PM mendesak & lewat jatuh tempo, rekap biaya pemeliharaan, serta KPI pemeliharaan:
  * **Tingkat kepatuhan PM & kalibrasi** (% dikerjakan tepat waktu),
  * **MTTR** (*Mean Time To Repair*) dan rata-rata waktu respons tiket,
  * **Ketersediaan/uptime alat medis kritis** (% waktu `SIAP_PAKAI`),
  * **Top 10 aset paling sering rusak** & aset dengan biaya pemeliharaan tertinggi (bahan pertimbangan penggantian).
* **FR-10.3 Laporan & Ekspor:** Menyediakan laporan daftar aset per ruangan/unit/kategori (Kartu Inventaris Ruangan/KIR), riwayat pemeliharaan & kalibrasi, riwayat mutasi & peminjaman, daftar aset rusak/dihapuskan, laporan penyusutan, hasil *stock opname*, dan rekap biaya pemeliharaan, yang dapat diekspor ke format Excel/CSV atau PDF. Setiap laporan PDF memuat kop RSUD, periode, tanggal cetak, dan nama pencetak.
* **FR-10.4 *Audit Log*:** Mencatat otomatis peristiwa penting (login berhasil/gagal, buat, ubah, nonaktifkan, ubah status/kondisi, persetujuan/penolakan, ekspor laporan, cetak ulang label) lengkap dengan *user*, role, waktu (WIB), data sebelum/sesudah (untuk field penting), dan alamat IP/sumber aksi. *Audit log* bersifat **append-only** (tidak dapat diubah atau dihapus oleh role mana pun, termasuk `SUPER_ADMIN`), dapat difilter (pengguna, modul, aset, rentang waktu), dan disimpan minimal 5 tahun (atau sesuai ketentuan retensi arsip RSUD).

---

## 5. Kebutuhan Non-Fungsional

* **Keamanan Data:** Enkripsi sandi (*hashing* dengan algoritma modern, mis. bcrypt/Argon2), seluruh akses melalui HTTPS (TLS), kontrol akses berbasis role di sisi server (*server-side authorization*) termasuk pembatasan data per unit, perlindungan terhadap *SQL injection*, *XSS*, dan *CSRF*, validasi tipe & ukuran berkas unggahan (PDF/JPG/PNG, maks. 10 MB per berkas), serta pencatatan log aktivitas.
* **Pelindungan Data Pribadi:** Data pribadi pengguna (nama, NIP, email, nomor HP) hanya ditampilkan kepada role yang berwenang dan dikelola sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Sistem tidak menyimpan data pasien.
* **Kinerja & Responsivitas:** Waktu muat halaman utama dan pencarian standar ≤ 3 detik pada beban uji coba (± 50 pengguna aktif bersamaan, ± 5.000 aset — mengantisipasi perluasan pasca-pilot); ekspor laporan ≤ 30 detik. Antarmuka responsif di desktop maupun *mobile browser* (Chrome/Edge/Firefox/Safari versi terbaru; layar minimal 360 px) untuk pemindaian QR/input lapangan.
* **Ketersediaan:** Target ketersediaan sistem ≥ 99% pada jam operasional selama pilot; jadwal pemeliharaan sistem diumumkan sebelumnya.
* **Keandalan & *Backup*:** *Backup* basis data otomatis harian (retensi minimal 30 hari) dan *backup* berkas unggahan, disimpan di lokasi terpisah dari server utama. Target RPO ≤ 24 jam dan RTO ≤ 4 jam. Prosedur pemulihan (*restore*) diuji minimal 1 kali sebelum pilot dimulai dan didokumentasikan.
* **Integritas Data:** Tidak ada penghapusan permanen untuk data aset dan transaksi (gunakan status/nonaktif); seluruh waktu disimpan dengan zona waktu yang konsisten (WIB/sesuai lokasi RSUD).
* **Kemudahan Penggunaan (*Usability*):** Bahasa Indonesia yang jelas, istilah sesuai operasional rumah sakit, form input terstruktur dengan validasi pesan error yang mudah dipahami, format tanggal `DD-MM-YYYY` dan mata uang Rupiah. Tersedia panduan pengguna singkat per role.
* **Pemeliharaan & Portabilitas:** Data dapat diekspor penuh (Excel/CSV) untuk kebutuhan migrasi atau integrasi ke sistem BMD/SIMRS di masa depan.

---

## 6. Asumsi, Ketergantungan & Risiko

| No | Asumsi / Risiko | Mitigasi |
| :--- | :--- | :--- |
| 1 | Data aset sampel (dari KIB/*spreadsheet* lama) tersedia dan dapat diverifikasi fisik sebelum pilot. | Lakukan pembersihan data & verifikasi fisik bersama `ADMIN_ASET` sebelum impor. |
| 2 | Tersedia printer label & stiker label tahan lama (tahan alkohol/disinfektan untuk alat medis). | Uji bahan label pada beberapa alat sebelum cetak massal. |
| 3 | Pengguna memiliki perangkat (PC/ponsel) dengan kamera & akses jaringan RS di area pilot. | Survei kesiapan perangkat & jaringan di unit pilot. |
| 4 | Kebijakan umur ekonomis, batas kapitalisasi, dan ambang persetujuan disepakati bagian keuangan & manajemen. | Tetapkan parameter dalam rapat kick-off; simpan sebagai konfigurasi. |
| 5 | Resistensi perubahan dari pola lapor via telepon/kertas. | Sosialisasi, pelatihan per role, dan *champion* di tiap unit pilot. |

---

## 7. Rencana Uji Coba & Kriteria Penerimaan (*UAT Checklist*)

Sistem dinyatakan **lolos uji coba** apabila skenario berikut berjalan sesuai harapan tanpa *bug* kritis (*blocker*):

| ID Uji | Skenario Uji Coba | Langkah Pengujian Singkat | Hasil yang Diharapkan | Status (Pass/Fail) |
| :--- | :--- | :--- | :--- | :---: |
| **UAT-01** | Uji Hak Akses (`RBAC`) | Login sebagai `AUDITOR` dan `PENANGGUNG_JAWAB_UNIT`, coba akses menu edit/hapus aset atau unit lain, termasuk akses langsung via URL. | `AUDITOR` hanya bisa melihat/ekspor; `PENANGGUNG_JAWAB_UNIT` hanya melihat unitnya; akses terlarang ditolak di sisi server. | `[ ]` |
| **UAT-02** | Pencatatan, Impor & Label QR | Impor 50+ aset via template Excel (sertakan baris error), input manual 10+ aset, cetak label QR, lalu pindai dengan ponsel. | Baris error ditolak dengan pesan jelas; data valid tersimpan; QR unik tercetak; pemindaian langsung membuka profil detail aset. | `[ ]` |
| **UAT-03** | Pelaporan & Perbaikan Kerusakan | `STAF_UNIT`/`PENANGGUNG_JAWAB_UNIT` buat tiket rusak dari scan QR -> tiket masuk ke teknisi sesuai bidang -> teknisi proses, isi tindakan, selesaikan -> unit konfirmasi. | Status aset berubah saat rusak/diperbaiki, lalu kembali `SIAP_PAKAI`; riwayat servis & waktu respons tercatat; notifikasi diterima. | `[ ]` |
| **UAT-04** | Jadwal Kalibrasi & PM | Atur jadwal kalibrasi/PM, cek daftar jatuh tempo, input hasil & unggah sertifikat; uji juga alat wajib kalibrasi yang lewat jatuh tempo. | Peringatan jatuh tempo muncul; sertifikat tersimpan; tanggal jatuh tempo berikutnya terhitung otomatis; alat lewat jatuh tempo menjadi `TIDAK_LAIK_PAKAI`. | `[ ]` |
| **UAT-05** | Mutasi Aset Antar Unit | Ajukan mutasi dari Unit A ke Unit B -> setujui pejabat -> konfirmasi Unit B. Ulangi dengan skenario **ditolak** dan uji pengaju mencoba menyetujui pengajuannya sendiri. | Lokasi & penanggung jawab berubah ke Unit B dan tercatat di riwayat; pada penolakan aset kembali ke status semula; persetujuan diri sendiri ditolak. | `[ ]` |
| **UAT-06** | Peminjaman Aset | Unit B meminjam aset Unit A -> disetujui -> lewat tanggal kembali -> dikembalikan. | Status `DIPINJAM`, pengingat keterlambatan muncul, status kembali `SIAP_PAKAI` setelah konfirmasi pengembalian. | `[ ]` |
| **UAT-07** | *Stock Opname* | Buat sesi opname untuk 1 unit, pindai aset (termasuk 1 aset sengaja dipindah & 1 tidak ditemukan), tutup sesi. | Selisih teridentifikasi benar; Berita Acara Hasil Opname dapat dicetak. | `[ ]` |
| **UAT-08** | Penghapusan Aset | Ajukan penghapusan aset rusak berat -> rekomendasi teknis -> persetujuan pejabat (dan manajemen bila di atas ambang). | Status menjadi `DIHAPUSKAN`, data tetap dapat dilihat di arsip, nomor SK tercatat, aset tidak dapat diubah lagi. | `[ ]` |
| **UAT-09** | Penyusutan | Bandingkan nilai buku 5 aset sampel hasil sistem dengan perhitungan manual bagian keuangan. | Nilai buku sesuai perhitungan manual (selisih pembulatan ≤ Rp 1). | `[ ]` |
| **UAT-10** | Laporan & *Audit Log* | Ekspor laporan daftar aset/KIR & riwayat servis ke Excel/PDF, lalu periksa menu *Audit Log*; coba ubah/hapus entri log. | File laporan terunduh dengan data akurat; setiap aksi perubahan tercatat lengkap (sebelum/sesudah, user, waktu, IP); log tidak dapat diubah/dihapus. | `[ ]` |
| **UAT-11** | Keamanan Akun | Login salah 5 kali; biarkan sesi tidak aktif melewati batas *timeout*. | Akun terkunci sementara; sesi berakhir otomatis dan pengguna diarahkan ke halaman login. | `[ ]` |
| **UAT-12** | *Backup* & *Restore* | Lakukan *restore* dari *backup* terakhir ke lingkungan uji. | Data hasil *restore* lengkap & konsisten sesuai target RPO/RTO. | `[ ]` |
| **UAT-13** | Responsivitas *Mobile* | Lakukan scan QR, buat tiket, dan pengecekan opname dari ponsel Android/iOS. | Seluruh alur dapat diselesaikan di ponsel tanpa tampilan rusak; waktu muat ≤ 3 detik. | `[ ]` |

---

## 8. Glosarium

| Istilah | Penjelasan |
| :--- | :--- |
| BMD | Barang Milik Daerah. |
| KIB / KIR | Kartu Inventaris Barang / Kartu Inventaris Ruangan. |
| BAST | Berita Acara Serah Terima. |
| IPS RS | Instalasi Pemeliharaan Sarana Rumah Sakit. |
| PM | *Preventive Maintenance* — pemeliharaan terjadwal untuk mencegah kerusakan. |
| CM | *Corrective Maintenance* — perbaikan setelah terjadi kerusakan. |
| MTTR | *Mean Time To Repair* — rata-rata waktu dari tiket dibuat hingga aset kembali laik pakai. |
| SLA | *Service Level Agreement* — target waktu respons/penyelesaian. |
| RPO / RTO | *Recovery Point Objective* (maks. data hilang) / *Recovery Time Objective* (maks. waktu pemulihan). |
| AKL / AKD | Nomor izin edar Alat Kesehatan Luar negeri / Dalam negeri. |
| Ekstrakomptabel | Aset di bawah batas nilai kapitalisasi; dicatat namun tidak disusutkan/tidak masuk neraca. |
| Plt / Plh | Pelaksana Tugas / Pelaksana Harian (delegasi wewenang). |
