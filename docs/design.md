# DESIGN.md — Sistem Desain SIM-Aset RSUD

> Referensi visual: *dashboard* manajemen perangkat (gaya SaaS modern, terang, bersih, kartu membulat, aksen oranye + indigo).
> Dokumen ini adalah **satu-satunya sumber kebenaran** untuk tampilan. Agent **dilarang** menambah warna, ukuran font, radius, atau bayangan di luar token di bawah ini.
> Jangan menyalin nama/logo produk dari gambar referensi. Identitas produk: **SIM-Aset RSUD**.

---

## 1. Prinsip Desain

1. **Tenang & klinis** — latar terang, banyak ruang kosong, informasi penting menonjol lewat angka besar, bukan warna ramai.
2. **Satu aksen aksi** — oranye hanya untuk aksi utama (tombol "Tambah Aset", CTA) dan gauge. Jangan dipakai untuk dekorasi.
3. **Indigo untuk data** — grafik, nilai terpilih, tab aktif sekunder.
4. **Status selalu berwarna konsisten** — warna status aset/tiket dikunci di §2.4 dan dipakai di semua halaman.
5. **Mobile-first untuk alur lapangan** — scan QR, buat tiket, dan *stock opname* harus nyaman di layar 360 px.
6. **Bahasa Indonesia** di seluruh UI; angka memakai format Indonesia (`1.250`, `Rp 3.400.000`, `1,8 rb`).

---

## 2. Token Desain

### 2.1 Warna Dasar

| Token | Hex | Pemakaian |
| :--- | :--- | :--- |
| `--color-bg` | `#FFFFFF` | Latar halaman konten |
| `--color-surface` | `#FFFFFF` | Kartu |
| `--color-surface-muted` | `#F6F5F2` | Panel dalam kartu (mis. "Perlu Tindakan"), sel kartu sekunder, item sidebar aktif |
| `--color-sidebar` | `#FFFFFF` | Sidebar |
| `--color-border` | `#E7E5E0` | Garis kartu, pemisah, input |
| `--color-border-strong` | `#D6D3CC` | Hover input, garis tabel header |
| `--color-text` | `#111111` | Teks utama, angka besar |
| `--color-text-secondary` | `#4B4B4B` | Label menu, isi tabel |
| `--color-text-muted` | `#8A8A86` | Caption, subjudul kecil ("12 aset baru minggu ini"), label sumbu grafik |
| `--color-brand` | `#1F3D2B` | Logo/ikon merek (hijau tua) |

### 2.2 Warna Aksen

| Token | Hex | Pemakaian |
| :--- | :--- | :--- |
| `--color-primary` | `#FF5A1F` | Tombol utama, gauge aktif, angka sorotan ("130 / 152") |
| `--color-primary-hover` | `#E84D15` | Hover tombol utama |
| `--color-primary-soft` | `#FFEDE5` | Latar lembut elemen oranye |
| `--color-accent` | `#3B3F91` | Bar terpilih, badge hitungan sidebar, link penting |
| `--color-accent-line` | `#8B86E3` | Garis grafik |
| `--color-accent-soft` | `#E4E2F8` | Bar grafik non-aktif, latar lembut indigo |
| `--color-dark` | `#111111` | Tab/pill aktif (latar hitam, teks putih), tooltip grafik |

### 2.3 Warna Semantik

| Token | Teks | Latar | Pemakaian |
| :--- | :--- | :--- | :--- |
| `success` | `#15803D` | `#E7F6EC` | Tren naik positif ("↑ 37,8%"), lulus kalibrasi |
| `warning` | `#B45309` | `#FEF3E2` | Mendekati jatuh tempo, SLA hampir habis |
| `danger` | `#B91C1C` | `#FDECEC` | Lewat jatuh tempo, rusak berat, ditolak |
| `info` | `#1D4ED8` | `#E8EFFD` | Informasi netral, proses berjalan |
| `neutral` | `#4B4B4B` | `#F1F0EC` | Draf, dibatalkan |

### 2.4 Peta Warna Status (WAJIB konsisten)

**Status operasional aset**

| Status | Label UI | Varian badge |
| :--- | :--- | :--- |
| `TERDAFTAR_DRAFT` | Draf | `neutral` |
| `SIAP_PAKAI` | Siap Pakai | `success` |
| `DALAM_PERBAIKAN` | Dalam Perbaikan | `warning` |
| `TIDAK_LAIK_PAKAI` | Tidak Laik Pakai | `danger` |
| `DALAM_MUTASI` | Dalam Mutasi | `info` |
| `DIPINJAM` | Dipinjam | `info` |
| `DIUSULKAN_HAPUS` | Diusulkan Hapus | `warning` |
| `DIHAPUSKAN` | Dihapuskan | `neutral` (teks dicoret tidak perlu) |

