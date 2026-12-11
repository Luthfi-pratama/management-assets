# Rencana Sprint SIM-Aset RSUD

## Alur Kerja

```
┌────────────┐   1. buka AGENT.md sprint    ┌──────────────┐  2. laporan sprint   ┌──────────────┐
│  Pengguna  │ ───────────────────────────► │  Antigravity │ ───────────────────► │ reports/     │
└────────────┘                              └──────────────┘                      │ sprint-NN.md │
      ▲                                            ▲                              └──────┬───────┘
      │ 5. lanjut sprint berikutnya                │ 4. perbaikan (bila ada temuan)      │ 3. "sprint NN selesai"
      │                                            │                                     ▼
      └──────────────────────────────── reviews/sprint-NN-review.md ◄──────────── Claude (reviewer)
```

1. **Pengguna** membuka Antigravity di folder proyek dan memberi prompt (lihat di bawah).
2. **Antigravity** mengerjakan sprint, menjalankan tes, menulis `reports/sprint-NN.md`, memperbarui tabel status.
3. **Pengguna** memberi tahu Claude: *"Sprint NN selesai, tolong dites."*
4. **Claude** memverifikasi (tes otomatis + uji browser + tinjau kode terhadap `AGENT.md` & PRD) dan menulis `reviews/sprint-NN-review.md` berisi verdict **LULUS / LULUS DENGAN CATATAN / PERLU PERBAIKAN**.
5. Bila **PERLU PERBAIKAN** → jalankan sprint perbaikan di Antigravity, lalu ulangi langkah 3. Bila lulus → sprint berikutnya.

### Prompt untuk Antigravity

Sprint baru:
```
Baca AGENTS.md, lalu kerjakan sprint sesuai docs/agents/00-fondasi/AGENT.md. Ikuti Definition of Done dan tulis laporan sprint di akhir.
```
(atau gunakan workflow `/sprint` dari `.agent/workflows/sprint.md`)

Sprint perbaikan:
```
Baca AGENTS.md, lalu perbaiki semua temuan berstatus WAJIB PERBAIKI di docs/sprints/reviews/sprint-NN-review.md. Perbarui laporan docs/sprints/reports/sprint-NN.md bagian "Perbaikan".
```

> Tips: mulai **percakapan Antigravity baru untuk tiap sprint** agar konteks bersih. Commit git di akhir setiap sprint (`git commit -m "sprint NN: ..."`) supaya reviewer bisa melihat diff per sprint.

## Daftar Sprint & Status

| No | Sprint | AGENT.md | UAT terkait | Status | Review |
| :---: | :--- | :--- | :--- | :--- | :--- |
| 00 | Fondasi, Auth, RBAC, Kerangka UI | [00-fondasi](../agents/00-fondasi/AGENT.md) | UAT-11 | Lulus | [review](reviews/sprint-00-review.md) |
| 01 | Master Data, Pengguna, Konfigurasi | [01-master-data-user](../agents/01-master-data-user/AGENT.md) | UAT-01 (sebagian) | Lulus | [review](reviews/sprint-01-review.md) |
| 02 | Data Aset, Impor, Label QR, Scan | [02-aset-label-qr](../agents/02-aset-label-qr/AGENT.md) | UAT-01, UAT-02 | Lulus | [review](reviews/sprint-02-review.md) |
| 03 | Penerimaan Aset Baru | [03-penerimaan-aset](../agents/03-penerimaan-aset/AGENT.md) | — | Lulus | [review](reviews/sprint-03-review.md) |
| 04 | Tiket Kerusakan & Corrective | [04-tiket-kerusakan](../agents/04-tiket-kerusakan/AGENT.md) | UAT-03 | Selesai (menunggu review) | [sprint-04](reports/sprint-04.md) |
| 05 | PM & Kalibrasi | [05-pm-kalibrasi](../agents/05-pm-kalibrasi/AGENT.md) | UAT-04 | Selesai (menunggu review) | [sprint-05](reports/sprint-05.md) |
| 06 | Persetujuan, Mutasi, Peminjaman | [06-persetujuan-mutasi-peminjaman](../agents/06-persetujuan-mutasi-peminjaman/AGENT.md) | UAT-05, UAT-06 | Selesai (menunggu review) | [sprint-06](reports/sprint-06.md) |
| 07 | Penghapusan Aset | [07-penghapusan](../agents/07-penghapusan/AGENT.md) | UAT-08 | Selesai (menunggu review) | [sprint-07](reports/sprint-07.md) |
| 08 | Stock Opname | [08-stock-opname](../agents/08-stock-opname/AGENT.md) | UAT-07 | Selesai (menunggu review) | [sprint-08](reports/sprint-08.md) |
| 09 | Garansi, Kontrak, Notifikasi | [09-garansi-notifikasi](../agents/09-garansi-notifikasi/AGENT.md) | — | Selesai (menunggu review) | [sprint-09](reports/sprint-09.md) |
| 10 | Penyusutan, Dashboard, Laporan, Audit Log | [10-dashboard-laporan-audit](../agents/10-dashboard-laporan-audit/AGENT.md) | UAT-09, UAT-10 | Selesai (menunggu review) | [sprint-10](reports/sprint-10.md) |
| 11 | Hardening, Backup, Persiapan UAT | [11-hardening-uat](../agents/11-hardening-uat/AGENT.md) | UAT-01 s.d. UAT-13 | Belum mulai | — |

Nilai Status: `Belum mulai` · `Dikerjakan` · `Selesai (menunggu review)` · `Perlu perbaikan` · `Lulus`.

## Urutan & Ketergantungan

```
00 → 01 → 02 ─┬→ 03 ─┐
              ├→ 04 ─┼→ 05
              └→ 06 ─┴→ 07 → 08 → 09 → 10 → 11
```
Jalankan berurutan sesuai nomor. Sprint 03 dan 04 tidak saling bergantung kuat, tetapi tetap disarankan berurutan karena berbagi `AssetStatusService` & jadwal.
