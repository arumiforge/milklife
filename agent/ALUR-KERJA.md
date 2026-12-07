# Workflow

How every session works. The short mandatory rules are in `CLAUDE.md`.

## Repo layout

`agent/` context, progress, rules, code map, decisions; `agent/tugas/` one file per task `<ID>-<slug>.md`; `agent/arsip/` finished stages; `dokumen/draf|final|pdf|templat`; `sumber/` owner material, never edited; `desain/` Codex image briefs (K150); `data/` import data; `app/ public/ writable/ tests/` the CodeIgniter app.

## Language (K210)

- English: `CLAUDE.md`, this file, `agent/SETUP-CLOUD.md`, commit messages, PR titles and bodies.
- Indonesian: UI text and errors (plain, for non-technical users, "Anda"), URLs, table/column/route/domain names in code (framework suffixes stay: `AtletModel`), committee documents, other agent docs.

## Tasks and documents

- Task ID `F<stage>-<two digits>`, file from `dokumen/templat/tugas.md`: goal, results (checkboxes), files touched, tests, K numbers. No status in task files.
- Status only in `agent/PROGRES.md`: `rencana` → `dikerjakan` → `menunggu tinjauan` → `selesai`. A finished stage moves to `agent/arsip/tahap-<n>.md`.
- New documents start in `dokumen/draf/` from `dokumen/templat/dokumen.md`, move to `dokumen/final/` once approved, and may then be edited directly with a revision row in the header (K101). PDFs come from `php spark dokumen:pdf` in the same PR.
- Ask owner-only questions at the start, before writing code. Old decisions are never deleted; a change adds a new K row naming what it replaces.

## Git

- `main` is always deployable; every change goes through a PR, squash-merged by the coordinator (K46, K126) with an explicit commit message.
- Branches `fitur/<ID>-<slug>`, `perbaikan/<slug>`, `dokumen/<slug>`, `alat/<slug>`. Commit `<type>(<scope>): <summary>`, type `fitur`, `perbaikan`, `dokumen`, `data`, `uji`, `rapikan`, `alat`.
- Generated `tw.css` and the Lucide sprite are not committed (K211): run `npm run bangun` after checkout and after rebasing.

## Parallel work (K212, K213)

1. Plan: list the files each task will touch; group tasks into waves where no two tasks share a file. At most 3 sub-agents at once, each in its own worktree with its own test database.
2. Shared files are coordinator-only: `agent/PROGRES.md`, `agent/PETA-KODE.md`. Sub-agents put proposed rows in their report. Give each agent its migration timestamp up front.
3. Sub-agents run only the affected tests (`vendor/bin/phpunit --filter …`), push, open the PR, report. They never merge and never chase `main`; the coordinator rebases.
4. Merge when CI is green and there is no conflict; being behind `main` is fine. A stacked chain may be merged in order when each head's tree equals a tree CI tested green. If `main` turns red, fix forward in the next PR.
5. Wait for CI with one background script; do not poll by hand.
6. Tests must not hard-code counts that every PR changes (for example the number of menu items); derive them from the source.
7. Sessions compact at 400k tokens (`.claude/settings.json`, K257). When a coordinator session grows long, hand off to a new session with the open PRs, running sub-agent branches, and next tasks; status stays in `agent/PROGRES.md`.
8. One session, one task (K279): a session opened with a task ID reads `agent/PROGRES.md` and that task file, finishes every result item, runs the affected tests and `npm run bangun`, opens the PR, and keeps it until CI is green. In the same PR it updates only its own task line in `agent/PROGRES.md` ("menunggu tinjauan, #PR"); it merges only when the owner asks in that session. The next task starts in a new session. Parallel tasks of one wave run in separate sessions, using the migration timestamps listed in `agent/PROGRES.md`.

## Tests

- While working: `vendor/bin/phpunit --filter <Test>` (see `agent/PETA-KODE.md`). Full suite: `composer uji:cepat` (paratest, one process per core, one test database each). CI runs it on every PR.
- Database tests migrate once per process and truncate tables between tests; a schema change triggers a full migration again (K213).

## Code

- Domain rules as classes without HTTP dependencies, with unit tests; always validate input on the server.
- Money as integer rupiah. Rules that may change between series are admin settings.
- No new library for what a few lines or a CodeIgniter feature can do.
- Keep original CSS/JS; minified copies come from `php spark aset:minify`.
- `.env` stays out of git; new keys go to `.env.example` without secret values.
