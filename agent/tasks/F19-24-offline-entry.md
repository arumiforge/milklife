# F19-24 Offline device entry and sync conflicts

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 9 |
| Depends on | F19-21 |

## Goal

Judges enter results on a phone without signal, and nothing is overwritten silently (K426 item 1, K443). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Installable PWA for assigned heats; results kept in IndexedDB and synced with the row version.
- [ ] Sync API: accept when versions match, else create `result_conflicts`.
- [ ] Referee screen to compare and choose; judge sees "Menunggu keputusan wasit".
- [ ] Vitest for the offline store and sync queue.

## Files and tests

`Modules/Results/resources/js/Offline`, `Modules/Results/app/Sync`. Tests: `vendor/bin/pest Modules/Results --filter=Sync`, `npm run test`, Playwright with network offline. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A Playwright test edits offline on two devices and the referee resolves the conflict.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
