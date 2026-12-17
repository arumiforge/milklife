# F19-38 Go-live rehearsal

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 14 |
| Depends on | all other F19 tasks |

## Goal

The owner signs off lintasan.org after a full rehearsal on staging with imported Seri 2 data. Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Staging deploy by the owner; real import run on the server.
- [ ] End-to-end checklist: sign-up, registration, payment, BIB, check-in, results, publish, profiles, rankings, videotron, assistant.
- [ ] Go-live checklist and owner sign-off recorded as a K.

## Files and tests

`docs/final/`, `tests/e2e`. Tests: Full CI and the Playwright suite against staging. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The owner approves go-live.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
