# F19-34 Race-day documents

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 13 |
| Depends on | F19-31, F19-32, F19-26 |

## Goal

Organizers download every book and sheet of the old system as PDF and Excel (design 5.7 item 5). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Programme book, start lists, judge sheets (Courier New, High Jump landscape), results book with display options, Buku Lomba per day, Rekap UPP, final report, flyers 1080×1350.
- [ ] F4 or A4 for every PDF (K241); queued through Core documents.

## Files and tests

`Modules/RaceDay/app/Documents`, `Modules/Results/app/Documents`, templates. Tests: `vendor/bin/pest --filter=Documents`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Each document renders for a seeded series and matches the old layout rules listed in the task notes.

## Notes

Compare with K274, K277, K290, K295, K298, K357, K358, K361, K362, K375, K385, K405, K412. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
