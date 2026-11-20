# Sprint 07 — Usulan & Persetujuan Penghapusan Aset

**Referensi PRD:** FR-06.3, §3.2 (DIUSULKAN_HAPUS → DIHAPUSKAN), UAT-08  
**Ketergantungan:** Sprint 04 (rekomendasi dari hasil tiket), 06 (`ApprovalService`)

## Tujuan
Admin Aset dapat mengusulkan penghapusan satu/banyak aset dengan rekomendasi teknis, persetujuan berjenjang, pencatatan SK, dan aset tersimpan permanen sebagai arsip `DIHAPUSKAN`.

## Lingkup

### Backend
- [ ] Migrasi + model `disposals`, `disposal_items`; nomor `HPS/YYYY/MM/0001`.
- [ ] **Draf** (`disposal.propose`, Admin Aset): pilih aset berstatus `SIAP_PAKAI` atau `TIDAK_LAIK_PAKAI` (bukan sedang mutasi/pinjam/perbaikan/usulan lain), alasan (`reason_type` + deskripsi), lampiran foto/BA. `book_value_at_proposal` disimpan saat diajukan (sementara = nilai perolehan bila `DepreciationCalculator` belum ada; catat di laporan, diperbaiki Sprint 10).
- [ ] **Minta rekomendasi teknis** → status `MENUNGGU_REKOMENDASI_TEKNIS`; aset → `DIUSULKAN_HAPUS` (simpan `previous_status`). Notifikasi teknisi bidang terkait.
- [ ] **Rekomendasi** (`disposal.recommend`, Teknisi) per item: teks rekomendasi wajib (min 20 karakter) + opsi lampiran. Alasan `HILANG` boleh tanpa rekomendasi teknis (langsung bisa diajukan).
- [ ] **Ajukan** (Admin Aset, semua item sudah direkomendasi) → `DIAJUKAN` → `ApprovalService::createSteps($disposal, total nilai perolehan item)`.
- [ ] **Ditolak** → status `DITOLAK`, semua aset kembali ke `previous_status`.
- [ ] **Disetujui** (semua langkah) → status `DISETUJUI`; Admin Aset wajib mengisi **nomor & tanggal SK Penghapusan** + bentuk tindak lanjut (pemusnahan/penjualan/hibah/lainnya) + unggah SK → baru kemudian aset → `DIHAPUSKAN` (sistem, source = disposal). Jadwal PM/kalibrasi aset dinonaktifkan.
- [ ] Aset `DIHAPUSKAN`: semua aksi tulis ditolak (policy), tetap muncul di laporan arsip & pencarian dengan filter.
- [ ] Larangan menyetujui diri sendiri tetap berlaku (dari `ApprovalService`).
- [ ] Laporan Berita Acara usulan penghapusan PDF (daftar aset, nilai, alasan, rekomendasi teknis).

### Frontend
- [ ] **Penghapusan**: daftar usulan (nomor, jumlah aset, total nilai, status), filter.
- [ ] Form draf: pilih banyak aset (DataTable dengan checkbox & filter kondisi `RUSAK_BERAT`/status `TIDAK_LAIK_PAKAI` sebagai saran), alasan, lampiran.
- [ ] Detail: `ApprovalStepper` (Draf → Rekomendasi Teknis → Persetujuan Pejabat → (Manajemen) → SK), tabel item dengan rekomendasi per item (form inline untuk teknisi), tombol aksi kontekstual, form SK setelah disetujui, unduh PDF.
- [ ] Detail aset `DIHAPUSKAN`: banner abu "Aset ini telah dihapuskan berdasarkan SK No. … tanggal …", semua tombol aksi hilang.
- [ ] Muncul di halaman **Persetujuan** (Sprint 06).
- [ ] Dari detail tiket dengan hasil `TIDAK_LAIK` → tombol "Usulkan Penghapusan" (Admin Aset) mengisi aset otomatis.

## Tes Wajib
- Alur bahagia lengkap sampai `DIHAPUSKAN` (UAT-08), termasuk nilai di atas ambang → 2 langkah.
- Tidak bisa ajukan sebelum semua rekomendasi terisi (kecuali `HILANG`).
- Ditolak → aset kembali status semula.
- Aset `DIHAPUSKAN`: update/mutasi/pinjam/tiket → ditolak.
- Aset sedang `DALAM_MUTASI` tidak bisa dimasukkan usulan.
- Non-Admin Aset tidak bisa membuat draf; non-teknisi tidak bisa memberi rekomendasi; Auditor read-only.
- `DIHAPUSKAN` tidak terjadi sebelum SK diisi.

## Kriteria Penerimaan (UAT-08)
1. Usulan penghapusan 2 aset rusak berat → rekomendasi teknisi → disetujui pejabat (+ manajemen bila di atas ambang) → SK diisi → status `DIHAPUSKAN`, data tetap terlihat di arsip, tidak dapat diubah.

## Verifikasi Reviewer
- Jalankan alur di browser; coba ubah aset yang sudah dihapuskan via request langsung.
- Cek audit log mencatat setiap langkah.
