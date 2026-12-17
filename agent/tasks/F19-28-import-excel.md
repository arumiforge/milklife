# F19-28 Import from Excel and CSV

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 11 |
| Depends on | F19-25 |

## Goal

Seri 1 2026, earlier years, and other championships can be imported from spreadsheets with system-assisted matching (K424, K444). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Upload, column mapping, preview with parse errors in Indonesian.
- [ ] Creates championship, year, series, events, and published results; `is_official` from the championship.
- [ ] Match review in bulk above a score; rows without a profile stay in series results only.
- [ ] Staged rows deleted 30 days after commit.

## Files and tests

`Modules/Import` (excel part). Tests: `vendor/bin/pest Modules/Import --filter=Excel` with invented spreadsheets. Task status is kept only in `agent/PROGRESS.md`.

## Done when

An invented results workbook imports, appears on profiles of matched athletes, and rolls back.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
