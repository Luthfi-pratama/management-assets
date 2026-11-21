# FRONTEND.md — Panduan Implementasi Antarmuka

> Wajib dibaca bersama `docs/design.md`. Dokumen ini menjelaskan **cara** mengimplementasikan desain.

## 1. Stack Frontend

| Kebutuhan | Pilihan |
| :--- | :--- |
| Jembatan backend–frontend | **Inertia.js** (bawaan Laravel React Starter Kit) |
| UI library | **React + TypeScript** |
| Styling | **Tailwind CSS** (token dari `design.md` dipetakan ke tema) |
| Komponen dasar | **shadcn/ui** (Radix) — disesuaikan dengan token, bukan gaya default |
| Ikon | **lucide-react** |
| Grafik | **Recharts** via komponen `chart` shadcn |
| Tabel | **@tanstack/react-table** + paginasi/filter/sortir **di sisi server** |
| Form | `useForm` Inertia (validasi utama di server — Laravel Form Request) |
| Toast | **sonner** |
| Scan QR | **html5-qrcode** |
| Tanggal | **date-fns** dengan locale `id` |
| Route helper | **Ziggy** (`route('assets.show', id)`) |

> Alasan memilih Inertia + React (bukan Filament): desain referensi adalah *dashboard* kustom (gauge, kartu KPI terbagi, grafik bergaya). Membangunnya dengan shadcn/Tailwind jauh lebih presisi dibanding memaksa tema panel admin.

## 2. Pemetaan Token ke Tailwind

> **Catatan (setelah Sprint 00):** proyek memakai Tailwind v3 — token didefinisikan sebagai variabel CSS di `:root` (`resources/css/app.css`) dan dipetakan ke nama kelas di `tailwind.config.js` (`theme.extend.colors`, `borderRadius`, `boxShadow`). Nilai token di bawah tetap berlaku.

Nilai token (sumber: `design.md`):

```css
@theme {
  --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;

  --color-bg: #FFFFFF;
  --color-surface: #FFFFFF;
  --color-surface-muted: #F6F5F2;
  --color-border: #E7E5E0;
  --color-border-strong: #D6D3CC;
  --color-text: #111111;
  --color-text-secondary: #4B4B4B;
  --color-text-muted: #8A8A86;
  --color-brand: #1F3D2B;

  --color-primary: #FF5A1F;
  --color-primary-hover: #E84D15;
  --color-primary-soft: #FFEDE5;
  --color-accent: #3B3F91;
  --color-accent-line: #8B86E3;
  --color-accent-soft: #E4E2F8;
  --color-dark: #111111;

  --color-success: #15803D;  --color-success-soft: #E7F6EC;
  --color-warning: #B45309;  --color-warning-soft: #FEF3E2;
  --color-danger:  #B91C1C;  --color-danger-soft:  #FDECEC;
  --color-info:    #1D4ED8;  --color-info-soft:    #E8EFFD;
  --color-neutral: #4B4B4B;  --color-neutral-soft: #F1F0EC;

  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 16px;

  --shadow-pop: 0 8px 24px rgba(17, 17, 17, 0.08);
}
```

Variabel shadcn (`--primary`, `--border`, `--ring`, `--radius`, dll.) **dipetakan** ke token di atas agar komponen shadcn otomatis sesuai. Mode gelap **tidak** dibuat pada pilot.

**Larangan:** kelas warna mentah Tailwind (`bg-orange-500`, `text-gray-400`, `bg-[#abc]`), bayangan selain `shadow-pop`, radius selain token.

## 3. Struktur Folder

```
resources/js/
├── app.tsx
├── types/                     # tipe TS: models.ts, enums.ts (mirror enum PHP), inertia.d.ts
├── lib/
│   ├── format.ts              # formatRupiah, formatNumber, formatCompact (1,8 rb), formatDate (id-ID)
│   ├── status.ts              # peta enum → {label, variant}  ← satu-satunya sumber label/warna status
│   └── permissions.ts         # can(user, 'asset.create')
├── hooks/
│   └── use-can.ts
├── layouts/
│   ├── app-layout.tsx         # sidebar + topbar + konten
│   ├── auth-layout.tsx
│   └── print-layout.tsx       # label & berita acara
├── components/
│   ├── ui/                    # komponen shadcn (button, card, badge, dialog, ...)
│   ├── app/                   # sidebar.tsx, topbar.tsx, command-search.tsx, notification-bell.tsx, user-menu.tsx, mobile-bottom-nav.tsx
│   ├── data/                  # data-table.tsx, table-toolbar.tsx, pagination.tsx, filter-pill.tsx, export-button.tsx
│   ├── display/               # stat-card.tsx, tick-gauge.tsx, action-list.tsx, status-badge.tsx, trend-badge.tsx, timeline.tsx, approval-stepper.tsx, empty-state.tsx, page-header.tsx
│   ├── charts/                # line-chart-card.tsx, bar-chart-card.tsx
│   └── form/                  # form-section.tsx, field.tsx, select-field.tsx, date-field.tsx, money-field.tsx, file-dropzone.tsx, reason-dialog.tsx
└── pages/
    ├── auth/ ...
    ├── dashboard/index.tsx
    ├── master-data/ ...
    ├── users/ ...
    ├── assets/ (index, create, edit, show, import, labels)
    ├── scan/index.tsx
    ├── receipts/ ...
    ├── tickets/ ...
    ├── maintenance/ ...
    ├── loans/ ...
    ├── mutations/ ...
    ├── disposals/ ...
    ├── approvals/index.tsx
    ├── stock-opnames/ ...
    ├── contracts/ ...
    ├── notifications/index.tsx
    ├── reports/ ...
    ├── audit-logs/index.tsx
    └── errors/ (403, 404, 500)
```

