# F19-05 Reference data from Fondasi

| | |
|---|---|
| Stage | 19 — lintasan.org rewrite |
| Created | 17 December 2026 |
| Wave | 3 |
| Depends on | F19-04 |

## Goal

The platform knows every Indonesian region, school, postal code, athletics event, age-group preset, result rule, and external record from pinned Fondasi versions (K428, design section 12). Design: `docs/final/lintasan-design.md`.

## Results

- [ ] `tools/fondasi-sync <set> [commit]` and `--check`; `data/fondasi/<set>/` and `fondasi.lock` committed for sekolah, wilayah, kodepos, atletik-nomor, atletik-kelompok-umur, atletik-hasil, atletik-rekor.
- [ ] Migrations and models in `Modules/Reference`: `fondasi_sets`, `regions`, `postal_codes`, `schools`, `event_catalogue`, `age_group_presets`, `result_rules`, `scoring_tables`, `scoring_table_rows`, `external_records` (design 4.3).
- [ ] `php artisan reference:import` imports only sets whose manifest version changed, is idempotent, streams the per-province school files, and keeps admin-edited schools (K97).
- [ ] Contracts: `RegionDirectory`, `SchoolDirectory` (lookup by NPSN, search by name and region), `EventCatalogue`, `ResultRules`, `ScoringTables`.
- [ ] Platform admin pages: Fondasi versions, school search and edit, catalogue list.

## Files and tests

`Modules/Reference`, `tools/fondasi-sync`, `data/fondasi/`, `fondasi.lock`; enables the `fondasi` CI job. Tests: Pest tests on small fixture copies of each set. Task status is kept only in `agent/PROGRESS.md`.

## Done when

A full import of all seven sets succeeds in the cloud environment, a second run does nothing, and the contracts answer for a known NPSN and region code.

## Notes

Data contains no personal data (Fondasi F-003). Token budget K463 (session 200k, sub-agent run 150k); one PR; English code and docs, Indonesian UI text (K431).
