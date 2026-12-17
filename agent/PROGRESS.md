# Progres

Updated: 17 December 2026 (Fondasi audit K451–K459; F19-01 skeleton merged; pnpm K460; ghcr.io image K461; async and multi-core K462; wave 2 ready)

MilkLife Seri 2 (9–12 December 2026, K186) is over; archive mode is on in the old system (K410).

## Sedang berjalan

### Tahap 19 — Rewrite into the lintasan.org athletics platform

Hasil wawancara 17 Desember 2026 (K417–K429): stack lama diganti Laravel + Inertia React + PostgreSQL + Octane/FrankenPHP (K418), akun sekolah dan klub (K420), satu profil atlet per NISN atau NIK (K421), banyak penyelenggara se-Indonesia (K423), impor data lama (K424), data rujukan dari `arumiforge/fondasi` (K428). Tanpa tenggat. Produksi lama tidak menarik kode baru sampai stack baru selesai (K417).

| Order | Work | Status | K |
|---|---|---|---|
| 0 | Rename files and folders to English (K431 item 4) | done | K431 |
| 1 | Audit the repo against Fondasi (`fondasi-adopt`), interview on each item: `docs/fondasi-audit.md`; F19 tasks also follow K451–K459 | done | K428, K460–K459 |
| 2 | Design of the new system, approved: `docs/final/lintasan-design.md` | done | K429, K432–K450 |
| 3 | Tasks F19-01 to F19-38 below, in waves | in progress | K447, K450 |

Tasks follow section 13 of the design. Wave 1 (F19-01) runs alone; from wave 2 on at most three tasks run in parallel and never share files (K212, K447). A task may start early when its dependencies are done and it shares no files with a running task.

| Wave | Task | Status | Depends on |
|---|---|---|---|
| 1 | [F19-01](tasks/F19-01-skeleton.md) Skeleton: Laravel 13, Inertia React, modules | done | – |
| 2 | [F19-02](tasks/F19-02-ci-docker.md) CI workflow and Docker build | ready | F19-01 |
| 2 | [F19-03](tasks/F19-03-ui-foundation.md) UI foundation, layouts, formatters | ready | F19-01 |
| 2 | [F19-04](tasks/F19-04-core-kernel.md) Core kernel: audit, settings, files, documents, terms | ready | F19-01 |
| 3 | [F19-05](tasks/F19-05-reference-data.md) Reference data from Fondasi | waiting | F19-04 |
| 3 | [F19-06](tasks/F19-06-accounts.md) Accounts, roles, login links | waiting | F19-03, F19-04 |
| 4 | [F19-07](tasks/F19-07-holder-accounts.md) School and club accounts with approval | waiting | F19-05, F19-06 |
| 4 | [F19-08](tasks/F19-08-championships.md) Organizers, championships, years, series, subdomains | waiting | F19-06 |
| 4 | [F19-09](tasks/F19-09-notifications.md) Notifications: in-app, email, WhatsApp, web push | waiting | F19-06 |
| 5 | [F19-10](tasks/F19-10-championship-settings.md) Championship settings: age groups, events, fees, BIB, payment | waiting | F19-05, F19-08 |
| 5 | [F19-11](tasks/F19-11-athlete-profiles.md) Athlete profiles and identities | waiting | F19-07 |
| 5 | [F19-12](tasks/F19-12-content-pages.md) Content: platform and championship pages | waiting | F19-08 |
| 6 | [F19-13](tasks/F19-13-registration.md) Registration: entries, teams, edit until close | waiting | F19-10, F19-11 |
| 6 | [F19-14](tasks/F19-14-athlete-admin.md) Transfers, merges, and hide requests | waiting | F19-11 |
| 6 | [F19-15](tasks/F19-15-public-profiles.md) Public athlete, school, and club pages | waiting | F19-11 |
| 7 | [F19-16](tasks/F19-16-invoices-manual.md) Invoices and manual payments | waiting | F19-13, F19-09 |
| 7 | [F19-17](tasks/F19-17-results-domain.md) Results domain | waiting | F19-13, F19-05 |
| 7 | [F19-18](tasks/F19-18-analytics.md) Analytics and registration recaps | waiting | F19-13 |
| 8 | [F19-19](tasks/F19-19-midtrans.md) Midtrans per organizer | waiting | F19-16 |
| 8 | [F19-20](tasks/F19-20-bib.md) BIB assignment and printing | waiting | F19-16 |
| 8 | [F19-21](tasks/F19-21-result-entry.md) Result entry, referee approval, publishing | waiting | F19-17 |
| 9 | [F19-22](tasks/F19-22-proof-cek.md) Proof PDF, Cek page, legacy codes | waiting | F19-20 |
| 9 | [F19-23](tasks/F19-23-performance.md) Performance: marks, PB/SB, rankings, records | waiting | F19-21, F19-15 |
| 9 | [F19-24](tasks/F19-24-offline-entry.md) Offline device entry and sync conflicts | waiting | F19-21 |
| 10 | [F19-25](tasks/F19-25-import-legacy.md) Import the old MilkLife database (Seri 2) | waiting | F19-23, F19-14 |
| 10 | [F19-26](tasks/F19-26-standings.md) Standings, medal tables, champion recaps | waiting | F19-21 |
| 10 | [F19-27](tasks/F19-27-checkin.md) Check-in on race day | waiting | F19-22 |
| 11 | [F19-28](tasks/F19-28-import-excel.md) Import from Excel and CSV | waiting | F19-25 |
| 11 | [F19-29](tasks/F19-29-heats.md) Heats and lanes | waiting | F19-27, F19-17 |
| 11 | [F19-30](tasks/F19-30-gallery.md) Gallery | waiting | F19-12 |
| 12 | [F19-31](tasks/F19-31-next-round.md) Next round and qualification rules | waiting | F19-29 |
| 12 | [F19-32](tasks/F19-32-schedule.md) Schedule, sessions, event codes | waiting | F19-29 |
| 12 | [F19-33](tasks/F19-33-assistant.md) AI assistant with several providers | waiting | F19-12 |
| 13 | [F19-34](tasks/F19-34-race-documents.md) Race-day documents | waiting | F19-31, F19-32, F19-26 |
| 13 | [F19-35](tasks/F19-35-display.md) Videotron and live results | waiting | F19-26, F19-32 |
| 13 | [F19-36](tasks/F19-36-sheet-scan.md) Judge sheet scanning with AI | waiting | F19-33, F19-21 |
| 14 | [F19-37](tasks/F19-37-backup.md) Backup and restore | waiting | F19-02, F19-04 |
| 14 | [F19-38](tasks/F19-38-go-live.md) Go-live rehearsal | waiting | all other F19 tasks |

