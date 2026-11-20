# Sprint 08 — Stock Opname (Inventarisasi Fisik)

**Referensi PRD:** FR-07.1–FR-07.3, UAT-07  
**Ketergantungan:** Sprint 02 (scan QR), 06 (mutasi), 07 (usulan hapus)

## Tujuan
Admin Aset menjalankan sesi inventarisasi fisik per unit/ruangan; petugas memindai aset di lapangan via ponsel; sistem merekonsiliasi selisih dan menghasilkan Berita Acara.

## Lingkup

### Backend
- [ ] Migrasi + model `stock_opnames`, `stock_opname_items`, `stock_opname_findings`; nomor `SO/YYYY/MM/0001`.
- [ ] **Buat sesi** (`opname.manage`): nama, periode, cakupan (unit/ruangan/kategori). Status `DRAF`.
- [ ] **Mulai** → `BERJALAN`: *snapshot* daftar aset dalam cakupan (status bukan `DIHAPUSKAN`/`TERDAFTAR_DRAFT`) ke `stock_opname_items` (`expected_room_id`, `result=BELUM_DICEK`). Aset yang ditambah setelahnya tidak masuk.
- [ ] **Pengecekan** (`opname.check`: PJ Unit untuk unitnya, Admin Aset semua): input via scan QR atau kode manual + ruangan tempat pemindaian (dipilih sekali per sesi pemindaian) → set `found_room_id`, `result` (`SESUAI` bila sama dengan expected, `LOKASI_LAIN` bila beda), `condition_found`, `label_ok`. Aset yang dipindai tetapi **tidak** ada di snapshot → beri pesan "Aset tidak termasuk cakupan sesi ini" (tawarkan catat sebagai temuan). Pemindaian ulang memperbarui hasil (tercatat).
- [ ] **Temuan**: barang tanpa label/tidak terdaftar (ruangan, deskripsi, foto).
- [ ] **Rekonsiliasi** → `REKONSILIASI`: semua `BELUM_DICEK` → `TIDAK_DITEMUKAN`. Admin Aset menentukan tindak lanjut per item selisih:
  - `LOKASI_LAIN` → buat **mutasi** (tautkan `follow_up_ref`) atau koreksi bahwa lokasi sistem benar.
  - `label_ok=false` → tandai cetak ulang label (tautkan ke cetak label dengan alasan "Stock opname").
  - `TIDAK_DITEMUKAN` → buat **usulan penghapusan** alasan `HILANG` atau tandai "dicari ulang".
  - Kondisi berubah → update kondisi aset via `AssetStatusService` (alasan "Hasil stock opname").
- [ ] **Tutup** → `DITUTUP` (semua selisih punya tindak lanjut); tanda tangan BA oleh pejabat (`opname.sign`, opsional dicatat siapa & kapan). Sesi tertutup read-only.
- [ ] Hanya 1 sesi `BERJALAN` per unit pada satu waktu.
- [ ] **Berita Acara Hasil Opname** PDF + ekspor Excel: ringkasan (jumlah sesuai/lokasi lain/tidak ditemukan/temuan), daftar per kategori hasil, tindak lanjut.

### Frontend
- [ ] **Stock Opname**: daftar sesi (nama, cakupan, progres % dicek, status).
- [ ] Detail sesi: kartu ringkasan (`StatCard` per hasil), progress bar, tabel item dengan filter hasil, tab Temuan, tombol aksi sesuai status.
- [ ] **Mode Pindai** (mobile-first, layar 360 px): pilih ruangan → kamera scan terus-menerus → setiap hasil tampil sebagai kartu (nama, kode, badge SESUAI hijau / LOKASI LAIN kuning) + pilih kondisi & centang label OK dengan tombol besar → lanjut scan berikutnya. Penghitung "32 / 45 aset di ruangan ini". Bunyi/getar singkat saat berhasil (bila didukung).
- [ ] Layar rekonsiliasi: daftar selisih dengan dropdown tindak lanjut per item.
- [ ] Hasil scan QR biasa (`/scan`) menampilkan tombol "Tandai Ditemukan" bila ada sesi aktif yang mencakup aset.

## Tes Wajib
- Snapshot hanya aset dalam cakupan & status relevan.
- Hasil SESUAI/LOKASI_LAIN benar; aset di luar cakupan ditolak.
- Rekonsiliasi mengubah sisa menjadi TIDAK_DITEMUKAN.
- Tidak bisa tutup bila ada selisih tanpa tindak lanjut.
- PJ Unit hanya bisa mengecek aset unitnya; Auditor read-only.
- Sesi kedua `BERJALAN` untuk unit sama ditolak.
- Tindak lanjut membuat mutasi/usulan hapus yang tertaut.

## Kriteria Penerimaan (UAT-07)
1. Sesi opname unit ICU (±20 aset), pindai semua kecuali 1, 1 aset dipindai di ruangan lain → selisih teridentifikasi benar → tindak lanjut → tutup → BA tercetak.

## Verifikasi Reviewer
- Uji Mode Pindai di viewport mobile (emulasi kamera atau input manual).
- Cocokkan angka ringkasan BA dengan data item.
