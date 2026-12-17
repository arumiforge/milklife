# F19-21 Result entry, referee approval, publishing

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 8 |
| Depends on | F19-17 |

## Goal

Recorders type results from paper, the referee approves, and the organizer publishes or withdraws them (design 5.8 and 5.9). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Entry screens: cards on phones, grid on desktop (K360), digit shortcuts, attempts, High Jump grid, wind per heat or attempt, codes.
- [ ] Judge sheet photos per heat (K286) through Core files.
- [ ] Referee approval per round ("ACC panitia", K368); publish and withdraw per event (K124) with `ResultsPublished` and `ResultsWithdrawn`.
- [ ] Public results pages per series and event.

## Files and tests

`Modules/Results` (`app/Entry`, `app/Publishing`, pages). Tests: `vendor/bin/pest Modules/Results --filter=Entry`; Playwright: enter, approve, publish. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A round entered from a sheet, approved, and published shows on the public results page and disappears when withdrawn.

## Notes

Heats come from a simple manual heat list until F19-29. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
