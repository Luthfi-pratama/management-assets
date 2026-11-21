# AGENTS.md — Aturan Proyek SIM-Aset RSUD

Proyek: **SIM-Aset RSUD** — sistem manajemen aset rumah sakit (Laravel 13 + Breeze Inertia React TS).
Berkas ini berlaku untuk **setiap sprint**. Instruksi khusus sprint ada di `docs/agents/<NN-modul>/AGENT.md`.

> Bagian `<laravel-boost-guidelines>` di bawah dikelola otomatis oleh Laravel Boost (`php artisan boost:update`). **Jangan** menulis aturan proyek di dalam blok itu. Bila aturan Boost bertentangan dengan aturan proyek di atasnya (mis. soal dependensi atau dokumentasi), **aturan proyek ini yang berlaku**.

## 1. Wajib Dibaca Sebelum Menulis Kode
1. `prd_sistem_manajemen_aset_rsud.md` — kebutuhan bisnis (sumber kebenaran tertinggi).
2. `docs/architecture.md` — stack, model data, service inti, permission, konvensi.
3. `docs/design.md` — token & komponen visual.
4. `docs/frontend.md` — cara implementasi UI.
5. `docs/agents/<NN-modul>/AGENT.md` — tugas sprint yang sedang dikerjakan.
6. Laporan sprint sebelumnya di `docs/sprints/reports/` dan review di `docs/sprints/reviews/`.

## 2. Cara Kerja per Sprint
1. Kerjakan **hanya** satu sprint sesuai `AGENT.md` yang diminta. Jangan mengerjakan fitur sprint lain.
2. Buat *implementation plan* singkat dulu, lalu kerjakan.
3. Jangan mengubah kode modul sprint sebelumnya kecuali diperlukan; bila mengubah, catat di laporan (bagian "Perubahan di luar cakupan").
4. Jika kebutuhan ambigu atau bertentangan, **pilih opsi yang paling sesuai PRD**, lanjutkan, dan catat di laporan (bagian "Asumsi").
5. Sprint dianggap selesai hanya jika **Definition of Done** (§5) terpenuhi.
6. Akhiri dengan menulis laporan `docs/sprints/reports/sprint-<NN>.md` memakai template `docs/sprints/REPORT_TEMPLATE.md`, lalu perbarui status di `docs/sprints/README.md`.

## 3. Aturan Kode (Tidak Boleh Dilanggar)
* **Keamanan:** setiap rute tulis wajib `authorize`/Policy. Batasi data per unit memakai `Asset::visibleTo($user)`. Jangan percaya data dari UI (izin di UI hanya kosmetik).
* **Pemisahan tugas:** tidak ada *bypass* izin (`Gate::before`) untuk role mana pun, termasuk `SUPER_ADMIN`.
* **Status aset** hanya diubah melalui `App\Services\AssetStatusService::transition()`.
* **Tidak ada hard delete** untuk aset & transaksi; master data → `is_active=false`.
* **Audit:** model penting memakai trait `LogsActivity` (field sebelum/sesudah). Persetujuan/penolakan/perubahan status wajib tercatat.
* **Validasi** di Form Request dengan pesan Bahasa Indonesia (`lang/id`).
* **Transaksi DB** untuk operasi multi-tabel.
* **Tanpa** kunci/kata sandi/rahasia di kode; gunakan `.env`. Kata sandi demo hanya di seeder & `.env.example`.
* **Tanpa** library baru di luar `docs/architecture.md` §1 dan `docs/frontend.md` §1 kecuali sangat perlu — catat alasannya di laporan.
* **UI:** gunakan token & komponen dari `docs/design.md`/`docs/frontend.md`. Dilarang warna mentah Tailwind (`bg-orange-500`, `bg-[#...]`).
* Teks UI Bahasa Indonesia; kode (nama kelas, variabel, kolom DB) Bahasa Inggris, kecuali nilai enum yang mengikuti PRD (mis. `SIAP_PAKAI`).
* Format angka/uang/tanggal Indonesia, zona waktu `Asia/Jakarta`.

## 4. Lingkungan
* OS dev: Windows + Laragon (PHP 8.4, Composer, Node 24; MySQL 8 tersedia). DB dev saat ini: SQLite (`database/database.sqlite`). Tes: SQLite in-memory (`phpunit.xml`).
* Menjalankan aplikasi: `composer run dev` (atau `php artisan serve` + `npm run dev`).
* `php artisan migrate:fresh --seed` boleh dijalankan di dev.

## 5. Definition of Done (setiap sprint)
- [ ] Semua item **Lingkup** di `AGENT.md` sprint selesai.
- [ ] Semua **Kriteria Penerimaan** di `AGENT.md` dapat didemonstrasikan.
- [ ] Tes Pest untuk izin, aturan bisnis, validasi, dan alur utama ditulis dan **lulus**.
- [ ] `composer test`, `vendor/bin/pint --test`, `npm run lint`, `npm run types`, `npm run build` **lulus tanpa error**, dijalankan **setelah perubahan terakhir**; output asli ditempel di laporan.
- [ ] `php artisan migrate:fresh --seed` berhasil dan `DemoSeeder` diperbarui dengan data modul ini.
- [ ] Halaman baru responsif (360 px & 1280 px) dan mengikuti `design.md`.
- [ ] Laporan sprint ditulis lengkap (termasuk akun demo & URL halaman yang harus diuji).

## 6. Setelah Sprint
Sprint diverifikasi reviewer memakai bagian "Verifikasi Reviewer" di `AGENT.md`. Temuan ditulis ke `docs/sprints/reviews/sprint-<NN>-review.md`. Temuan berstatus **WAJIB PERBAIKI** harus diselesaikan sebelum sprint berikutnya.

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