### Next session prompts

Each prompt in its own new session. The Fondasi audit is done (K451–K459).

Wave 2: three sessions in parallel; they share no files (K212). The skeleton is in place (F19-01): commands and layout in agent/CODE-MAP.md, cloud setup in agent/SETUP-CLOUD.md (start PostgreSQL and Redis first). JavaScript packages use pnpm (K460).

Session for F19-02, CI and Docker:

```
Continue repo arumiforge/milklife. Read CLAUDE.md, agent/PROGRESS.md, agent/CODE-MAP.md, agent/tasks/F19-02-ci-docker.md, and docs/final/lintasan-design.md sections 3 and 11 (grep the rest as needed), plus K451–K462 in agent/DECISIONS.md (Fondasi audit, pnpm, ghcr.io image, async and multi-core). Do task F19-02: extend the existing .github/workflows/ci.yml (jobs php and js from F19-01; keep commit-policy.yml as is) into the jobs the task lists, add e2e with Playwright, the Dockerfile (FrankenPHP + Octane worker mode; the Octane FrankenPHP binary comes from the image, not from a download in the repo), compose.yaml with app, Horizon, scheduler, PostgreSQL 18, Redis, and Gotenberg, and docs/final/server-setup.md. Build the image in CI with a Node Alpine stage using the pnpm version pinned in package.json and push it to ghcr.io on main; the server only pulls and runs containers (K461). Octane workers one per core and Horizon auto-balancing up to the core count, overridable by env (K462). Use pnpm in CI and the image, with `composer audit` and `pnpm audit --prod` (K455, K460); server layout per K459; Pro package secrets are only checked for presence until F19-03 wires them. Touch only .github/, docker/, Dockerfile, compose.yaml, .dockerignore, and docs/final/server-setup.md. Context limit K416. One PR in English, commit as Arumi Studios without AI attribution; do not merge (the coordinator merges when CI is green).
```

Session for F19-03, UI foundation:

