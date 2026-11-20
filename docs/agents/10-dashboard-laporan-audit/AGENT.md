# Sprint 10 — Penyusutan, Dashboard, Laporan & Audit Log

**Referensi PRD:** FR-10.1–FR-10.4, §1.5 (metrik), UAT-09, UAT-10  
**Ketergantungan:** Sprint 02–09

## Tujuan
Menyajikan nilai buku aset, dashboard per role sesuai desain referensi, laporan siap audit (Excel/CSV/PDF), dan penampil audit log.

## Lingkup

### Backend — Penyusutan (FR-10.1)
- [ ] `DepreciationCalculator::bookValueAt(Asset $asset, Carbon $date): array{accumulated, book_value, period_depreciation}`:
  - Garis lurus: `(acquisition_value − residual_value) / useful_life_months` per bulan; periode sesuai `settings.depreciation.period` (MONTHLY/SEMESTER/YEARLY — semester/tahun = akumulasi bulan dalam periode penuh yang sudah lewat).
  - Mulai bulan berikutnya setelah `acquisition_date` (dokumentasikan konvensi di laporan & beri konfigurasi `depreciation.start` = `NEXT_MONTH`/`SAME_MONTH`).
  - Berhenti di `residual_value`; aset `is_extracomptable` tidak disusutkan; aset `DIHAPUSKAN` berhenti per tanggal SK.
  - Pembulatan ke rupiah penuh, sisa pembulatan diserap periode terakhir.
- [ ] Perbaiki Sprint 07: `book_value_at_proposal` memakai kalkulator.
- [ ] Tampilkan nilai buku di detail aset (kecuali `STAF_UNIT`).

### Backend — Dashboard (FR-10.2)
- [ ] `DashboardService` dengan query teragregasi (cache 5 menit, filter periode & unit, hormati `visibleTo`):
  - Total aset & total nilai perolehan/nilai buku; aset baru dalam periode.
  - Distribusi status & kondisi.
  - **Indeks Kesiapan Alat Medis** = aset kategori MEDIS berstatus `SIAP_PAKAI` dengan kalibrasi valid / total aset MEDIS aktif (gauge).
  - **Perlu Tindakan**: jumlah kalibrasi lewat jatuh tempo, tiket lewat SLA, garansi ≤ 60 hari, pengajuan menunggu persetujuan user.
  - Tiket aktif; jadwal PM/kalibrasi ≤ 30 hari; tiket per hari (14 hari terakhir); **MTTR** (rata-rata `created_at → completed_at`, jam) & rata-rata waktu respons; **kepatuhan PM/kalibrasi** (% record dengan `performed_on ≤ jatuh tempo` dalam periode); **uptime alat medis kritis** (% waktu `SIAP_PAKAI` dari history status dalam periode); biaya pemeliharaan per bulan (12 bulan, tiket + record); **Top 10** aset paling sering rusak & biaya tertinggi.
  - Tren % dibanding periode sebelumnya untuk KPI utama.
- [ ] Varian per role:
  - `MANAJEMEN`/`PEJABAT`: eksekutif penuh (semua unit).
  - `ADMIN_ASET`: penuh + persetujuan/mutasi berjalan.
  - `TEKNISI`: antrean bidang, jatuh tempo bidang, MTTR pribadi.
  - `PJ_UNIT`/`STAF_UNIT`: aset unit, tiket unit, jatuh tempo unit (tanpa nilai rupiah untuk staf).
  - `AUDITOR`: ringkasan + tautan laporan.

### Backend — Laporan (FR-10.3)
- [ ] `report.*` per role (PRD §2.1). Setiap laporan: filter (periode, unit, ruangan, kategori, status), pratinjau tabel di layar, ekspor **Excel**, **CSV**, **PDF** (kop RSUD dari settings, judul, periode, tanggal cetak, nama pencetak, nomor halaman).
  1. Daftar aset per ruangan/unit/kategori (**KIR**)
  2. Riwayat pemeliharaan & kalibrasi
  3. Riwayat mutasi & peminjaman
  4. Aset rusak & dihapuskan
  5. Penyusutan (nilai perolehan, akumulasi, nilai buku per tanggal)
  6. Hasil stock opname
  7. Rekap biaya pemeliharaan (per unit/kategori/bulan)
  8. Kinerja pemeliharaan (MTTR, kepatuhan PM, SLA)
- [ ] Ekspor besar (> 2.000 baris) via queue + notifikasi saat siap unduh; target ≤ 30 detik untuk ukuran pilot.
- [ ] Setiap ekspor dicatat di audit log (jenis laporan, filter).

### Backend — Audit Log (FR-10.4)
- [ ] Penampil (`audit.view`: Super Admin, Auditor): filter pengguna, modul (log_name/subject_type), aset, peristiwa, rentang waktu; detail menampilkan diff sebelum/sesudah.
- [ ] Ekspor log (`audit.export`) Excel/CSV.
- [ ] Verifikasi tidak ada rute ubah/hapus log; tes memastikan.
- [ ] Pastikan semua peristiwa FR-10.4 tercatat — buat tes "cakupan audit" yang menjalankan aksi utama tiap modul dan memeriksa entri log.

### Frontend
- [ ] **Dashboard** mengikuti grid `design.md` §3.3 & pemetaan §6: `TickGauge` Kesiapan + `ActionList` Perlu Tindakan (4 kolom), `StatCard` Total Aset, `StatCard` terbagi Tiket Aktif | Jadwal ≤30 hari, kartu grafik garis Biaya Pemeliharaan, kartu grafik bar Tiket per Hari dengan tab "Alat Medis / Non-Medis" & garis referensi; baris kedua: distribusi status (bar horizontal/donut sederhana), KPI MTTR/Kepatuhan/Uptime, tabel Top 10. Filter periode dropdown pill. Skeleton saat memuat, EmptyState bila kosong.
- [ ] **Laporan**: halaman indeks kartu jenis laporan → halaman laporan (filter + pratinjau DataTable + tombol ekspor).
- [ ] **Audit Log**: DataTable + drawer detail diff (merah/hijau).

## Tes Wajib
- `DepreciationCalculator` (unit, data-driven): ≥ 8 kasus termasuk residu, ekstrakomptabel, umur habis, dihapuskan, periode semester/tahunan, pembulatan.
- Angka dashboard pada dataset terkontrol sesuai perhitungan manual (kesiapan, MTTR, kepatuhan, uptime).
- PJ Unit hanya melihat angka unitnya; Staf Unit tidak menerima field rupiah dalam props.
- Ekspor tiap laporan menghasilkan file dengan baris sesuai filter; role tanpa izin → 403.
- Audit log tidak dapat diubah/dihapus via rute apa pun; cakupan audit lengkap.

## Kriteria Penerimaan
1. **UAT-09:** nilai buku 5 aset sampel = perhitungan manual (selisih ≤ Rp 1). Sertakan tabel 5 aset tersebut di laporan sprint.
2. **UAT-10:** ekspor KIR & riwayat servis ke Excel & PDF akurat; setiap aksi perubahan tercatat lengkap di Audit Log.
3. Dashboard secara visual sesuai referensi & `design.md`.

## Verifikasi Reviewer
- Hitung ulang manual 5 aset & 3 KPI dashboard dari database.
- Bandingkan dashboard dengan gambar referensi (tata letak, gauge bertik, kartu terbagi, grafik garis & bar bergaya).
- Buka PDF laporan: kop, periode, nomor halaman, format Rupiah.
