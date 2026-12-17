# Workflow

How every session works. The short mandatory rules are in `CLAUDE.md`.

## Repo layout

`agent/` context, progress, rules, code map, decisions; `agent/tasks/` one file per task `<ID>-<slug>.md`; `agent/archive/` finished stages; `docs/drafts|final|pdf|templates`; `sumber/` owner material, never edited; `design/` Codex image briefs (K150); `data/` import data; `app/ public/ writable/ tests/` the CodeIgniter app.

## Language (K210)

- English: `CLAUDE.md`, this file, `agent/SETUP-CLOUD.md`, commit messages, PR titles and bodies.
- Indonesian: UI text and errors (plain, for non-technical users, "Anda"), URL paths, committee documents, older agent docs; new code names in English (K431, K453).

## Tasks and documents

- Task ID `F<stage>-<two digits>`, file from `docs/templates/tugas.md`: goal, results (checkboxes), files touched, tests, K numbers. No status in task files.
- Status only in `agent/PROGRESS.md`: `rencana` → `dikerjakan` → `menunggu tinjauan` → `selesai`. PROGRESS holds only open work and owner steps.
- Closing a stage: summary to `agent/archive/tahap-<n>.md` (no task links), then delete its task files and draft plans; git keeps them (K384).
- New documents start in `docs/drafts/` from `docs/templates/dokumen.md`, move to `docs/final/` once approved, and may then be edited directly with a revision row in the header (K101). PDFs come from `php spark dokumen:pdf` in the same PR.
- Ask owner-only questions at the start, before writing code. Old decisions are never deleted; a change adds a new K row naming what it replaces.

## Git

- `main` is always deployable; every change goes through a PR, squash-merged by the coordinator (K46, K126) with an explicit commit message.
- Branches `feat/<ID>-<slug>`, `fix/<slug>`, `docs/<slug>`, `chore/<slug>`, `ci/<slug>`. Commit `<type>(<scope>): <summary>`, type `feat`, `fix`, `docs`, `chore`, `ci`, `refactor`, `test`; CI `commit-policy.yml` checks authors (K452).
- `tw.css` and the Lucide sprite are not committed (K211): run `npm run bangun` after checkout and rebase.

## Parallel work (K212, K213)

1. Plan: list the files each task will touch; group tasks into waves where no two tasks share a file. At most 3 sub-agents at once, each in its own worktree with its own test database.
2. Coordinator-only files: `agent/PROGRESS.md`, `agent/CODE-MAP.md`; sub-agents propose rows in their report. Give each agent its migration timestamp up front.
3. Sub-agents run only the affected tests (`vendor/bin/phpunit --filter …`), push, open the PR, report. They never merge and never chase `main`; the coordinator rebases.
4. Merge when CI is green and there is no conflict; being behind `main` is fine. A stacked chain may be merged in order when each head's tree equals a tree CI tested green. If `main` turns red, fix forward in the next PR.
5. Wait for CI with one background script, not by hand.
6. Tests must not hard-code counts that every PR changes (for example the number of menu items); derive them from the source.
7. Context (K416): at most 250k tokens per session, 200k per task; past that, push the branch and continue in a new session.
8. One session, one task (K279, K282): work until the PR is green, update only its PROGRESS line, merge if the owner asks; on request, print the next prompt from PROGRESS.

## Tests

- While working: `vendor/bin/phpunit --filter <Test>` (see `agent/CODE-MAP.md`). Full suite: `composer uji:cepat` (paratest, one process per core, one test database each). CI runs it on every PR.
- Database tests migrate once per process and truncate tables between tests; a schema change triggers a full migration again (K213).

## Code

- Domain rules as classes without HTTP dependencies, with unit tests; always validate input on the server.
- Money as integer rupiah. Rules that may change between series are admin settings.
- No new library for what a few lines or a CodeIgniter feature can do.
- Keep original CSS/JS; minified copies come from `php spark aset:minify`.
- `.env` stays out of git; new keys go to `.env.example` without secret values.
