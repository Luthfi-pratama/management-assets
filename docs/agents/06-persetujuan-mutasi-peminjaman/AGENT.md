# Sprint 06 — Mesin Persetujuan, Mutasi & Peminjaman

**Referensi PRD:** §2.2, FR-06.1, FR-06.2, UAT-05, UAT-06  
**Ketergantungan:** Sprint 01 (delegasi), 02

## Tujuan
Membangun `ApprovalService` yang dipakai ulang (mutasi sekarang, penghapusan di Sprint 07), alur mutasi permanen dengan berita acara, dan peminjaman sementara antar unit.

## Lingkup

### Backend — Persetujuan
- [ ] Migrasi + model `approvals` (morph) (`architecture.md` §3.7).
- [ ] `ApprovalService`:
  - `createSteps(Model $approvable, int|float $value)` → langkah `PEJABAT` (seq 1) + `MANAJEMEN` (seq 2) bila `value ≥ settings.approval.management_threshold`.
  - `decide(Approval $step, User $user, bool $approve, ?string $reason)`: hanya langkah aktif terendah; user harus punya permission approve untuk modulnya (`mutation.approve`/`disposal.approve`) **dan** role sesuai step (`PEJABAT_PERSETUJUAN` untuk PEJABAT, `MANAJEMEN` untuk MANAJEMEN) **atau** delegasi aktif dari pemilik role tsb (isi `on_behalf_of_id`).
  - **Larangan diri sendiri:** pengaju (`requested_by`/`proposed_by`) tidak boleh memutuskan langkah mana pun → `SelfApprovalNotAllowed`.
  - Tolak → alasan wajib (min 10 karakter), seluruh proses berhenti. Semua langkah setuju → event `ApprovalCompleted`.
- [ ] Perintah `approvals:remind` (harian): langkah `MENUNGGU` > N hari kerja → notifikasi pengingat.
- [ ] Halaman/endpoint **Persetujuan**: daftar langkah yang menunggu user (termasuk via delegasi).

### Backend — Mutasi (permanen)
- [ ] Migrasi + model `mutations`; nomor `MUT/YYYY/MM/0001`.
- [ ] Pengajuan (`mutation.request`: PJ Unit untuk aset unitnya, atau `mutation.process`: Admin Aset): aset `SIAP_PAKAI` saja, ruangan tujuan ≠ ruangan asal, alasan wajib. Hitung `is_cross_unit`. Simpan `previous_status`.
- [ ] Admin Aset **memproses** (`mutation.process`): aset → `DALAM_MUTASI`.
  - Satu unit → langsung menunggu konfirmasi penerimaan (tanpa approval).
  - Lintas unit → `ApprovalService::createSteps($mutation, $asset->acquisition_value)`.
- [ ] Ditolak/dibatalkan → aset kembali `SIAP_PAKAI` (via service), lokasi tidak berubah.
- [ ] **Diterima** (`mutation.receive`, PJ unit tujuan) → update `room_id`/`unit_id`, tutup entri `asset_location_histories` lama & buat baru, aset → `SIAP_PAKAI`.
- [ ] Aset dengan status selain `SIAP_PAKAI` (perbaikan, dipinjam, mutasi lain, diusulkan hapus) tidak dapat diajukan.
- [ ] **Berita Acara Serah Terima** PDF (dompdf): kop RSUD (dari settings), data aset, asal/tujuan, pihak penyerah/penerima, tanggal, tanda tangan (kosong).

### Backend — Peminjaman (sementara)
- [ ] Migrasi + model `loans`; nomor `PJM/YYYY/MM/0001`.
- [ ] Pengajuan (`loan.request`: PJ Unit peminjam) untuk aset `SIAP_PAKAI` unit lain; `due_on` > `starts_on`.
- [ ] Keputusan (`loan.decide`: PJ Unit **pemilik**) setuju/tolak (alasan bila tolak).
- [ ] Serah terima (pemilik atau Admin Aset) → aset `DIPINJAM`, lokasi sementara = ruangan peminjam (entri riwayat lokasi bertipe pinjam), `unit_id` **tidak** berubah.
- [ ] Pengembalian dikonfirmasi pemilik + kondisi saat kembali → aset `SIAP_PAKAI` (bila kondisi `RUSAK_*`, tawarkan pembuatan tiket kerusakan).
- [ ] PJ unit peminjam selama `DIPINJAM` dapat melihat detail aset tsb & melapor kerusakan (perluas `visibleTo`).
- [ ] `loans:check-overdue` → notifikasi peminjam & pemilik.

### Frontend
- [ ] **Persetujuan** (badge hitungan di sidebar): daftar item menunggu (jenis, nomor, aset, nilai, pengaju, umur pengajuan), detail dengan `ApprovalStepper`, tombol Setujui / Tolak (`ReasonDialog`), label "a.n. {pejabat}" bila via delegasi.
- [ ] **Mutasi**: daftar + filter status; form pengajuan (pilih aset, ruangan tujuan bertingkat gedung→lantai→ruangan, alasan dari template/bebas); detail dengan stepper, tombol Proses/Batalkan/Terima, unduh BA.
- [ ] **Peminjaman**: tab "Pinjaman Unit Saya" & "Permintaan Masuk"; form; detail dengan aksi Setujui/Tolak/Serahkan/Kembalikan; badge "Lewat tanggal kembali".
- [ ] Detail aset: tab **Peminjaman** & riwayat lokasi menampilkan mutasi/pinjam.

## Tes Wajib
- Mutasi satu unit tanpa approval; lintas unit dengan 1 langkah; nilai ≥ ambang → 2 langkah berurutan (MANAJEMEN tidak bisa memutuskan sebelum PEJABAT).
- Pengaju yang juga pejabat tidak bisa menyetujui pengajuannya sendiri.
- Delegasi aktif bisa menyetujui (tercatat `on_behalf_of`); delegasi kedaluwarsa tidak bisa.
- Penolakan → aset kembali status semula & lokasi tetap; tolak tanpa alasan → error.
- Diterima → lokasi & unit berubah, riwayat lokasi benar.
- Aset `DALAM_PERBAIKAN` tidak bisa dimutasi/dipinjam.
- Peminjaman: pemilik saja yang memutuskan; `unit_id` tetap; peminjam bisa melihat aset selama dipinjam dan kehilangan akses setelah kembali.
- Perintah reminder & overdue (pakai `travel()`).

## Kriteria Penerimaan
1. **UAT-05:** Mutasi ICU → IGD disetujui pejabat → dikonfirmasi PJ IGD → aset pindah, riwayat mutasi tercatat, BA dapat dicetak. Ulangi dengan penolakan dan dengan pengaju = pejabat.
2. **UAT-06:** IGD meminjam infus pump ICU → disetujui → lewat tanggal → pengingat → dikembalikan → `SIAP_PAKAI`.

## Verifikasi Reviewer
- Uji 3 skenario persetujuan (ambang di bawah/atas, delegasi) di browser.
- Coba POST approve langsung dengan akun pengaju → harus ditolak.
- Cek PDF BA terbentuk & data benar.
