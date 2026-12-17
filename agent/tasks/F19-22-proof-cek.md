# F19-22 Proof PDF, Cek page, legacy codes

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 9 |
| Depends on | F19-20 |

## Goal

Holders download a proof with a QR code and anyone can check a registration on the Cek page, when the series toggles allow it (K425 item 6, design 5.6). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Proof PDF at `/bukti/<proof_code>/<code>`, F4 or A4, stamp, QR (K77–K91, K108, K207).
- [ ] Cek search by NPSN, club code, or registration code; legacy MilkLife codes redirect (K448).
- [ ] No NISN, NIK, or birth date on Cek; decision popup (K200); Turnstile and rate limit (K128, K236).

## Files and tests

`Modules/Registration/app/Proof`, its pages and templates. Tests: `vendor/bin/pest Modules/Registration --filter=Proof`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A legacy code resolves to the new registration, and both pages are off when their toggles are off.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
