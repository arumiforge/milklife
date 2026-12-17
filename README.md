# Lintasan

lintasan.org: an athletics championship platform for organizers across Indonesia, the rewrite of the MilkLife Athletics Challenge registration site (Tahap 19). Schools and clubs register athletes, organizers run race day, results and rankings are published.

**Status:** skeleton only (F19-01). Task plan and progress: [`agent/PROGRESS.md`](agent/PROGRESS.md). The old CodeIgniter site is in git history before F19-01.

## Start here

| Want to know | Read |
|---|---|
| What is being built | [`docs/final/lintasan-design.md`](docs/final/lintasan-design.md) |
| Progress | [`agent/PROGRESS.md`](agent/PROGRESS.md) |
| How work is done in this repo | [`agent/WORKFLOW.md`](agent/WORKFLOW.md) |
| Where code lives, test commands | [`agent/CODE-MAP.md`](agent/CODE-MAP.md) |
| Owner decisions | [`agent/DECISIONS.md`](agent/DECISIONS.md) |

## Stack

Laravel 13 on PHP 8.5, Inertia 2 with React 19 and TypeScript (strict), nwidart modules, Octane with FrankenPHP, PostgreSQL 18, Redis, Horizon, Vite with Tailwind 4. Tests: Pest (with arch tests), Larastan at max level, Pint, ESLint, Prettier, Vitest, Playwright. JavaScript packages through pnpm (K460).

## Local setup

Needs PHP 8.5 (pgsql, redis, intl, bcmath, gd, zip), Composer, Node 24+, pnpm 10, PostgreSQL 18, and Redis.

```bash
cp .env.example .env
composer install
php artisan key:generate
createdb lintasan && createdb lintasan_uji
php artisan migrate
pnpm install
pnpm run build
php artisan serve        # or: php artisan octane:start (needs the FrankenPHP binary)
```

## Commands

| Command | Does |
|---|---|
| `composer test` | Pest, parallel, on `lintasan_uji` |
| `composer lint` | Pint check and Larastan |
| `composer fix` | Pint |
| `pnpm run dev` | Vite dev server |
| `pnpm run lint` | ESLint and Prettier check |
| `pnpm run typecheck` | TypeScript |
| `pnpm test` | Vitest |
| `pnpm run test:e2e` | Playwright |
| `pnpm run build` | Production assets |

Server setup (Docker Compose) arrives with F19-02.

## Licence

Private and proprietary to Arumi Studios; all rights reserved. Details, including parts that belong to others, in [`LICENSE`](LICENSE).