**Kondisi fisik:** `BAIK` → `success`, `RUSAK_RINGAN` → `warning`, `RUSAK_BERAT` → `danger`.

**Penanda kepatuhan:** `PERLU_KALIBRASI`, `PERLU_SERVIS`, `GARANSI_HAMPIR_HABIS` → badge `warning` dengan ikon; bila sudah lewat jatuh tempo → `danger`.

**Urgensi tiket:** Rendah `neutral`, Sedang `info`, Tinggi `warning`, Kritis `danger` (+ titik berdenyut).

**Status tiket / mutasi / peminjaman / penghapusan:** status awal (`BARU`, `DIAJUKAN`, `DRAF`) `neutral`; proses (`DITUGASKAN`, `DIKERJAKAN`, `MENUNGGU_*`, `DI_VENDOR`, `DISETUJUI`, `DIPINJAM`, `BERJALAN`) `info`; hasil baik (`SELESAI`, `DITUTUP`, `DITERIMA`, `DIKEMBALIKAN`) `success`; hasil negatif (`DITOLAK`, `DIBATALKAN`) `danger`/`neutral`.

### 2.5 Tipografi

* **Font:** `Plus Jakarta Sans` (Google Fonts, 400/500/600/700), fallback `ui-sans-serif, system-ui, sans-serif`.
* **Angka** memakai `font-variant-numeric: tabular-nums` di tabel & KPI.

| Token | Ukuran / Line-height | Berat | Pemakaian |
| :--- | :--- | :--- | :--- |
| `display` | 56 / 60 px | 600 | Angka gauge ("79%") |
| `h1` | 28 / 36 px | 600 | Judul halaman ("Selamat datang, …") |
| `kpi` | 32 / 38 px | 600 | Angka KPI kartu ("1.8K", "Rp 3.400") |
| `h2` | 20 / 28 px | 600 | Judul kartu ("Utilisasi Aset") |
| `h3` | 16 / 24 px | 600 | Subjudul section |
| `body` | 14 / 20 px | 400–500 | Teks umum, menu, tabel |
| `caption` | 12 / 16 px | 400 | Keterangan, label sumbu, *section label* |
| `overline` | 11 / 16 px, `letter-spacing: 0.08em`, UPPERCASE | 500 | Label grup sidebar ("UMUM", "OPERASIONAL") |

### 2.6 Spasi, Radius, Bayangan

* **Skala spasi (px):** 4, 8, 12, 16, 20, 24, 32, 40, 48. Padding kartu standar **20–24 px**; jarak antar kartu **16 px**; padding halaman **24–32 px**.
* **Radius:** `--radius-sm 8px` (input kecil, badge kotak), `--radius-md 12px` (item sidebar, input, panel dalam), `--radius-lg 16px` (kartu), `--radius-full 9999px` (tombol pill, tab pill, avatar, badge status).
* **Bayangan:** kartu **tanpa bayangan**, cukup `1px solid var(--color-border)`. Bayangan hanya untuk elemen melayang: `--shadow-pop: 0 8px 24px rgba(17,17,17,0.08)` (dropdown, popover, tooltip, modal).

### 2.7 Ikon

* Library: **lucide-react**, *stroke* 1.75, ukuran 18 px (menu), 16 px (dalam tombol/badge), 20 px (header kartu).
* Ikon di dalam lingkaran `40px` berlatar putih + border untuk daftar "Perlu Tindakan" (seperti logo aplikasi pada referensi).

---

## 3. Tata Letak (*Layout*)

### 3.1 Kerangka Aplikasi (Desktop ≥ 1024 px)

```
┌──────────────┬────────────────────────────────────────────────────────┐
│ [Logo]       │ [🔍 Cari aset atau perintah…  Ctrl K]     (?) (🔔•) [Avatar Nama ▾] │  ← Topbar 72px, border-bottom
│              ├────────────────────────────────────────────────────────┤
│ [+ Tambah    │  Judul halaman (h1)                       [Filter periode ▾] │
│    Aset]     │  Subjudul / tanggal (caption)                              │
│              │                                                            │
│ UMUM         │  ┌───────────┐ ┌───────────┐ ┌───────────┐                 │
│  Dashboard   │  │  Kartu    │ │  Kartu    │ │  Kartu    │   Grid 12 kolom  │
│  Daftar Aset │  └───────────┘ └───────────┘ └───────────┘   gap 16px       │
│  Scan QR     │                                                            │
│ OPERASIONAL  │                                                            │
│  Tiket …     │                                                            │
│ PENGATURAN   │                                                            │
│  …      [8]  │                                                            │
└──────────────┴────────────────────────────────────────────────────────┘
   Sidebar 240px, border-right
```

