# F19-07 School and club accounts with approval

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 4 |
| Depends on | F19-05, F19-06 |

## Goal

Schools sign up with NPSN and clubs with a generated code, and an admin approves them once for the whole platform (K420, K435, design 5.1). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `account_holders`, `holder_contacts`, `school_accounts`, `school_name_proposals`, `clubs` (design 4.2 and 4.4); `holder` auth guard.
- [ ] School sign-up: NPSN lookup through `SchoolDirectory`, password, email verification, contacts with photo; unknown NPSN message.
- [ ] Club sign-up with region and generated code (`KLB-<regency>-<n>`), sign-in by code or email.
- [ ] Approval queue for the platform admin and every organizer admin, approve or reject with reason, duplicate NPSN refused, audit.
- [ ] Password reset by email or WhatsApp code (WhatsApp sending through the F19-09 contract; a fake until it exists).
- [ ] Holder dashboard shell; name proposals (K99, K114) with admin decision.

## Files and tests

`Modules/Schools`, `Modules/Clubs`. Tests: `vendor/bin/pest Modules/Schools Modules/Clubs`; one Playwright sign-up-and-approve test. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A school and a club can sign up, be approved, sign in, and see an empty dashboard; rejected and pending accounts cannot register.

## Notes

Events `SchoolApproved`, `ClubApproved`, `HolderRejected` for notifications. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
