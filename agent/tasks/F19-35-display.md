# F19-35 Videotron and live results

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 13 |
| Depends on | F19-26, F19-32 |

## Goal

The videotron and live pages show approved results by polling (K280, K365–K370, K403, K445). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `display_screens`, slide sequences, ratios, background.
- [ ] Live JSON endpoints with short cache; one-day slide links.

## Files and tests

`Modules/Display`. Tests: `vendor/bin/pest Modules/Display`; Playwright on a 16:9 viewport. Task status is kept only in `agent/PROGRESS.md`.

## Done when

An approved round appears on the videotron before it is public.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
