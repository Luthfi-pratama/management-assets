# Review Sprint 00 — Fondasi, Autentikasi, RBAC & Kerangka UI

## Review Ulang — 2026-11-21 (setelah perbaikan)

**Verdict: LULUS**

> **Catatan independensi:** perbaikan dikerjakan oleh Claude sendiri (Antigravity tidak tersedia), jadi review ulang ini bukan review independen. Bukti di bawah dari tes otomatis dan uji browser nyata, bukan dari laporan.

| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 50 lulus (133 assertions) |
| `vendor/bin/pint --test` | ✅ |
| `npm run lint` (tanpa `--fix`) | ✅ 0 error/warning |
| `npm run types` | ✅ |
| `npm run build` | ✅ (lazy chunk per halaman) |
| `php artisan migrate:fresh --seed` | ✅ |

| No | Kriteria Penerimaan | Hasil | Bukti |
| :---: | :--- | :---: | :--- |
| 1 | Login tiap role demo | ✅ | Login UI sebagai `super_admin` & `staf_unit` di browser; seluruh role via tes. |
| 2 | Sidebar berbeda per role, topbar, drawer mobile | ✅ | `super_admin`: tanpa tombol "+ Tambah Aset" & tanpa "Persetujuan"; `staf_unit`: hanya Dashboard, Daftar Aset, Scan QR, Tiket, Master Data, Bantuan. Drawer, bottom nav, dan menu profil berfungsi pada lebar sempit. |
| 3 | Dashboard & `/design-system` sesuai `design.md` | ✅ | Gauge bertik oranye, kartu KPI, panel "Perlu Tindakan", font Plus Jakarta Sans, kartu tanpa bayangan; `/design-system` tampil untuk super admin, halaman 403 bergaya untuk `staf_unit`. |
| 4 | UAT-11 Keamanan Akun | ✅ | Kunci 5× (diuji HTTP sebelumnya + tes), tanpa *remember me*, timeout 30 menit, *rate limit* per IP. |

Seluruh temuan 00-01 s.d. 00-11 ditutup — rincian di `docs/sprints/reports/sprint-00.md` §13.

**Catatan tersisa (tidak menghalangi):**
- Dashboard masih data contoh statis (sesuai lingkup; diganti nyata di Sprint 10).
- Kelas `animate-in`/`fade-in-0` dipakai tanpa plugin `tailwindcss-animate`, jadi animasi dropdown/drawer tidak berjalan (tanpa efek fungsional).
- Pada lebar tablet, judul kartu KPI ("Total Aset") terbungkus dua baris — rapikan saat Sprint 10 mengganti dashboard.

---

## Review Awal — 2026-11-21

**Reviewer:** Claude  
**Tanggal:** 2026-11-21  
**Commit yang diuji:** `002f831` (branch `master`)  
**Verdict:** **PERLU PERBAIKAN**

> Ringkas: backend (login, penguncian, audit log, role) sebagian besar benar dan 43 tes lulus. Namun **frontend tidak bisa dibuild dan aplikasi tampil layar putih** karena satu berkas rusak, sehingga kriteria penerimaan 1–3 tidak dapat dipenuhi. Laporan sprint menyatakan lint/types/build lulus — **tidak sesuai kenyataan**.

## 1. Hasil Verifikasi Otomatis

| Perintah | Hasil |
| :--- | :--- |
| `composer test` | ✅ 43 lulus (134 assertions) |
| `vendor/bin/pint --test` | ✅ lulus |
| `eslint resources/js` (tanpa `--fix`) | ❌ 1 error — `pages/Profile/Edit.tsx:326` parsing error JSX |
| `npm run types` (`tsc --noEmit`) | ❌ 5 error — semua di `pages/Profile/Edit.tsx` |
| `npm run build` | ❌ gagal (rolldown parse error di `Profile/Edit.tsx`) |
| `php artisan migrate:fresh --seed` | ✅ lulus (SQLite dev) |

## 2. Kriteria Penerimaan (diuji ulang)

