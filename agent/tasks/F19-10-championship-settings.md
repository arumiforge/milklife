# F19-10 Championship settings: age groups, events, fees, BIB, payment

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 5 |
| Depends on | F19-05, F19-08 |

## Goal

Organizers set every rule of K425 per championship and series, and a series cannot open until the setup checklist is complete. Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `age_groups`, `series_events` (catalogue or custom, K446), `fee_rules` with early bird, `coupons`, `bib_schemes`, `bib_prefixes`, `midtrans_accounts` with encrypted keys (K433).
- [ ] Typed settings for registration limits, KU method and overlap choice (K134), team naming, replacement rules, payment mode and bank data, proof and Cek toggles, results options (design 4.6).
- [ ] Organizer pages for each group of settings in the three-column panel; copy settings from a previous series.
- [ ] Setup checklist on the series dashboard; opening blocked while items are missing.
- [ ] Contract `SeriesRules` returning age groups, events, fees, and toggles as DTOs.

## Files and tests

`Modules/Championships` (settings part: `app/Settings`, its migrations, pages). Tests: `vendor/bin/pest Modules/Championships --filter=Settings`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A series configured like MilkLife Seri 2 (KU by level and birth year, team events, prefix BIBs) passes the checklist and opens.

## Notes

Platform admin links custom events to catalogue events (K446) here. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
