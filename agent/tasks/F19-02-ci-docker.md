# F19-02 CI workflow and Docker build

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 2 |
| Depends on | F19-01 |

## Goal

Every PR is checked by GitHub Actions, and the owner can build and run the image on the server by hand (K419). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `.github/workflows/ci.yml` with jobs `lint` (Pint, Larastan, ESLint, Prettier, tsc), `test-php` (Pest with PostgreSQL 18 and Redis services, parallel), `test-js` (Vitest), `e2e` (Playwright, Chromium), `build` (Vite build and `docker build` without push), `fondasi` (`tools/fondasi-sync --check`, skipped until F19-05 adds it). No deploy job.
- [ ] Pro packages installed in CI from repository secrets; a missing secret fails with a clear message.
- [ ] `Dockerfile` (FrankenPHP + Octane, production PHP extensions, built assets) and `compose.yaml` with app, Horizon worker, scheduler, PostgreSQL 18, Redis, Gotenberg (K449); volumes for files and the database under `/opt/apps` (K441).
- [ ] Staging and production notes in a new English guide `docs/final/server-setup.md` (env, first run, `git pull` + `docker compose build` + migrate).

## Files and tests

`.github/`, `docker/`, `Dockerfile`, `compose.yaml`, `docs/final/server-setup.md` (shared: `.github/`). Tests: CI run on the PR itself; `docker build .` locally. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The PR's own CI run is green on all jobs, and `docker compose up` serves the app locally.

## Notes

Parallel with F19-03 and F19-04 (no shared files). At most 200k tokens (K416); one PR; English code and docs, Indonesian UI text (K431).
