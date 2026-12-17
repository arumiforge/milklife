# F19-19 Midtrans per organizer

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 8 |
| Depends on | F19-16 |

## Goal

Schools can pay online, and the money goes straight to the organizer's own Midtrans account (K433). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] Snap transaction with the organizer's keys; order id `<invoice number>-<attempt>`.
- [ ] Webhook with signature check, stored once in `midtrans_notifications`, confirming or expiring payments idempotently.
- [ ] Return page polling the status; retry after expiry or failure.
- [ ] Organizer page to enter and verify keys (sandbox or production).

## Files and tests

`Modules/Payments` (`app/Midtrans`). Tests: `vendor/bin/pest Modules/Payments --filter=Midtrans` with recorded webhook fixtures. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A sandbox payment marks the invoice paid once even when the webhook arrives twice.

## Notes

Sandbox keys through request_credential for one live check; tests use fixtures. Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
