# Code map

Where code lives in the Laravel rewrite (Tahap 19, design `docs/final/lintasan-design.md` §3). Update this file in the same PR when you add or move files; sub-agents propose rows in their report and the coordinator writes them (K212). The CodeIgniter map of the old site is in git history before F19-01.

## Layout

| Path | Holds |
|---|---|
| `app/Core/` | Shared kernel (no domain rules). `Modules/ModuleServiceProvider.php`: base of every module's entry provider; registers the module's Blade views only when `resources/views` exists, so `view:cache` and `optimize` work. `Registries/`: value objects and interfaces for menu items, dashboard cards, settings pages, and notification types; modules register into them from their service provider. F19-04 adds audit log, settings store, files, documents, and terms here. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Shared Inertia props (`app.name`). |
| `app/Providers/` | `AppServiceProvider` (CarbonImmutable dates, strict models outside production), `HorizonServiceProvider` (gate closed until F19-06). |
| `app/Models/User.php`, `database/migrations/0001_01_01_*` | Laravel defaults (users, cache, jobs); F19-06 moves users into `Modules/Accounts`. |
| `Modules/<Name>/` | One nwidart module per domain (list below). |
| `modules_statuses.json` | All modules enabled. |
| `config/modules.php` | Generator paths without `app/` (`app_folder` is empty), so `Modules\X\Models\Y` lives in `Modules/X/Models/Y.php`. |
| `resources/js/app.tsx` | Inertia entry; page names resolved by `resources/js/lib/pages.ts`. |
| `resources/js/Pages/` | App-level pages (`Welcome`). |
| `resources/views/app.blade.php` | The single Blade root view. |
| `routes/web.php` | App routes (`/` → `Welcome`); `/up` health check in `bootstrap/app.php`. |
| `tests/Arch/` | Pest arch tests (below). |
| `tests/e2e/` | Playwright specs. |
| `config/sentry.php`, `app/Core/ErrorReporting/ScrubPersonalData.php` | Error events to GlitchTip; empty DSN means off; personal data fixed off and filtered in `before_send` (K466). |
| `config/horizon.php` | Queues `high`, `default`, `low` and their supervisors (K465). |
| `Dockerfile`, `.dockerignore` | One image for every role: FrankenPHP + Octane, read-only, non-root (K461, K464). |
| `deploy/compose.yaml`, `deploy/compose.glitchtip.yaml` | Production and staging stack: web, horizon, scheduler, db, redis, redis-cache, gotenberg; resources per K465; GlitchTip overlay off until SIGRAK is ready (K466). |
| `deploy/docker/` | `role` entrypoint (`web`, `horizon`, `scheduler`, `migrate`) and `php.ini`. |
| `deploy/server/` | `deploy.sh` (deploy, rollback), `backup.sh` (restic, K466), `check-app`; copied to the server. |
| `deploy/stack.env.example` | Every server setting with comments; the real `stack.env` stays on the server (mode 600). |
| `docs/final/server-setup.md` | Server guide (Version A on sigrak-1, K464). |

## Modules

Priority (in `module.json`) orders provider boot; lower boots first.

| Module | Priority | Design |
|---|---|---|
| Accounts | 10 | §4.2 |
| Reference | 10 | §4.3 |
| Schools, Clubs | 20 | §4.4 |
| Championships | 20 | §4.6 |
| Notifications | 20 | §4.12 |
| Athletes | 30 | §4.5 |
| Content | 30 | §4.12 |
| Registration | 40 | §4.7 |
| Payments | 50 | §4.8 |
| RaceDay | 50 | §4.9 |
| Results | 60 | §4.10 |
| Analytics | 60 | §4.12 |
| Performance | 70 | §4.11 |
| Display | 70 | §4.12 |
| Assistant | 70 | §4.12 |
| Import | 80 | §6 |

Each module has:

- `module.json` (name, alias, priority, providers) and `composer.json` (PSR-4 `Modules\X\` → module root, merged by `wikimedia/composer-merge-plugin`).
- `Providers/XServiceProvider.php` (extends `App\Core\Modules\ModuleServiceProvider`) and `Providers/RouteServiceProvider.php` (loads `routes/web.php` in the `web` group).
- `Contracts/` (interfaces other modules may use; data objects in `Contracts/Data/` are `final readonly`) and `Events/` (public events).
- `database/migrations/`, `resources/js/Pages/`, `tests/Feature/`, `tests/Unit/`.

## Conventions

- Inertia page names: `Welcome` for `resources/js/Pages/Welcome.tsx`; `Module::Page/Name` for `Modules/Module/resources/js/Pages/Page/Name.tsx`.
- A module may use another module only through its `Contracts` and `Events`; never its `Models`, `Http`, `Providers`, `Database`, `Actions`, `Services`, `Repositories`, `Jobs`, `Listeners`, or `Policies`. `app/` never uses `Modules`.
- Migration order across modules follows the filename timestamp, not module priority. The coordinator gives each task its timestamps up front (K212).
- Every PHP file declares `strict_types`; no `dd`, `dump`, `ray`, `var_dump`, `die`, `exit`; no static mutable properties (Octane worker mode).
- Async (K462, workers K465): Octane runs a fixed number of workers (`WEB_WORKERS`); independent slow I/O in a request may use `Concurrency::run` or `Octane::concurrently`; longer work goes to queued, idempotent jobs that set `$timeout`, `$tries`, and `$backoff`. Queues by deadline: `high` (one fixed process, wait 60 s), `default` (60 s), `low` (900 s) in `config/horizon.php`.
- Error events: never put a name or ID number in an exception message; `ScrubPersonalData` filters the rest (K466).

## Tests and checks

| Command | Runs |
|---|---|
| `composer test` | Pest in parallel: suites Arch, Unit, Feature (`tests/` and `Modules/*/tests/`) on PostgreSQL `lintasan_uji`. |
| `vendor/bin/pest --filter <Name>` | One test while working. |
| `composer lint` | Pint (`--test`) and Larastan level max (tests excluded). |
| `composer fix` | Pint. |
| `pnpm run lint` | ESLint (typescript-eslint strict type-checked, react-hooks) and Prettier check. |
| `pnpm run typecheck` | `tsc --noEmit` (strict, `noUncheckedIndexedAccess`, `exactOptionalPropertyTypes`). |
| `pnpm test` | Vitest (`resources/js/**/*.test.ts(x)`, `Modules/*/resources/js/**/*.test.ts(x)`). |
| `pnpm run test:e2e` | Playwright against `php artisan serve` on port 8010. |
| `pnpm run build` | Vite build to `public/build`. |

Arch tests (`tests/Arch/`):

| File | Checks |
|---|---|
| `CodeRulesTest.php` | Strict types, no debug calls, `App` does not use `Modules`, contract shapes. |
| `ModuleBoundariesTest.php` | 17 modules enabled, no module uses another's internals, `module.json` fields, entry providers extend the core module provider. |
| `NoStaticStateTest.php` | No `static $property` in `app/` or `Modules/` (token scan). |

CI: `.github/workflows/ci.yml` (jobs `secrets`, `lint`, `test-php`, `test-js`, `e2e`, `fondasi`) on every PR; `.github/workflows/image.yml` builds, scans (Trivy), and pushes `ghcr.io/arumiforge/lintasan:<12-char commit>` on `main` (K461, K464).
