# F19-13 Registration: entries, teams, edit until close

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 6 |
| Depends on | F19-10, F19-11 |

## Goal

Each school or club builds and edits one registration per series until registration closes (K425 item 3, K448, design 4.7 and 5.3). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `registrations`, `entries`, `series_athletes`, `teams`, `entry_rejections`, `athlete_replacements`, `legacy_registration_codes`.
- [ ] Holder pages: pick athletes and events, eligibility on the server (KU method, overlap choice, sex, limits, allowed regions, first registrant wins per series), teams with core and reserve members and mixed minimums (K09, K105–K108).
- [ ] Optimistic version check on every save; change summary on the page.
- [ ] Close job at `registration_closes_at` dispatching `RegistrationClosed`; organizer manual edits after close, audited.
- [ ] Organizer pages: lists with filters, bulk actions, reject entry with reason (K116), replace athlete (K172), Excel and PDF exports (K60, K85).
- [ ] Events `EntryChanged` for invoices; contract `RegistrationReader`.

## Files and tests

`Modules/Registration` (without `Bib` and `Proof` folders). Tests: `vendor/bin/pest Modules/Registration`; Playwright: register two athletes and a relay team. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The Seri 2 rule set from F19-10 accepts valid entries, rejects each invalid case with an Indonesian message, and an edit after close is refused for holders.

## Notes

Invoice amounts appear after F19-16; until then `EntryChanged` has no listener. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
