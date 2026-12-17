# F19-04 Core kernel: audit, settings, files, documents, terms

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 2 |
| Depends on | F19-01 |

## Goal

Every module can log changes, read typed settings, store files, generate PDFs and Excel files, and use terms through one shared kernel (design 4.1). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `audit_logs` append-only (no UPDATE/DELETE grant) with an `Auditor` service and a model trait recording before/after values.
- [ ] `settings` store per scope (platform, organizer, championship, series) with typed setting DTOs and cache invalidation.
- [ ] `files` service: private and public disks on the server volume, WebP conversion and EXIF strip for images, SHA-256, signed download URLs; files stay on the `storage` volume, which `deploy/server/backup.sh` backs up (K441, K466).
- [ ] `documents` service: queued PDF from HTML through Gotenberg (K449) with F4 and A4 (K241), Excel through OpenSpout, download with expiry.
- [ ] `terms` (Istilah, K273) with platform defaults and per-championship overrides, shared to Inertia.
- [ ] Money value object in integer rupiah; championship context holder that is safe under Octane (scoped binding).

## Files and tests

`app/Core/`, its migrations and tests. Tests: `vendor/bin/pest tests/Core` (or the Core test folder). Task status is kept only in `agent/PROGRESS.md`.

## Done when

Feature tests cover an audited change, a setting round trip, an uploaded image converted to WebP, a PDF job rendered by a fake Gotenberg, and an Octane test that two requests do not share championship context.

## Notes

Parallel with F19-02 and F19-03. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
