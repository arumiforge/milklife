# F19-30 Gallery

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 11 |
| Depends on | F19-12 |

## Goal

Organizers publish photo albums and link albums (K267). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `gallery_albums` and `gallery_photos`, at most 300 photos per album, upload with progress.
- [ ] Public gallery and viewer on the championship subdomain.

## Files and tests

`Modules/Content/app/Gallery`, its pages. Tests: `vendor/bin/pest Modules/Content --filter=Gallery`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

An album with photos shows publicly, and photos are stored as WebP without EXIF.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
