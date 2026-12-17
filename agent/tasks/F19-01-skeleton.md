# F19-01 Skeleton: Laravel 13, Inertia React, modules

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 1 |
| Depends on | – |

## Goal

Replace the old CodeIgniter stack with an empty but working lintasan.org application, so module tasks can start in parallel without touching shared files. Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Old stack removed: `app/`, `public/`, `writable/`, `tests/`, old `composer.json` and `package.json` content, old workflows (git history keeps them); `sumber/`, `docs/`, `agent/`, `design/`, `data/` (without student data) stay.
- [ ] Laravel 13 on PHP 8.5 with Inertia 2, React 19, Vite, TypeScript `strict`; Octane with FrankenPHP worker mode; PostgreSQL 18 (`lintasan_uji` for tests); Redis for cache, sessions, queues; Horizon.
- [ ] `nwidart/laravel-modules` with all 17 modules of design section 3.2 scaffolded and enabled (Core lives in `app/Core`), each with provider, routes file, `module.json` priority, empty Pages folder, and a Pest test folder; `modules_statuses.json` final.
- [ ] Core registries for menu items, dashboard cards, settings pages, and notification types (interfaces only), so modules register themselves without editing shared files (design 3.2 item 5).
- [ ] Pest, Larastan max level, Pint, ESLint + Prettier, Vitest, Playwright installed with one passing example each; Pest arch tests: module boundaries (no cross-module models), `declare(strict_types=1)`, no `dd`/`dump`, no static mutable state.
- [ ] Scripts: `composer test`, `composer lint`, `npm run lint`, `npm run typecheck`, `npm run test`, `npm run build`; CLAUDE.md `npm run bangun` rule replaced by the new commands.
- [ ] CLAUDE.md, `agent/CODE-MAP.md`, `agent/CONTEXT.md`, `agent/SETUP-CLOUD.md`, `agent/WORKFLOW.md` updated for the new stack (English, K431).

## Files and tests

Whole repository (shared). No feature code. Tests: `composer test`, `npm run test`, `npm run typecheck`, `vendor/bin/phpstan`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A fresh clone in the cloud environment (K430) installs, migrates on PostgreSQL, serves the welcome Inertia page through Octane, and every lint and test command passes.

## Notes

Runs alone (wave 1). Ask for the shadcn studio Pro and Hugeicons Pro keys with request_credential only if F19-03 work is pulled in; otherwise leave them to F19-03. The coordinator gives migration timestamp ranges per module. At most 200k tokens (K416); one PR; English code and docs, Indonesian UI text (K431).
