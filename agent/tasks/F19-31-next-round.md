# F19-31 Next round and qualification rules

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 12 |
| Depends on | F19-29 |

## Goal

Organizers move qualifiers to the next round with allocation and Q/q rules (K196, K341, K350, K406–K409). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `qualification_rules` and `allocation_rules` with defaults, Active flags, master switch.
- [ ] Tick qualifiers, ties left to the organizer, refill and add round.

## Files and tests

`Modules/RaceDay/app/Rules`, its pages. Tests: `vendor/bin/pest Modules/RaceDay --filter=Rules`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A 60 m event with 4 heats fills the Final with Q and q as in K406.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
