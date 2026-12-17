# F19-27 Check-in on race day

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 10 |
| Depends on | F19-22 |

## Goal

Check-in officers scan proofs and record BIB pickup and who takes part (K129, K195, K224). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Scan by camera, USB/Bluetooth scanner, or typed code; `holder_checkins`.
- [ ] Per-athlete Ikut / Tidak ikut on `series_athletes`, undo, audit.
- [ ] Attendance report and export.

## Files and tests

`Modules/RaceDay/app/Checkin`, its pages. Tests: `vendor/bin/pest Modules/RaceDay --filter=Checkin`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A Playwright test scans a proof QR and marks athletes.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