| No | Kriteria | Hasil | Bukti |
| :---: | :--- | :---: | :--- |
| 1 | Seed lalu login tiap role demo | ❌ via UI / ✅ via HTTP | Halaman `/login` **putih kosong** di browser (lihat 00-01). Login lewat HTTP (`curl`) sebagai `pejabat` berhasil → redirect `/dashboard`. |
| 2 | Sidebar berbeda per role, topbar & drawer mobile | ⛔ tidak dapat diuji | Aplikasi tidak ter-render. |
| 3 | Dashboard & `/design-system` sesuai `design.md` | ⛔ tidak dapat diuji | Aplikasi tidak ter-render. |
| 4 | UAT-11 Keamanan Akun | ⚠️ sebagian | Penguncian ✅: 5× salah → `locked_until` +15 menit, kata sandi benar saat terkunci ditolak (422), log berisi IP & user agent. **Session timeout ❌** karena *remember me* (lihat 00-03). |

## 3. Temuan

| ID | Prioritas | Area | Temuan | Langkah reproduksi | Harapan (rujukan) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 00-01 | **WAJIB PERBAIKI** | Frontend | `resources/js/pages/Profile/Edit.tsx` rusak: sisa kode Breeze bercampur dengan kode baru (import ganda `PageProps`/`Head`, import `@/Layouts/AuthenticatedLayout` & `./Partials/*` yang tidak ada, tag `<AuthenticatedLayout>` & `<div>` tidak seimbang). Karena `app.tsx` memakai `import.meta.glob(..., { eager: true })`, **satu halaman rusak membuat seluruh aplikasi putih**, termasuk `/login`. | `npx tsc --noEmit` atau buka `http://localhost:8000/login` dengan `npm run dev`. | Halaman Profil bersih memakai `AppLayout` saja; `tsc`, `eslint`, `build` lulus (AGENTS.md §5). |
| 00-02 | **WAJIB PERBAIKI** | RBAC / SoD | `Gate::before` di `AppServiceProvider` + `RoleSeeder` memberi `SUPER_ADMIN` **semua** permission, termasuk `asset.create`, `ticket.process`, `mutation.approve`, `disposal.approve` (terverifikasi `$user->can()` = YA). Ini melanggar pemisahan tugas. | `php artisan tinker` → `User::whereUsername('super_admin')->first()->can('mutation.approve')` → `true`. | PRD §2: SUPER_ADMIN "**Tidak** dapat mengubah data transaksi aset"; matriks §2.1: Read untuk Data Aset, Mutasi, Tiket, PM, Penghapusan. Hapus `Gate::before`; berikan SUPER_ADMIN hanya `master.*`, `user.manage`, `settings.manage`, `audit.*`, `*.view`, laporan, `dashboard.executive`. Perbarui tabel di laporan. |
| 00-03 | **WAJIB PERBAIKI** | Keamanan | Checkbox "Ingat saya" di login membuat cookie `remember_web_*` berlaku **±13 bulan** (hingga 2027-12-26), sehingga *session timeout* 30 menit tidak berlaku. | Login dengan `remember=true` → cek cookie. | FR-01.1 & UAT-11: sesi berakhir setelah 30 menit tidak aktif. Hapus opsi *remember me* (UI & `Auth::login($user, false)`). |
| 00-04 | **WAJIB PERBAIKI** | Proses | Laporan sprint menyatakan `npm run lint`, `npm run types`, `npm run build` lulus, padahal ketiganya gagal pada commit yang sama. Script `lint` memakai `--fix` sehingga tidak memverifikasi. | Lihat §1. | Jalankan ulang seluruh perintah DoD **setelah perubahan terakhir** dan tempel output asli. Ubah script `lint` menjadi tanpa `--fix` (tambahkan `lint:fix` terpisah). |
| 00-05 | DISARANKAN | Frontend | Sisa scaffolding Breeze masih ada dan melanggar `design.md` (warna mentah Tailwind `bg-gray-*`, `shadow`): `pages/Welcome.tsx`, `pages/Dashboard.tsx`, `layouts/AuthenticatedLayout.tsx`, `layouts/GuestLayout.tsx`, `components/{PrimaryButton,SecondaryButton,DangerButton,TextInput,Dropdown,NavLink,ResponsiveNavLink,Modal,Checkbox,InputLabel,InputError,ApplicationLogo}.tsx`, `pages/Auth/VerifyEmail.tsx`, `ConfirmPassword.tsx`. Juga `ui/button.tsx` varian `danger` memakai `hover:bg-red-700`, dan beberapa `shadow-sm/xs/xl` (Login, sidebar, drawer). | `grep` kelas warna mentah. | Hapus berkas yang tidak dipakai; ganti dengan token (`design.md` §2, §2.6: kartu tanpa bayangan; drawer memakai `shadow-pop`). |
| 00-06 | DISARANKAN | Frontend | `import.meta.glob` eager → semua halaman dalam satu bundel (686 kB) dan satu error mematikan semua halaman. | — | Pakai `resolvePageComponent` (lazy) agar tiap halaman dimuat terpisah (frontend.md, Sprint 11 kinerja). |
| 00-07 | DISARANKAN | Tes | `RolePermissionTest` membandingkan `RoleSeeder::rolePermissions()` dengan dirinya sendiri (tautologis), sehingga tidak akan pernah menangkap salah pemetaan. | — | Tulis matriks yang diharapkan secara eksplisit di tes (salinan PRD §2.1), bukan memanggil seeder. |
| 00-08 | DISARANKAN | RBAC | Pemetaan kecil yang tidak sesuai AGENT/PRD: `ADMIN_ASET` belum punya `opname.check` (AGENT 08: Admin Aset mengecek semua unit); `MANAJEMEN` belum punya `opname.sign` (PRD §2.1: "Pejabat/Manajemen — Read & Tanda Tangan BA"); `STAF_UNIT` mendapat `disposal.view`/`contract.view`/`loan.view`/`mutation.view` padahal design.md §5 hanya memberi menu Aset, Scan, Tiket. | — | Sesuaikan bersamaan dengan 00-02. |
| 00-09 | DISARANKAN | Keamanan | Setelah masa kunci habis, `failed_login_attempts` tetap 5, sehingga **satu** salah ketik berikutnya langsung mengunci 15 menit lagi. Pesan log juga di-hardcode "5 kali". Rate-limit per IP bawaan Breeze dihapus (penebakan banyak username tidak dibatasi). | Tunggu kunci habis → login salah 1× → terkunci lagi. | Reset hitungan saat kunci kedaluwarsa; pesan memakai nilai config; pertahankan `RateLimiter` per IP (juga Sprint 11). |
| 00-10 | CATATAN | Stack | Implementasi memakai **Laravel 13 + Breeze (React/TS)** dengan Tailwind v3 + `tailwind.config.js`, bukan "Laravel 12 React Starter Kit + Tailwind v4 `@theme`" seperti di `architecture.md` & laporan. Secara fungsi setara dan **diterima**, tetapi laporan harus menulis versi sebenarnya. Paket `@tailwindcss/vite` v4 terpasang tapi tidak dipakai — hapus agar tidak membingungkan. | — | Perbarui laporan; `architecture.md` akan disesuaikan reviewer. |
| 00-11 | CATATAN | Tooling | `CLAUDE.md` di root berisi instruksi *bootstrap* Laravel Boost (`composer require laravel/boost --dev && php artisan boost:install`). Belum dijalankan. | — | Opsional: jalankan Boost di sprint perbaikan agar agent mendapat panduan Laravel yang sesuai versi. |

## 4. Kesesuaian Desain
Tidak dapat dinilai secara visual karena aplikasi tidak ter-render (00-01). Dari kode: token warna, radius, dan font di `app.css`/`tailwind.config.js` **sudah sesuai** `design.md` §2. Komponen bersama yang diminta tersedia. Penilaian visual (sidebar, dashboard, `/design-system`, mobile 360 px) akan dilakukan pada review ulang.

## 5. Kesimpulan & Langkah Berikutnya
Sprint 00 **belum lulus**. Jalankan sprint perbaikan di Antigravity untuk temuan **00-01 s.d. 00-04** (disarankan sekalian 00-05 s.d. 00-09), lalu minta review ulang.

Prompt untuk Antigravity:
```
Baca AGENTS.md, lalu perbaiki semua temuan berstatus WAJIB PERBAIKI (dan sebisa mungkin yang DISARANKAN) di docs/sprints/reviews/sprint-00-review.md. Jalankan ulang seluruh perintah Definition of Done setelah perubahan terakhir dan tempel output aslinya. Perbarui docs/sprints/reports/sprint-00.md bagian "Perbaikan".
```
