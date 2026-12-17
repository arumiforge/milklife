# F19-12 Content: platform and championship pages

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 5 |
| Depends on | F19-08 |

## Goal

Organizers fill their branded site and the platform has its own home, with all content types of the old site (design 4.12). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `pages`, `faqs`, `downloads`, `agenda_items`, `announcements` (versioned popup, K200), `tickers`, `sponsors`, `contacts`, `home_blocks`, map embed.
- [ ] Organizer editor pages with preview; platform admin editor for platform pages.
- [ ] Public pages on `lintasan.org` and `<slug>.lintasan.org`; archive mode banner (K260).
- [ ] SEO basics: titles, Open Graph, sitemap per host; staging `noindex` header (K436).

## Files and tests

`Modules/Content` (pages part). Tests: `vendor/bin/pest Modules/Content --filter=Pages`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A championship home with FAQ, downloads, sponsors, and a popup renders on its subdomain, and the sitemap lists it.

## Notes

Gallery is F19-30. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