## 4. Komponen Bersama (dibangun di Sprint 00, dipakai semua modul)

| Komponen | Props utama | Catatan |
| :--- | :--- | :--- |
| `PageHeader` | `title`, `description?`, `actions?` | h1 + caption, aksi di kanan |
| `StatCard` | `icon`, `label`, `value`, `caption?`, `trend?`, `href?` | `value` sudah diformat |
| `TickGauge` | `value` (0–100), `numerator`, `denominator`, `label` | SVG kustom, ~40 tik |
| `ActionList` | `items: {icon, count, label, href}[]` | Panel "Perlu Tindakan" |
| `StatusBadge` | `type: 'asset'|'condition'|'ticket'|...`, `value` | Label & warna dari `lib/status.ts` |
| `TrendBadge` | `value` (persen, +/−) | ↑ hijau / ↓ merah |
| `DataTable` | `columns`, `paginator` (Laravel `LengthAwarePaginator`), `filters` | Sinkron query string; mobile → kartu |
| `Timeline` | `items: {title, at, by, variant, description?}[]` | |
| `ApprovalStepper` | `steps` | |
| `EmptyState` | `icon`, `title`, `description?`, `action?` | |
| `ReasonDialog` | `title`, `onConfirm(reason)`, `minLength=10` | Wajib untuk tolak/batal/koreksi |
| `FileDropzone` | `accept`, `maxSizeMb=10`, `multiple` | |
| `MoneyField` | — | Input Rupiah dengan pemisah ribuan, kirim angka mentah |

## 5. Konvensi

1. **Data dari server:** halaman menerima props via Inertia; **tidak** memanggil API terpisah kecuali untuk pencarian *command palette*, notifikasi (polling 60 dtk), dan pencarian select asinkron.
2. **Izin di UI:** `usePage().props.auth.user.permissions` (array string). Sembunyikan tombol yang tidak diizinkan, tetapi **jangan pernah** mengandalkannya untuk keamanan.
3. **Label & warna status** hanya dari `lib/status.ts`. Enum TS di `types/enums.ts` harus identik dengan enum PHP (`app/Enums`).
4. **Format:** semua angka/uang/tanggal melalui `lib/format.ts` (`Intl.NumberFormat('id-ID')`, zona `Asia/Jakarta`).
5. **Teks UI** Bahasa Indonesia; nama komponen/variabel bahasa Inggris.
6. **Aksesibilitas:** semua tombol ikon punya `aria-label`; kontras teks memenuhi WCAG AA; fokus terlihat (ring `accent-soft`).
7. **Responsif:** uji di 360 px, 768 px, 1280 px. Alur lapangan (scan, tiket, opname) wajib nyaman di 360 px.
8. **Tidak ada** `console.log`, `any` TypeScript, atau teks dummy "Lorem ipsum" di kode akhir.
9. Pencarian global `Ctrl K` / `⌘K` membuka `CommandSearch` (cari aset by kode/nama/seri, navigasi menu).

## 6. Pola Halaman Standar

* **Index (daftar):** `PageHeader` (judul + tombol tambah) → toolbar filter → `DataTable` → paginasi.
* **Create/Edit:** `PageHeader` → `FormSection` bertumpuk (kartu) → bilah aksi *sticky* (Batal `secondary`, Simpan `primary`).
* **Show (detail):** header (nama, kode, badge status+kondisi, aksi utama) → grid 2 kolom: kiri profil (kartu definisi), kanan tab (Riwayat Status, Lokasi, Servis, Kalibrasi, Dokumen) menggunakan `Timeline`.
* **Proses dengan persetujuan:** detail + `ApprovalStepper` + tombol Setujui (`primary`) / Tolak (`danger` → `ReasonDialog`) hanya untuk yang berhak.
