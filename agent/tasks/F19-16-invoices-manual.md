# F19-16 Invoices and manual payments

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 7 |
| Depends on | F19-13, F19-09 |

## Goal

Every registration has a correct invoice and schools can pay by transfer with proofs checked by the payment verifier (design 4.8 and 5.4). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `invoices`, `invoice_lines`, `coupon_redemptions`, `payments`, `payment_proofs`.
- [ ] Invoice recomputed on `EntryChanged` (fee rules, early bird, coupons); credit kept on overpay, never refunded (K425 item 3); `partially_paid` when it grows after payment.
- [ ] Holder pages: invoice, bank data, upload proofs (shrunk in the browser, K34, K135).
- [ ] Verifier pages: queue, view proof, confirm amount or reject with reason; public wording "Terverifikasi" (K225).
- [ ] Events `InvoicePaid`, `InvoiceReopened`; notifications for proof received, confirmed, rejected, invoice changed.

## Files and tests

`Modules/Payments` (core part). Tests: `vendor/bin/pest Modules/Payments --filter=Manual`. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A registration that adds and removes athletes before and after payment shows the right totals, credit, and status in every step.

## Notes

Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
