# F19-37 Backup and restore

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 14 |
| Depends on | F19-02, F19-04 |

## Goal

A restore of the backups made by `deploy/server/backup.sh` (K466) has been rehearsed and is written down (K174, K187, K441). Narrowed by K466: the backup itself (daily database dump, files and `stack.env`, 7 days on the server, restic copy to lintasan's own bucket with 14 daily, 8 weekly and 12 monthly snapshots) came with F19-02. Design: `docs/final/lintasan-design.md`.

## Results

- [ ] A restore script or documented commands for both sources: a local dump in `production/backups/` and a restic snapshot from the bucket (database into a scratch database, files into a scratch folder).
- [ ] Restore guide in `docs/final/server-setup.md`, including what to do when the server is lost.
- [ ] `check-app` or the guide shows the date of the last restic snapshot.

## Files and tests

`deploy/server/`, `docs/final/server-setup.md`. Tests: a CI or local script test with a local S3-compatible fake (restic to the fake bucket, then restore). Task status is kept only in `agent/PROGRESS.md`.

## Done when

A restore from the fake bucket brings back the database and files, and the owner has rehearsed one restore on the server.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
