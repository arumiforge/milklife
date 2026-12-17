# F19-37 Backup and restore

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 14 |
| Depends on | F19-02, F19-04 |

## Goal

Database and files are copied to R2 every night, and a restore has been rehearsed (K174, K187, K441). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Nightly `pg_dump` and files sync to R2, 14 daily copies kept.
- [ ] Restore command and guide in `docs/final/server-setup.md`.

## Files and tests

`docker/backup`, `docs/final/server-setup.md`. Tests: Script test in CI with a local S3-compatible fake. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A restore from the fake bucket brings back the database and files.

## Notes

At most 200k tokens (K416); one PR; English code and docs, Indonesian UI text (K431).