* **Sidebar (240 px):** logo di atas; tombol utama pill oranye lebar penuh ("+ Tambah Aset" — hanya tampil bila user punya izin); grup menu dengan *overline*; item menu tinggi 40 px, radius 12 px, ikon + label; item aktif: latar `surface-muted`, teks `text` 600, ikon oranye. Badge hitungan (mis. tiket menunggu) = lingkaran/kotak kecil indigo `accent` teks putih, rata kanan.
* **Topbar (72 px):** kotak pencarian (lebar 360 px, radius 12, ikon kaca pembesar, hint shortcut `Ctrl K` dalam chip abu) — membuka *command palette* pencarian aset; di kanan: ikon bantuan, lonceng notifikasi (titik indigo bila ada belum dibaca), avatar bulat 36 px + nama + chevron (menu profil/keluar).
* **Konten:** maks lebar 1440 px, padding 32 px; header halaman = h1 + caption di kiri, kontrol (filter periode/aksi) di kanan sebagai tombol *outline pill*.

### 3.2 Tablet & Mobile

* **< 1024 px:** sidebar menjadi *drawer* (tombol hamburger di topbar); pencarian menyusut menjadi ikon.
* **< 640 px:** grid kartu 1 kolom; tabel berubah menjadi **daftar kartu** (setiap baris = kartu berisi nama, kode, badge status, aksi "⋯"); tombol aksi utama halaman menjadi tombol melayang (FAB) oranye di kanan bawah; **bottom navigation** 4 item untuk role lapangan: Beranda, Scan QR, Tiket, Notifikasi.

### 3.3 Grid Dashboard (mengikuti referensi)

```
┌──────────────────┬──────────────────┬──────────────────┐
│ GAUGE            │ KPI: Total Aset  │ Biaya Pemeliharaan│
│ Kesiapan Alat    ├────────┬─────────┤ (grafik garis)    │
│ 79%              │ KPI    │ KPI     │                   │
│ Perlu Tindakan   ├────────┴─────────┴───────────────────┤
│ (daftar 4 item)  │ Utilisasi / Tiket per hari (bar)     │
└──────────────────┴──────────────────────────────────────┘
   4 kolom               8 kolom
```

---

## 4. Komponen

### 4.1 Tombol
| Varian | Gaya |
| :--- | :--- |
| `primary` | Pill, latar `primary`, teks putih 600, tinggi 44 px (besar) / 36 px (standar), ikon kiri opsional |
| `secondary` | Pill, latar putih, border `border`, teks `text`, hover latar `surface-muted` |
| `dark` | Pill, latar `dark`, teks putih — untuk tab/segmen aktif |
| `ghost` | Tanpa border, hover `surface-muted` — aksi tabel |
| `icon` | Lingkaran 36 px, latar `surface-muted` atau putih + border; berisi ikon `chevron-right` untuk tautan kartu |
| `danger` | Pill, latar `danger` teks putih — hanya untuk tolak/batalkan, selalu dengan dialog konfirmasi |

Status *disabled*: opasitas 50%, kursor *not-allowed*. *Loading*: spinner menggantikan ikon, teks tetap.

### 4.2 Kartu
* `Card`: latar putih, border 1 px, radius 16, padding 20–24.
* `Card.Header`: ikon 20 px + judul `body` 500 (kartu KPI) atau `h2` (kartu besar); kanan: tombol `icon` chevron atau kontrol.
* `Card.Muted`: panel dalam berlatar `surface-muted`, radius 12.

### 4.3 Kartu KPI (*Stat Card*)
```
[ikon] Label kecil              (›)
1.250                           ← kpi
12 aset baru minggu ini         ← caption muted   [↑ 37,8%] ← badge success/danger
```
Kartu KPI bisa dibagi dua sel (kiri putih, kanan `surface-muted`) seperti kartu "Devices | Apps" pada referensi.

### 4.4 Gauge (Radial Tick Gauge)
* Setengah lingkaran (±220°) dari ~40 garis tik; tik terisi = `primary`, sisa = `#D9D9D6`; indikator segitiga kecil hitam di posisi nilai.
* Di tengah: angka `display` + "%" ukuran h2; di bawah: "Skor Anda **130 / 152**" (angka oranye).
* Dipakai untuk: **Indeks Kesiapan Alat** (% aset medis `SIAP_PAKAI` & kalibrasi valid) atau **Kepatuhan PM**.
* Implementasi: SVG kustom (komponen `TickGauge`), bukan library.

