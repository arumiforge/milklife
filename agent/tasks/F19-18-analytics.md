# F19-18 Analytics and registration recaps

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 7 |
| Depends on | F19-13 |

## Goal

Organizers see counts and recaps of their series, and the platform admin sees platform totals (K233, design 4.12). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Dashboard cards registered through Core: holders, athletes, entries per KU and event, paid vs unpaid.
- [ ] Recap pages and Excel exports per KU, event, holder, region.
- [ ] `page_visits` daily counts without personal data.

## Files and tests

`Modules/Analytics`. Tests: `vendor/bin/pest Modules/Analytics`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Recaps on seeded data match counts computed in the test.

## Notes

Reads Registration and Payments only through their contracts. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
