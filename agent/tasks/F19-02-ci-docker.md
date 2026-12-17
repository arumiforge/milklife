# F19-02 CI workflow and Docker build

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 2 |
| Depends on | F19-01 |

## Goal

Every PR is checked by GitHub Actions, CI builds the image, and the owner deploys it on the server by hand (K419, K461, K464). Design: `docs/final/lintasan-design.md`.

## Results

- [x] `.github/workflows/ci.yml` with jobs `secrets` (Pro package keys), `lint` (Pint, Larastan, ESLint, Prettier, tsc, `composer audit`, `pnpm audit --prod`), `test-php` (Pest with PostgreSQL 18 and Redis services, parallel), `test-js` (Vitest, Vite build), `e2e` (Playwright, Chromium), `fondasi` (`tools/fondasi-sync --check`, skipped until F19-05 adds it). No deploy job.
- [x] `.github/workflows/image.yml`: Docker build, Trivy scan, push to `ghcr.io/arumiforge/lintasan:<12 characters of the commit>` on `main` only, weekly rescan (K461, K464).
- [x] Pro packages: a missing `HUGEICONS_PRO_TOKEN` fails with a clear message once `@hugeicons-pro/` is in `package.json` (F19-03 wires it); the image build takes it as a build secret.
- [x] `Dockerfile`: Composer stage, Node Alpine stage with the pnpm version from `package.json` (K460), FrankenPHP + Octane runtime, read-only, non-root; `deploy/docker/role` picks `web`, `horizon`, `scheduler` or `migrate`. Octane workers and Horizon processes are fixed numbers from env (K465, replaces K462 items 1 and 3).
- [x] `deploy/compose.yaml` with web, Horizon, scheduler, PostgreSQL 18, Redis, Redis cache, Gotenberg (K449); users-first CPU weights and memory limits (K465); `deploy/compose.glitchtip.yaml` off until SIGRAK's side is ready (K466).
- [x] `deploy/server/` scripts `deploy.sh` (deploy, rollback, pre-deploy backup), `backup.sh` (K466), `check-app`; `deploy/stack.env.example`.
- [x] Server guide `docs/final/server-setup.md` (Version A on sigrak-1, port 8191; staging accepted by the scripts, its server later, K419).
- [x] Error events: `sentry/sentry-laravel` with an empty DSN, personal data filtered (`config/sentry.php`, `App\Core\ErrorReporting\ScrubPersonalData`, K466); Horizon queues `high`, `default`, `low` (K465).

## Files and tests

`.github/`, `Dockerfile`, `.dockerignore`, `deploy/`, `docs/final/server-setup.md`, `config/` (horizon, database, sentry), `bootstrap/app.php`, `app/Core/ErrorReporting/`. Tests: CI run on the PR itself; `tests/Unit/ScrubPersonalDataTest.php`; the image was built and the stack deployed, backed up and rolled back in a local simulation of the server layout. Task status is kept only in `agent/PROGRESS.md`.

## Done when

The PR's own CI run is green on all jobs, and `docker compose up` serves the app locally.

## Notes

Parallel with F19-03 and F19-04 (no shared files). Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
