# F19-26 Standings, medal tables, champion recaps

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 10 |
| Depends on | F19-21 |

## Goal

Overall champions and medal tables are computed as in the old system, plus World Athletics points (K337, K342, K354, K402, K426 item 2). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `standings_snapshots` per KU group with methods medals, points per place, and WA points; provisional until all Finals are published.
- [ ] Team medals counted once; KU grouping and exclusions.
- [ ] Champion recaps per KU and per school (K381, K385, K405); public standings page.

## Files and tests

`Modules/Results/app/Standings`, its pages. Tests: `vendor/bin/pest Modules/Results --filter=Standings`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Seeded results produce the same tables as worked examples from Seri 2.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
