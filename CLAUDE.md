# Agent instructions

Registration site for MilkLife Athletics Challenge Seri 2 – 2026 (CodeIgniter 4.7, PHP 8.5, MySQL 8). Start: read `agent/PROGRESS.md`, then your task file in `agent/tasks/`.

## Must

- Language (K431): everything new or changed in the repo is in English: docs, agent files, decisions, task files, code identifiers, comments, commit messages, PRs. Indonesian only for what users see (UI, messages, emails, notifications, user PDFs and exports) and committee documents. Older Indonesian docs are not translated. File and folder names are being renamed to English (K431 item 4).
- Private, proprietary repo (`LICENSE`, K138). Never commit student data, uploads, backups, `.env`, or secrets; test data uses invented names and NISN.
- Commit only as **Arumi Studios** (`226232558+arumiforge@users.noreply.github.com`). No AI attribution anywhere: no `Co-Authored-By`, session links, or "Generated with …" in commits, PRs, code, or docs.
- Record owner decisions in `agent/DECISIONS.md` the same day; when a rule changes, replace its line in `agent/RULES.md` in the same PR.
- Never change files in `sumber/`.
- Task status lives only in `agent/PROGRESS.md`, written by the coordinator.
- Token budget (K416): at most 250k tokens of context per session and 200k per task; past that, push the branch and continue in a new session.
- One task, one PR. Before the PR: rebase on `origin/main`, `npm run bangun`, and run the affected tests (K213). CI runs the full suite.

## Read when needed

| Working on | Read |
|---|---|
| Anything | `agent/PROGRESS.md` |
| Project background | `agent/CONTEXT.md` |
| Domain rules (age groups, fees, relays, BIB, checks, proofs) | `agent/RULES.md` |
| Changing code | `agent/CODE-MAP.md`, task file in `agent/tasks/` |
| Tasks, documents, closing a stage, git, parallel agents, merging | `agent/WORKFLOW.md` |
| Cloud session not ready (MySQL, `vendor/`, `node_modules/`) | `agent/SETUP-CLOUD.md` |
| Reviewing or writing Codex image tasks | `design/README.md`, `AGENTS.md` |
| Writing UI text, messages, guides | `.claude/skills/bahasa-indonesia-plain/SKILL.md` |
| Why a decision was made | `grep K<number> agent/DECISIONS.md` |
| Full site behaviour | `docs/final/rancangan-web-pendaftaran.md` |
