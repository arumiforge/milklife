# F19-09 Notifications: in-app, email, WhatsApp, web push

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 4 |
| Depends on | F19-06 |

## Goal

Modules send one notification and it reaches users and holders on the channels they chose (K427, K440, K442, design section 9). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `Notifier` contract and type registry; Indonesian templates per channel in `message_templates`.
- [ ] Channels: database (bell and inbox), SMTP email from `noreply@lintasan.org`, WhatsApp driver interface with Fonnte and log-only drivers, web push with VAPID and removal of 404/410 subscriptions (K201).
- [ ] `notification_preferences` per holder contact and user; account and payment types always go by email and in-app.
- [ ] `notification_deliveries` log with retries and backoff; admin view of failures.
- [ ] Service worker for push registration (shared later with the offline PWA in F19-24, kept in this module's JS folder).

## Files and tests

`Modules/Notifications`. Tests: `vendor/bin/pest Modules/Notifications`; Vitest for the subscribe flow. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A test notification reaches the bell, a fake SMTP, the log WhatsApp driver, and a fake push endpoint, and the delivery log shows all four.

## Notes

Fonnte token comes from the environment (request_credential only for a live test). Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
