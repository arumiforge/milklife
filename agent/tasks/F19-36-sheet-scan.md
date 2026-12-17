# F19-36 Judge sheet scanning with AI

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 13 |
| Depends on | F19-33, F19-21 |

## Goal

Recorders photograph a judge sheet and get the fields filled for checking (K345). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Vision call through `AiClient`; JSON matched to the heat rows; recorder always saves.

## Files and tests

`Modules/Assistant/app/Scan`, entry screen hook in Results through a contract. Tests: `vendor/bin/pest Modules/Assistant --filter=Scan` with a fake provider. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A fixture photo fills the rows in a test, and nothing is saved without the recorder.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
