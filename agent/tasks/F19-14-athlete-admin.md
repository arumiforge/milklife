# F19-14 Transfers, merges, and hide requests

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 6 |
| Depends on | F19-11 |

## Goal

The platform admin keeps one clean profile per person: transfers between schools, merges of duplicates, and hidden profiles (K421, K438). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `athlete_transfers` requested by the new school, approved or rejected by an admin; old results keep the old school.
- [ ] `athlete_merges` with snapshot and undo; NIK profile merged into a NISN profile; merged ids redirect.
- [ ] Duplicate candidate review screen.
- [ ] `profile_hide_requests` from holders or the public with admin decision; hidden profiles excluded from public contracts.
- [ ] Events `AthleteTransferred`, `AthleteProfilesMerged`, `AthleteHidden`.

## Files and tests

`Modules/Athletes` (admin part). Tests: `vendor/bin/pest Modules/Athletes --filter=Admin`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A merge moves memberships and identities to the kept profile and can be undone; a hidden profile returns 404 publicly.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
