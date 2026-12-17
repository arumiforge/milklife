# F19-08 Organizers, championships, years, series, subdomains

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 4 |
| Depends on | F19-06 |

## Goal

Organizer admins create a championship with years and series, and each championship gets its own branded subdomain (K423, K432, design 4.6). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `championships`, `championship_years`, `series` with status flow `draft → open → closed → race_day → archived` and archive mode (K260).
- [ ] Subdomain middleware: `<slug>.lintasan.org` sets the current championship; unknown slugs give 404; session cookie on `.lintasan.org`.
- [ ] Organizer panel: championship list, create and edit (name, slug, logo, colours, identity rule, allowed regions), years, series (dates, venue, registration window).
- [ ] Platform admin: official flag per championship (K422 item 3).
- [ ] Contract `ChampionshipDirectory` and events `SeriesOpened`, `RegistrationWindowChanged`.

## Files and tests

`Modules/Championships` (structure part: `app/Structure`, its migrations, pages). Tests: `vendor/bin/pest Modules/Championships --filter=Structure`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

An organizer admin creates a championship and a series, and `<slug>.lintasan.org` (tested with a host header) shows its branded empty home page.

## Notes

F19-10 adds settings in the same module; keep files apart (`Structure` vs `Settings` folders). Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
