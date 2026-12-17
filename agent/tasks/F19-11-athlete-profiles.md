# F19-11 Athlete profiles and identities

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 5 |
| Depends on | F19-07 |

## Goal

Schools and clubs add athletes once, and each person has one profile identified by NISN or NIK (K421, K437, K438, design 4.5 and 5.2). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `athletes`, `athlete_identities` (encrypted value + HMAC lookup), `athlete_memberships`, `duplicate_candidates`.
- [ ] Holder pages: athlete list, add and edit with name cleaning (K399, K401), consent tick, optional photo (cropped in the browser, WebP on the server).
- [ ] Existing NISN/NIK: show the athlete if already a member, else offer a transfer request (handled in F19-14) or a club membership.
- [ ] Duplicate detection job (name, birth date, school) feeding `duplicate_candidates`.
- [ ] Masked identity display for organizer staff; full value only for the owning holder and platform admins.
- [ ] Contract `AthleteDirectory` (lookup by id or identity hash, membership at a date).

## Files and tests

`Modules/Athletes` (profiles part). Tests: `vendor/bin/pest Modules/Athletes --filter=Profile`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A second school cannot create a duplicate profile for the same NISN, and NISN never appears in any response for organizer roles.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
