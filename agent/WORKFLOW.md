# Workflow

How every session works. The short mandatory rules are in `CLAUDE.md`.

## Repo layout

`agent/` context, progress, rules, code map, decisions; `agent/tasks/` one file per task `<ID>-<slug>.md`; `agent/archive/` finished stages; `docs/drafts|final|pdf|templates`; `sumber/` owner material, never edited; `design/` Codex image briefs (K150); `data/` import data; the Laravel app in `app/ bootstrap/ config/ database/ Modules/ public/ resources/ routes/ storage/ tests/` (map: `agent/CODE-MAP.md`).

## Language (K431)

English for everything in the repo except what users see (UI, messages, emails, notifications, user PDFs and exports), URL paths (K453), and committee documents, which are Indonesian (plain, for non-technical users, "Anda"). Older Indonesian docs are not translated.

## Tasks and documents

- Task ID `F<stage>-<two digits>`, file from `docs/templates/tugas.md`: goal, results (checkboxes), files touched, tests, K numbers. No status in task files.
- Status only in `agent/PROGRESS.md`: `rencana` → `dikerjakan` → `menunggu tinjauan` → `selesai`. PROGRESS holds only open work and owner steps.
- Closing a stage: summary to `agent/archive/tahap-<n>.md` (no task links), then delete its task files and draft plans; git keeps them (K384).
- New documents start in `docs/drafts/` from `docs/templates/dokumen.md`, move to `docs/final/` once approved, and may then be edited directly with a revision row in the header (K101). Agent documents in English have no PDF (K450).
- Ask owner-only questions at the start, before writing code. Old decisions are never deleted; a change adds a new K row naming what it replaces.

## Git

- `main` is always deployable; every change goes through a PR, squash-merged by the coordinator (K46, K126) with an explicit commit message.
- Branches `feat/<ID>-<slug>`, `fix/<slug>`, `docs/<slug>`, `chore/<slug>`, `ci/<slug>`. Commit `<type>(<scope>): <summary>`, type `feat`, `fix`, `docs`, `chore`, `ci`, `refactor`, `test`; only the GitHub noreply address is the author, so web and API squash merges need GitHub's "Keep my email addresses private" setting on. No hook or CI checks authors or AI attribution (K463): follow the rule yourself. A cloud session's proxy appends a footer to every PR body it saves; write the body without it, read the saved body back, and if the footer is there, tell the owner, who removes it by hand before the merge.
- Built assets (`public/build`) are not committed: run `pnpm install && pnpm run build` after checkout and rebase (K460).

## Parallel work (K212, K213)

1. Plan: list the files each task will touch; group tasks into waves where no two tasks share a file. At most 3 sub-agents at once, each in its own worktree with its own test database.
2. Coordinator-only files: `agent/PROGRESS.md`, `agent/CODE-MAP.md`; sub-agents propose rows in their report. Each agent gets its migration timestamps up front.
3. Sub-agents run only the affected tests (`vendor/bin/pest --filter …`, `pnpm test`), push, open the PR, report. They never merge and never chase `main`; the coordinator rebases.
4. Merge when CI is green and there is no conflict; being behind `main` is fine. A stacked chain may be merged in order when each head's tree equals a tree CI tested green. If `main` turns red, fix forward in the next PR.
5. Wait for CI with one background script, not by hand.
6. Tests must not hard-code counts that every PR changes; derive them from the source.
7. Context (K463, replaces K416): the coordinator session stays under 200k tokens (`.claude/settings.json` auto-compacts at 200k); each sub-agent run stays under 150k, with a brief sized to fit. At about 160k (sub-agents: 120k) with more than a small step left: commit, push, and hand over a short starter prompt (what is done, what is left, which files to read). Sub-agents run on the coordinator's model at high effort or more; read files by excerpt (search, line ranges) and give heavy reading to sub-agents that return conclusions only.
8. One session, one task (K279, K282): work until the PR is green, update only its PROGRESS line, merge if the owner asks; on request, print the next prompt from PROGRESS.

## Tests

- While working: `vendor/bin/pest --filter <Test>`, `pnpm test`. Full suite: `composer test` (parallel); CI runs everything. Commands: `agent/CODE-MAP.md`.

## Code

- Domain rules as classes without HTTP dependencies, with unit tests; always validate input on the server.
- Money as integer rupiah. Rules that may change between series are admin settings.
- No new library for what a few lines or a Laravel feature can do.
- Octane worker mode: no static mutable state, no request data in singletons.
- `.env` stays out of git; new keys go to `.env.example` without secret values.
