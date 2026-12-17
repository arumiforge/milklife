# F19-33 AI assistant with several providers

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 12 |
| Depends on | F19-12 |

## Goal

Visitors ask Sobat questions answered from public content, through any configured provider (K255, K264, K306, K426 item 3). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `AiClient` contract with `openai_compatible`, `gemini`, `anthropic` drivers and fallback by priority.
- [ ] `ai_knowledge_chunks` with PostgreSQL full-text search, rebuilt on content change.
- [ ] Chat widget, guard rules, quotas, 30-day question log without identity.

## Files and tests

`Modules/Assistant` (chat part). Tests: `vendor/bin/pest Modules/Assistant --filter=Chat` with fake providers. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A fake provider failure falls back to the next one, and guarded questions get the safe answer.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
