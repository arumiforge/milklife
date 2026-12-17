# Archive Tahap 18 — Organized admin panel

Stopped: 17 December 2026 (K417); archived 17 December 2026 (K450)

Tahap 18 came from the UI/UX audit of the admin panel and the owner interview of 10 December 2026 (K387–K394), plus the re-audit of 11 December (K395–K398). Waves 1 and 2 ran together (K411). Each PR was merged when CI was green, at most three tasks ran in parallel (K212), and the HTML sample F18-04 was approved on 15 December (K415). Waves 1 to 3 were finished. The rest was cancelled when the owner chose the lintasan.org rewrite (K417). Merged work was not deployed to the old production, which takes no new code (K417). There were no migrations.

| Task | PR | K |
|---|---|---|
| F18-01 Quick fixes for results, judges, and books | #475 | K390, K391, K394 |
| F18-02 Shared components: dropdown, collapsible section, file picker, numbers, BIB re-sequencing | #476 | K390, K394 |
| F18-03 Small settings fixes | #478 | K394 |
| F18-18 Safeguards for paid registrations, records, reserve BIB preview | #480 | K396, K398 |
| F18-19 Trilomba combined round counts, "Belum diverifikasi" card | #483 | K397, K398 |
| F18-21 Indonesian-format registration and payment dates in registration exports | #479 | K413 |
| F18-04 Clickable HTML sample of the new layout (`docs/drafts/contoh-panel/`, deleted at archiving, in git history) | #477 | K387–K391, K411, K415 |
| F18-20 Putra, Putri, Mix in capitals in titles and tables | #481 | K398, K411 |
| Insert: event names in capitals on Cek and detail pages | #484 | — |
| F18-05 Three-column frame, right drawer, guide panel, nested tabs | #485 | K388, K389 |
| F18-06 Sticky save bar | #486 | K391 |
| F18-07 Row action menu ⋮ | #487 | K391 |

Cancelled (K417): F18-08 organized settings, F18-09 documents and printing, F18-10 compact schedule, F18-11 heats and result entry, F18-12 judges, referees and check-in, F18-13 slim wide tables, F18-14 recaps and public content, F18-15 dashboard by event stage, F18-16 Ctrl K search everything, F18-17 admin guide and stage closing. Their layout ideas (K388–K393) carry over to the lintasan.org organizer panel (`docs/final/lintasan-design.md` section 10).