```
Continue repo arumiforge/milklife. Read CLAUDE.md, agent/PROGRESS.md, agent/CODE-MAP.md, agent/tasks/F19-03-ui-foundation.md, .claude/skills/bahasa-indonesia-plain/SKILL.md, and docs/final/lintasan-design.md sections 3 and 10 (grep the rest as needed), plus K451–K462 in agent/DECISIONS.md (Fondasi audit, pnpm, ghcr.io image, async and multi-core). Do task F19-03: shadcn studio Pro and Hugeicons Pro (ask me for the licence keys as network secrets of the environment, never in git or chat), layouts, formatters, the Istilah client, and the form kit in resources/js/, with Vitest tests. Use pnpm (K460) and keep pnpm-lock.yaml in sync. Touch only resources/js/, resources/css/, package.json, pnpm-lock.yaml, and the frontend config files; not .github/ (F19-02) or app/Core/ (F19-04). Indonesian UI text, English code. Context limit K416. One PR in English, commit as Arumi Studios without AI attribution; do not merge (the coordinator merges when CI is green).
```

Session for F19-04, Core kernel:

```
Continue repo arumiforge/milklife. Read CLAUDE.md, agent/PROGRESS.md, agent/CODE-MAP.md, agent/tasks/F19-04-core-kernel.md, and docs/final/lintasan-design.md sections 3, 4.1, and 7 (grep the rest as needed), plus K451–K462 in agent/DECISIONS.md (Fondasi audit, pnpm, ghcr.io image, async and multi-core). Do task F19-04 in app/Core/ next to the existing Registries: audit log, settings store, files service with R2 copy, documents (Gotenberg, OpenSpout), and terms, with Pest tests on PostgreSQL lintasan_uji; keep the arch tests green (no static mutable state for Octane). Migrations go in database/migrations with timestamps 2026_12_18_000100 onward. Touch only app/Core/, config/ files of its own, database/migrations/, tests/, and composer.json/composer.lock for new packages; not resources/js/ (F19-03) or .github/ (F19-02). Context limit K416. One PR in English, commit as Arumi Studios without AI attribution; do not merge (the coordinator merges when CI is green).
```

## Menunggu pemilik

- The old production (mac2026.web.id) takes no new code until the new stack is ready (K417); merged Tahap 18 waves 1–3 are not deployed.
- Prepare the shadcn studio Pro and Hugeicons Pro licence keys for F19-03 (outside git, K418), and a Fonnte token, Midtrans sandbox keys, SMTP account, and R2 bucket before their tasks.

## Selesai

Ringkasan tiap tahap di `agent/archive/tahap-<n>.md`. Berkas tugas Tahap 0–18 dan draf rencana di `docs/drafts/` sudah dihapus (K384, K414); isinya di riwayat git.

| Tahap | Selesai | Arsip |
|---|---|---|
| 0 Fondasi, 1 Kerangka | 10–11 November 2026 | [0](archive/tahap-0.md), [1](archive/tahap-1.md) |
| 2 Pengaturan, 3 Halaman depan, 4 Pendaftaran, 5 Bukti dan cek, 6 Panel data | 12 November 2026 | [2](archive/tahap-2.md), [3](archive/tahap-3.md), [4](archive/tahap-4.md), [5](archive/tahap-5.md), [6](archive/tahap-6.md) |
| 7 Penyelesaian, 8 Hari lomba dan hasil | 18 November 2026 | [7](archive/tahap-7.md), [8](archive/tahap-8.md) |
| 9 Rombak tampilan, 10 Identitas visual anime | 22 November 2026 | [9](archive/tahap-9.md), [10](archive/tahap-10.md) |
| 11 Pelajaran hasil Seri 1 (dan sisipan F11-15 sampai F11-26) | 23 November 2026 | [11](archive/tahap-11.md) |
| 12 Daftar ulang, hasil apa adanya | 2 Desember 2026 | [12](archive/tahap-12.md) |
| 13 Hari lomba Seri 2 | 3 Desember 2026 | [13](archive/tahap-13.md) |
| 14 Penyempurnaan sebelum hari lomba | 4 Desember 2026 | [14](archive/tahap-14.md) |
| 15 Setelah lomba Seri 2 (dikerjakan sebelum lomba; deploy butir 1–9 terpasang, K379) | 8 Desember 2026 | [15](archive/tahap-15.md) |
| 16 Tampilan hari lomba dan panel admin ringkas (deploy terpasang, K379) | 8 Desember 2026 | [16](archive/tahap-16.md) |
| 17 Tambalan selama lomba (deploy terpasang, K386, K410) | 12 Desember 2026 | [17](archive/tahap-17.md) |
| 18 Organized admin panel (stopped K417, archived K450) | 17 December 2026 | [18](archive/tahap-18.md) |