### 4.5 Daftar "Perlu Tindakan"
Panel `surface-muted` berisi item dipisah garis: ikon dalam lingkaran putih 40 px, caption muted di atas ("12 aset"), judul `body` 500 di bawah ("Kalibrasi lewat jatuh tempo"). Item dapat diklik → halaman terfilter. Item untuk SIM-Aset: kalibrasi lewat jatuh tempo, tiket melewati SLA, garansi akan habis, mutasi/penghapusan menunggu persetujuan.

### 4.6 Grafik
* Library: **Recharts** (melalui komponen chart shadcn/ui).
* **Garis:** stroke `accent-line` 2 px, `type="monotone"`, tanpa area; titik aktif = lingkaran 8 px isi `accent-line` + ring putih; tooltip = kotak putih radius 8 + `shadow-pop`, teks "24 Sep, Rp 20 jt".
* **Bar:** bar radius 6 px atas-bawah, warna `accent-soft`; bar terpilih/hari ini `accent`; garis referensi putus-putus abu dengan label pill hitam ("12 jam") di kiri.
* Sumbu: label `caption` muted, tanpa garis sumbu, grid horizontal tipis `border` atau tanpa grid.
* Selalu ada *empty state* ("Belum ada data untuk periode ini").

### 4.7 Tab / Segmented Control
Pill: aktif = `dark` (latar hitam teks putih), tidak aktif = putih + border. Contoh: "Alat Medis | Non-Medis".

### 4.8 Dropdown / Select
Tombol pill `secondary` + chevron-down ("Bulan Ini ▾"); menu melayang radius 12 + `shadow-pop`.

### 4.9 Badge
* **Status:** pill, tinggi 22 px, padding x 10, `caption` 500, latar & teks dari §2.3, titik bulat 6 px di kiri.
* **Tren:** "↑ 37,8%" `caption` 500, latar `success`/`danger` soft, radius 6.
* **Hitungan:** kotak 20×20 radius 6 latar `accent` teks putih.

### 4.10 Tabel Data
* Header: `caption` 500 UPPERCASE muted, latar putih, border-bottom `border-strong`.
* Baris: tinggi 52 px, border-bottom `border`, hover `surface-muted`; kolom pertama = nama (500) + kode di bawah (caption muted).
* Toolbar di atas tabel: pencarian (kiri), filter pill (status, unit, kategori), tombol ekspor `secondary`, tombol tambah `primary` (kanan).
* Paginasi di bawah: "Menampilkan 1–20 dari 312" + tombol prev/next `icon`.
* Kolom aksi: tombol `ghost` "⋯" membuka dropdown.

### 4.11 Form
* Label `body` 500 di atas input; tanda wajib `*` warna `danger`.
* Input tinggi 40 px, radius 12, border `border`; fokus: border `accent` + ring 3 px `accent-soft`.
* Pesan error di bawah input, `caption` warna `danger`, bahasa jelas ("Nomor seri sudah terdaftar untuk merek ini").
* Form panjang dibagi **section kartu** (Identitas, Lokasi, Perolehan & Nilai, Teknis & Kalibrasi, Lampiran) dengan tombol simpan *sticky* di bawah.
* Unggah berkas: area *drop* bergaris putus radius 12, daftar berkas dengan ikon tipe & ukuran.

### 4.12 Dialog, Drawer, Toast
* **Dialog** (konfirmasi, tolak dengan alasan): radius 16, `shadow-pop`, maks lebar 480 px, tombol kanan bawah.
* **Drawer kanan** (detail cepat, form singkat): lebar 480 px desktop, layar penuh di mobile.
* **Toast** (sonner): kanan atas desktop, atas-tengah mobile; sukses/galat/info.

### 4.13 Timeline Riwayat
Garis vertikal tipis `border`, titik 10 px berwarna varian status, judul `body` 500, waktu & pelaku `caption` muted. Dipakai di detail aset (riwayat status, lokasi, servis), detail tiket, dan alur persetujuan (stepper).

### 4.14 Stepper Persetujuan
Horizontal (desktop) / vertikal (mobile): Diajukan → Disetujui Pejabat → Disetujui Manajemen (bila perlu) → Diterima. Langkah selesai = lingkaran `success` ✓, aktif = ring `primary`, belum = abu.

### 4.15 Empty State, Loading, Error
* **Empty:** ikon lucide 40 px muted dalam lingkaran `surface-muted`, judul h3, deskripsi caption, tombol aksi bila relevan.
* **Loading:** *skeleton* berbentuk sama dengan konten (bukan spinner layar penuh).
* **403:** halaman "Anda tidak memiliki akses ke halaman ini" + tombol kembali ke Dashboard.

