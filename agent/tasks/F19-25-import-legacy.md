# F19-25 Import the old MilkLife database (Seri 2)

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 10 |
| Depends on | F19-23, F19-14 |

## Goal

MilkLife Seri 2 2026 appears on lintasan.org with registrations, payments, BIBs, results, and records from the old MySQL database (K424, K444, design section 6). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `import_batches`, `import_rows`, `import_matches` and the matching service (NISN exact, else `pg_trgm` name, birth date, NPSN).
- [ ] `php artisan import:milklife-db --connection=legacy --series=<id>` reading the old tables into staged rows.
- [ ] Admin screen to review matches and commit or roll back a batch.
- [ ] Legacy registration and proof codes stored (K448).

## Files and tests

`Modules/Import` (legacy part, matching service, review screen). Tests: `vendor/bin/pest Modules/Import --filter=Legacy` against a small invented MySQL fixture. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The fixture imports, commits, and rolls back cleanly; no real data in git (K138).

## Notes

The owner runs the real import on the server. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
