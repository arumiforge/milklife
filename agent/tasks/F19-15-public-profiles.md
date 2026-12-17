# F19-15 Public athlete, school, and club pages

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 6 |
| Depends on | F19-11 |

## Goal

Anyone can open an athlete, school, or club page on lintasan.org (K436, K437, design 5.10). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Routes `/atlet/<public_id>`, `/sekolah/<npsn>`, `/klub/<code>` with name, birth year, sex, photo, memberships and regency; no NISN, NIK, birth date, contacts.
- [ ] Result, PB/SB, chart, and record sections as empty slots filled by F19-23.
- [ ] Hidden profile 404, merged profile 301; schema.org `Person` without birth date; Open Graph image.
- [ ] Search page for athletes, schools, clubs.

## Files and tests

`Modules/Performance` (pages part: `resources/js/Pages/Public`, controllers). Tests: `vendor/bin/pest Modules/Performance --filter=PublicPage`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A test asserts the profile HTML and JSON props contain no identity, birth date, or contact field.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