### 4.16 Halaman Scan QR (Mobile)
Kamera layar penuh dengan bingkai pemindai radius 16 bergaris oranye; tombol senter & input kode manual di bawah; hasil scan langsung membuka detail aset dengan aksi cepat besar (44 px): "Laporkan Kerusakan", "Lihat Riwayat", (opname aktif) "Tandai Ditemukan".

### 4.17 Label QR (Cetak)
50 × 25 mm: QR 20 × 20 mm di kiri; kanan: nama RSUD (caption 700), kode inventaris (monospace 600), nama aset (maks 2 baris), unit. Hitam-putih saja (ramah printer termal). Versi A4: grid label dengan garis potong tipis.

---

## 5. Peta Menu (Sidebar) per Role

| Grup | Menu | Ikon lucide | Role yang melihat |
| :--- | :--- | :--- | :--- |
| UMUM | Dashboard | `layout-dashboard` | Semua |
| UMUM | Daftar Aset | `boxes` | Semua (PJ/Staf Unit: unit sendiri) |
| UMUM | Scan QR | `scan-line` | Semua |
| OPERASIONAL | Tiket Kerusakan | `wrench` | PJ Unit, Staf Unit, Teknisi, Admin Aset, Pejabat/Manajemen, Auditor |
| OPERASIONAL | PM & Kalibrasi | `calendar-check` | Teknisi, Admin Aset, PJ Unit, Auditor, Manajemen |
| OPERASIONAL | Penerimaan Aset | `package-check` | Admin Aset, Teknisi, PJ Unit |
| OPERASIONAL | Peminjaman | `arrow-left-right` | Admin Aset, PJ Unit |
| OPERASIONAL | Mutasi | `truck` | Admin Aset, PJ Unit, Pejabat |
| OPERASIONAL | Stock Opname | `clipboard-list` | Admin Aset, PJ Unit, Pejabat |
| OPERASIONAL | Penghapusan | `archive-x` | Admin Aset, Teknisi, Pejabat/Manajemen, Auditor |
| OPERASIONAL | Persetujuan | `stamp` | Pejabat, Manajemen (badge = jumlah menunggu) |
| LAPORAN | Laporan | `file-bar-chart` | Sesuai role |
| LAPORAN | Audit Log | `shield-check` | Super Admin, Auditor |
| PENGATURAN | Master Data | `database` | Super Admin (lainnya read-only) |
| PENGATURAN | Pengguna & Role | `users` | Super Admin |
| PENGATURAN | Garansi & Kontrak | `file-badge` | Admin Aset |
| PENGATURAN | Konfigurasi | `settings` | Super Admin |
| DUKUNGAN | Bantuan | `circle-help` | Semua |

Menu yang tidak diizinkan **tidak ditampilkan**, dan rutenya tetap ditolak di server (403).

---

## 6. Pemetaan Dashboard Referensi → SIM-Aset

| Elemen referensi | Versi SIM-Aset |
| :--- | :--- |
| "Welcome Jonathan Cook" + tanggal | "Selamat datang, {nama}" + "Ringkasan Aset — Kamis, 20 November 2026" |
| Filter "This Month" | Filter periode: Hari Ini / Minggu Ini / Bulan Ini / Tahun Ini / Rentang |
| Gauge "Ave Points 79%" | **Indeks Kesiapan Alat Medis** — "Alat siap pakai **130 / 152**" |
| "Areas To Address" | **Perlu Tindakan**: kalibrasi lewat jatuh tempo, tiket lewat SLA, garansi habis ≤ 60 hari, pengajuan menunggu persetujuan |
| "User Profiles 1.8K" | **Total Aset** — "12 aset baru bulan ini" |
| "Devices 2.8K / Apps 84" | **Tiket Aktif** / **Jadwal PM-Kalibrasi ≤ 30 hari** |
| "Monthly expenses $3,400" + grafik garis | **Biaya Pemeliharaan** bulan ini (Rp) + tren 12 bulan |
| "Asset Utilization 8.4 Hrs" + bar | **Tiket Kerusakan per Hari** (atau MTTR rata-rata) dengan tab "Alat Medis / Non-Medis"; garis referensi = target SLA |
| "+ Add Asset" | "+ Tambah Aset" (Admin Aset) / "+ Laporkan Kerusakan" (PJ/Staf Unit) |

Isi dashboard menyesuaikan role (lihat `docs/agents/10-dashboard-laporan-audit/AGENT.md`).
