---
description: Jalankan satu sprint SIM-Aset RSUD sesuai AGENT.md modul
---

1. Baca `AGENTS.md`, `prd_sistem_manajemen_aset_rsud.md`, `docs/architecture.md`, `docs/design.md`, `docs/frontend.md`.
2. Baca `docs/sprints/README.md` dan laporan sprint sebelumnya di `docs/sprints/reports/`.
3. Baca `docs/agents/<NN-modul>/AGENT.md` untuk sprint yang diminta pengguna. Bila ada `docs/sprints/reviews/sprint-<NN>-review.md` dengan temuan terbuka, kerjakan temuan itu dulu.
4. Buat implementation plan, lalu implementasikan seluruh Lingkup.
5. Tulis tes Pest sesuai bagian "Tes Wajib".
6. Jalankan dan pastikan lulus: `composer test`, `vendor/bin/pint --test`, `npm run lint`, `npm run types`, `npm run build`, `php artisan migrate:fresh --seed`.
7. Tulis `docs/sprints/reports/sprint-<NN>.md` memakai `docs/sprints/REPORT_TEMPLATE.md` dan perbarui tabel status di `docs/sprints/README.md`.
