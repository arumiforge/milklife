# F19-32 Schedule, sessions, event codes

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 12 |
| Depends on | F19-29 |

## Goal

Organizers build the race-day schedule with sessions, UPP, and ISHOMA (K217, K219, K220, K284, K289, K293). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `sessions`, `schedule_items`; event codes 101+ in time order.
- [ ] Excel import and export with preview; public schedule page.

## Files and tests

`Modules/RaceDay/app/Schedule`, its pages. Tests: `vendor/bin/pest Modules/RaceDay --filter=Schedule`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A two-day schedule round-trips through Excel without changes.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
