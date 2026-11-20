# Sprint 00 — Fondasi Proyek, Autentikasi, RBAC & Kerangka UI

**Referensi PRD:** §2, §5, FR-01.1, FR-10.4 (dasar)  
**Ketergantungan:** — (sprint pertama)

## Tujuan
Menyiapkan proyek Laravel yang dapat dijalankan, login aman, 8 role + permission, audit log dasar, dan kerangka UI (sidebar, topbar, komponen bersama) sesuai `docs/design.md`, sehingga sprint berikutnya tinggal menambah modul.

## Lingkup

### Setup
- [ ] Buat proyek **Laravel 12 React Starter Kit** di root repo (pertahankan folder `docs/`, `.agent/`, `AGENTS.md`, berkas PRD).
- [ ] Konfigurasi MySQL (`sim_aset`) di `.env.example`; tes memakai SQLite in-memory.
- [ ] `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta` (simpan UTC di DB bila memungkinkan; tampilkan WIB), `lang/id/validation.php` lengkap.
- [ ] Pasang paket: `spatie/laravel-permission`, `spatie/laravel-activitylog`, `pestphp/pest`, Ziggy (bila belum), `sonner`, `lucide-react`, `date-fns`.
- [ ] Script composer/npm: `composer test`, `npm run lint`, `npm run types`, `npm run build` berjalan.
- [ ] `git init` bila belum ada, `.gitignore` standar Laravel.

### Autentikasi (FR-01.1)
- [ ] Login dengan **username atau email** + kata sandi. Hapus fitur registrasi publik.
- [ ] Kunci akun 15 menit setelah 5 gagal berturut-turut (nilai dari `settings`/config); tampilkan pesan sisa waktu.
- [ ] *Session timeout* 30 menit tidak aktif (`SESSION_LIFETIME`, `expire_on_close`).
- [ ] Kebijakan kata sandi: min 8 karakter, huruf + angka.
- [ ] `must_change_password` → paksa ke halaman ganti kata sandi setelah login.
- [ ] Akun `is_active=false` tidak bisa login.
- [ ] Catat `last_login_at`; log login berhasil/gagal ke activity log (dengan IP & user agent).

### RBAC
- [ ] Migrasi kolom tambahan `users` sesuai `architecture.md` §3.1 (+ tabel `units` minimal & `unit_user` agar relasi unit tersedia; CRUD unit dibuat Sprint 01).
- [ ] Enum `TechnicianField`.
- [ ] `RoleSeeder`: 8 role & seluruh permission di `architecture.md` §7, dipetakan sesuai PRD §2.1. Sertakan tabel pemetaan role→permission di laporan sprint.
- [ ] Bagikan `auth.user` (id, name, roles, permissions, unit_ids) ke Inertia via `HandleInertiaRequests`.
- [ ] Middleware `permission:` terpasang; halaman 403/404/500 kustom (Inertia) sesuai `design.md` §4.15.

### Audit Log Dasar
- [ ] Konfigurasi activitylog: simpan `causer`, `properties.old/attributes`, `properties.ip`, `properties.user_agent`.
- [ ] Log **append-only**: tidak ada rute/aksi untuk ubah/hapus log; nonaktifkan `activitylog:clean` dari scheduler.

### Infrastruktur Notifikasi Dasar
- [ ] Tabel `notifications` (Laravel database channel), queue driver `database`.
- [ ] `App\Services\NotificationDispatcher::send(iterable|User $to, string $type, array $payload)` dengan payload standar `title`, `body`, `url`, `icon`, `variant` — dipakai semua sprint berikutnya. Helper penerima: `usersWithRole()`, `techniciansOf(TechnicianField)`, `unitHeads(Unit)`.
- [ ] Lonceng di topbar membaca jumlah belum dibaca (shared prop) + dropdown sederhana; halaman lengkap & preferensi email dibuat di Sprint 09.

### Kerangka UI (design.md §3, §4; frontend.md §2–§4)
- [ ] Token tema di `resources/css/app.css`; font Plus Jakarta Sans; variabel shadcn dipetakan ke token.
- [ ] `AppLayout`: sidebar 240 px (logo "SIM-Aset RSUD", tombol pill oranye kondisional, grup menu dengan overline, item aktif, badge hitungan), topbar (pencarian + shortcut Ctrl K placeholder, ikon bantuan, lonceng, avatar + menu profil/keluar), drawer mobile, bottom nav mobile.
- [ ] Menu sidebar dibangun dari konfigurasi tunggal (`resources/js/lib/navigation.ts`) dengan filter permission sesuai `design.md` §5 (menu modul yang belum ada boleh disembunyikan hingga sprintnya).
- [ ] Komponen bersama `frontend.md` §4: `PageHeader`, `StatCard`, `TickGauge`, `ActionList`, `StatusBadge`, `TrendBadge`, `DataTable` (+ toolbar, paginasi server, tampilan kartu di mobile), `Timeline`, `ApprovalStepper`, `EmptyState`, `ReasonDialog`, `FileDropzone`, `MoneyField`, `FormSection`.
- [ ] `lib/format.ts`, `lib/status.ts` (peta status `design.md` §2.4), `types/enums.ts`, `hooks/use-can.ts`.
- [ ] Halaman **Dashboard sementara**: sapaan "Selamat datang, {nama}" + tanggal Indonesia + 3 `StatCard` & 1 `TickGauge` berisi data contoh statis (diganti nyata di Sprint 10).
- [ ] Halaman **/design-system** (hanya `SUPER_ADMIN`, hanya env non-production) yang menampilkan seluruh komponen & varian — dipakai reviewer untuk cek visual.
- [ ] Halaman **Profil**: ubah nama, email, kata sandi.

### Seeder
- [ ] `DemoSeeder`: 1 user per role (username = nama role huruf kecil, mis. `admin_aset`; kata sandi demo dari `.env` `DEMO_PASSWORD`, default ditulis di `.env.example`), 3 unit contoh (ICU, IGD, IPSRS).

## Tes Wajib
- Login sukses (username & email), gagal, penguncian setelah 5 kali, akun nonaktif ditolak, paksa ganti kata sandi.
- Registrasi publik tidak tersedia (404).
- Setiap role memiliki tepat permission sesuai pemetaan (tes data-driven).
- Halaman `/design-system` → 403 untuk non-`SUPER_ADMIN`.
- Login tercatat di activity log dengan IP.
- `arch()`: tidak ada `dd`/`dump`/`ray` di `app/`.

## Kriteria Penerimaan
1. `php artisan migrate:fresh --seed` lalu login sebagai tiap role demo berhasil.
2. Sidebar menampilkan menu berbeda per role; topbar & drawer mobile berfungsi.
3. Tampilan dashboard sementara & `/design-system` sesuai `design.md` (warna, font, radius, kartu tanpa bayangan).
4. UAT-11 (Keamanan Akun) lulus.

## Di Luar Lingkup
CRUD master data & user (Sprint 01), data aset (Sprint 02), halaman & preferensi notifikasi (Sprint 09).

## Verifikasi Reviewer
- Jalankan perintah DoD; `php artisan route:list` tidak memuat `register`.
- Uji login salah 5× di browser; cek pesan & penguncian.
- Bandingkan `/design-system` & dashboard dengan gambar referensi + token `design.md` (warna dengan *color picker*, font, radius 16 kartu, tombol pill oranye).
- Cek responsif 360 px: drawer, bottom nav, kartu 1 kolom.
- Periksa `RoleSeeder` terhadap PRD §2.1 baris per baris.
