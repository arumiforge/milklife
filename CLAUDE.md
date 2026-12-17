# Agent instructions

lintasan.org athletics platform (Laravel 13, Inertia React TS, nwidart modules, Octane, PostgreSQL 18, Redis; pnpm; K418, K460). Start: read `agent/PROGRESS.md`, then your task file in `agent/tasks/`.

## Must

- Language (K431): everything new or changed in the repo is in English: docs, agent files, decisions, task files, code identifiers, comments, commit messages, PRs. Indonesian only for what users see (UI, messages, emails, notifications, user PDFs and exports) and committee documents. Older Indonesian docs are not translated. File and folder names are being renamed to English (K431 item 4).
- Private, proprietary repo (`LICENSE`, K138). Never commit student data, uploads, backups, `.env`, or secrets; test data uses invented names and NISN.
- Commit only as **Arumi Studios** (`226232558+arumiforge@users.noreply.github.com`). No AI attribution anywhere: no `Co-Authored-By`, session links, or "Generated with …" in commits, PRs, code, or docs.
- Record owner decisions in `agent/DECISIONS.md` the same day; when a rule changes, replace its line in `agent/RULES.md` in the same PR.
- Never change files in `sumber/`.
- Task status lives only in `agent/PROGRESS.md`, written by the coordinator.
- Token budget (K463): the coordinator session stays under 200k tokens (auto-compact at 200k) and each sub-agent run under 150k. At about 160k (sub-agents: 120k) with more than a small step left, commit, push, and hand over a short starter prompt (done, left, files to read). Sub-agents run on the coordinator's model at high effort or more; read files by excerpt.
- One task, one PR. Before the PR: rebase on `origin/main`, `composer lint`, `pnpm run lint`, `pnpm run typecheck`, `pnpm run build`, affected tests (K213). pnpm only, never `package-lock.json` (K460).

## Read when needed

| Working on | Read |
|---|---|
| Anything | `agent/PROGRESS.md` |
| Project background | `agent/CONTEXT.md` |
| Domain rules (age groups, fees, relays, BIB, checks, proofs) | `agent/RULES.md` |
| Changing code | `agent/CODE-MAP.md`, task file in `agent/tasks/` |
| Tasks, documents, closing a stage, git, parallel agents, merging | `agent/WORKFLOW.md` |
| Cloud session not ready | `agent/SETUP-CLOUD.md` |
| Reviewing or writing Codex image tasks | `design/README.md`, `AGENTS.md` |
| Writing UI text, messages, guides | `.claude/skills/bahasa-indonesia-plain/SKILL.md` |
| Why a decision was made | `grep K<number> agent/DECISIONS.md` |
| Full platform design | `docs/final/lintasan-design.md` (old site: `docs/final/rancangan-web-pendaftaran.md`) |

## Fondasi

`arumiforge/fondasi` is a reference, not binding (F-052; `docs/fondasi-audit.md`, K451–K459). For server, storage, settings, reference data, Indonesian text, security, personal data, UI or Codex assets: `add_repo arumiforge/fondasi`, read its `CLAUDE.md` and skills. Before taking anything from it, tell the owner what you would take (page or set and version), change and leave out, wait for the answer, and record a K decision citing it. "cek Fondasi": compare `fondasi.lock` and those K rows with Fondasi now, report, take nothing without the interview. Data sets come only through `tools/fondasi-sync`, never edited by hand.
