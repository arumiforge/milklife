# F19-29 Heats and lanes

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 11 |
| Depends on | F19-27, F19-17 |

## Goal

Organizers allocate heats and lanes reproducibly and lock them (K272, K333, design 5.7). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `heat_assignments`; start types; fewest heats, seed random with at most 3 per holder per heat, code `<event code>-<n>`.
- [ ] Manual moves, lock, late adds into empty lanes, replacements keep heat and lane (K172, K188).
- [ ] Start lists.

## Files and tests

`Modules/RaceDay/app/Heats`, its pages. Tests: `vendor/bin/pest Modules/RaceDay --filter=Heats`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The same code reproduces the same allocation in a test.

## Notes

Replaces the manual heat list used by F19-21. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
