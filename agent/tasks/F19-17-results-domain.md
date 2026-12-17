# F19-17 Results domain

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 7 |
| Depends on | F19-13, F19-05 |

## Goal

All result rules live in tested domain code before any entry screen exists (design 4.10 and 5.8). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `rounds`, `results`, `round_winds`, `publications` migrations (heat tables come in F19-29).
- [ ] Mark parsing and formatting per result type; hand-time and thousandths rounding from Fondasi `atletik-hasil` (K172).
- [ ] Codes DNS, DNF, DQ with rule, NM, r (K176); attempts with best and next-best tie break; High Jump O/X grid, countback, jump-off (K377, K400).
- [ ] Combined points from scoring tables (worse neighbouring row) or the World Athletics formula (K140, K330, K346).
- [ ] Ranking within a heat and combined across heats (K336); wind legality (≤ +2.0 m/s or no reading).
- [ ] Contract `ResultsReader` and service `ResultWriter` with row versions (for K443).

## Files and tests

`Modules/Results` (`app/Domain`, migrations). Tests: `vendor/bin/pest Modules/Results --filter=Domain` with table-driven cases from the old system's tests. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Domain tests cover each rule above with worked examples, including Trilomba and a High Jump jump-off.

## Notes

No UI in this task. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
