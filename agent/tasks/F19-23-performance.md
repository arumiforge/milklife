# F19-23 Performance: marks, PB/SB, rankings, records

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 9 |
| Depends on | F19-21, F19-15 |

## Goal

Published results become athlete history, rankings, and records across championships (K422, design 4.11 and 5.10). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `marks` rebuilt by listeners on publish and withdraw; `athlete_bests` with hand and electronic apart and wind-aided excluded.
- [ ] Rankings materialised view with filters (year, event, KU by birth year, sex, region, official only, timing).
- [ ] `records` per championship and platform with history; record check on publish, restore on withdraw (K172, K396); external records from Fondasi for comparison.
- [ ] Profile sections from F19-15 filled: results, PB/SB, charts (Recharts), rankings, records; school and club recaps.

## Files and tests

`Modules/Performance` (data part, record pages, profile sections). Tests: `vendor/bin/pest Modules/Performance --filter=Data`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Publishing then withdrawing a record-breaking result restores the previous record and PB.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
