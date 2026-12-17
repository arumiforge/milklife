# F19-06 Accounts, roles, login links

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 3 |
| Depends on | F19-03, F19-04 |

## Goal

People sign in with personal accounts and get rights through organizer membership and championship roles (K439, design 4.2 and 7). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `users` with Fortify: sign-in, email verification, password reset, optional TOTP (required for platform admins).
- [ ] `organizers`, `organizer_members`, `championship_roles` tables with policies and a `Permissions` contract (`can(user, ability, championship)`).
- [ ] `login_links` as K383 (hash only, password fingerprint, single use, expiry, revoke) sent by an organizer admin.
- [ ] Platform admin pages: users, create organizer with first admin (K423); organizer admin page: staff list and role assignment per championship.
- [ ] Turnstile on sign-in and reset, rate limits in Redis, audit of every role change.

## Files and tests

`Modules/Accounts`. Tests: `vendor/bin/pest Modules/Accounts`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

Tests prove each role from the table in design section 7 can and cannot reach its pages, and a login link works once.

## Notes

Holder (school/club) auth is F19-07, not here. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
