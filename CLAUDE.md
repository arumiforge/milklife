# Agent instructions

lintasan.org athletics platform, the rewrite of the MilkLife Athletics Challenge registration site (Laravel 13 + Inertia React TypeScript, nwidart modules, Octane FrankenPHP, PostgreSQL 18, Redis, Horizon; PHP 8.5, pnpm, K418, K460). Start: read `agent/PROGRESS.md`, then your task file in `agent/tasks/`.

## Must

- Language (K431): everything new or changed in the repo is in English: docs, agent files, decisions, task files, code identifiers, comments, commit messages, PRs. Indonesian only for what users see (UI, messages, emails, notifications, user PDFs and exports) and committee documents. Older Indonesian docs are not translated. File and folder names are being renamed to English (K431 item 4).
- Private, proprietary repo (`LICENSE`, K138). Never commit student data, uploads, backups, `.env`, or secrets; test data uses invented names and NISN.
- Commit only as **Arumi Studios** (`226232558+arumiforge@users.noreply.github.com`). No AI attribution anywhere: no `Co-Authored-By`, session links, or "Generated with …" in commits, PRs, code, or docs.
- Record owner decisions in `agent/DECISIONS.md` the same day; when a rule changes, replace its line in `agent/RULES.md` in the same PR.
- Never change files in `sumber/`.
- Task status lives only in `agent/PROGRESS.md`, written by the coordinator.
- Token budget (K416): at most 250k tokens of context per session and 200k per task; past that, push the branch and continue in a new session.
- One task, one PR. Before the PR: rebase on `origin/main`, run `composer lint`, `pnpm run lint`, `pnpm run typecheck`, `pnpm run build`, and the affected tests (`vendor/bin/pest --filter …`, `pnpm test`) (K213). CI runs the full suite.
- JavaScript packages use pnpm only (K460): commit `pnpm-lock.yaml`, never `package-lock.json`.

## Read when needed

| Working on | Read |
|---|---|
| Anything | `agent/PROGRESS.md` |
| Project background | `agent/CONTEXT.md` |
| Domain rules (age groups, fees, relays, BIB, checks, proofs) | `agent/RULES.md` |
| Changing code | `agent/CODE-MAP.md`, task file in `agent/tasks/` |
| Tasks, documents, closing a stage, git, parallel agents, merging | `agent/WORKFLOW.md` |
| Cloud session not ready (PostgreSQL, Redis, `vendor/`, `node_modules/`) | `agent/SETUP-CLOUD.md` |
| Reviewing or writing Codex image tasks | `design/README.md`, `AGENTS.md` |
| Writing UI text, messages, guides | `.claude/skills/bahasa-indonesia-plain/SKILL.md` |
| Why a decision was made | `grep K<number> agent/DECISIONS.md` |
| Full platform design | `docs/final/lintasan-design.md` (old site: `docs/final/rancangan-web-pendaftaran.md`) |

## Fondasi

`arumiforge/fondasi` is a reference, not binding (F-052; `docs/fondasi-audit.md`, K451–K459). For server, storage, settings, reference data, Indonesian text, security, personal data, UI or Codex assets: `add_repo arumiforge/fondasi`, read its `CLAUDE.md` and skills. Before taking anything from it, tell the owner what you would take (page or set and version), change and leave out, wait for the answer, and record a K decision citing it. "cek Fondasi": compare `fondasi.lock` and those K rows with Fondasi now, report, take nothing without the interview. Data sets come only through `tools/fondasi-sync`, never edited by hand.
