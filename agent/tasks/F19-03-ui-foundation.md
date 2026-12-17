# F19-03 UI foundation, layouts, formatters

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 2 |
| Depends on | F19-01 |

## Goal

Pages in every module share one look and one set of building blocks (design section 10). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] shadcn/ui with shadcn studio Pro themes and blocks and Hugeicons Pro icons; licence keys outside git (K418), installed from secrets.
- [ ] Layouts: public platform, branded championship (logo and colours from props, K432), holder dashboard, organizer panel (three columns, right drawer, sticky save bar; K388–K391, K415), platform admin, full-screen display, print.
- [ ] Form kit (field, error linked to input, file picker with client-side image shrink, money input, date input), data table with pagination over 25 rows and bulk actions up to 100, empty states, toasts.
- [ ] Formatters with Vitest: date `17 Desember 2026`, time `07.00`, money `Rp 150.000`, marks (`12,34`, `1:02,45`, `4,56 m`, points), wind `+1,2`.
- [ ] Istilah client: `useTerm(key)` reading terms shared by Inertia (server part in F19-04).
- [ ] Accessibility checks: visible focus, keyboard reachable menus; Playwright smoke test of each layout.

## Files and tests

`resources/js/` (components, layouts, lib), `package.json` (shared). Tests: `pnpm test`, `pnpm run typecheck`, Playwright layout smoke. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A demo page per layout renders at 360, 1024, and 1280 px without horizontal scroll, and the formatter tests pass.

## Notes

UI text Indonesian with the `bahasa-indonesia-plain` skill; identifiers English. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
