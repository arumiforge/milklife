# Fondasi audit — milklife / lintasan.org (17 December 2026, Fondasi b68fd7f)

Summary: the repository is between stacks. The old CodeIgniter 4 app (registration for MilkLife Seri 2) is frozen
and will be deleted (K417); the new Laravel + Inertia React + PostgreSQL platform `lintasan.org` (K418–K429) has no
code yet. This audit therefore checks two things: (1) the repository conventions and agent workflow, which already
apply, and (2) each Fondasi reference as an input for the design session (K429) and the skeleton session, so the
owner decides now what the new stack takes. Fondasi is a reference, not binding (F-052): "missing" means "not taken
yet". Biggest gaps: commit-policy enforcement (no hook, no CI check, and the local git identity defaulted to an AI
address before this session), no Fondasi pointer in `CLAUDE.md`, and the web baseline items (security headers, 2FA,
audit log, retention, `/healthz`) that the old app only partly had and the new design must name. Suggested order:
repo conventions now (this PR), then design inputs (security, personal data, roles) in the design session, then
data sync, CI and server items in the skeleton session.

Status columns describe the **new stack** unless the row says "repo". Effort: S < half a day, M one task, L several.

| Area | Rule | Status | Evidence | Fix | Effort |
| --- | --- | --- | --- | --- | --- |
| Conventions (repo) | Language split: English repo, Indonesian for users | ok | K431; `CLAUDE.md` "Language (K431)" | none | – |
| Conventions (repo) | Commit author Arumi Studios, no AI attribution | partial | `CLAUDE.md` rule (K13) uses `226232558+arumiforge@users.noreply.github.com`, Fondasi uses `arumiforge@gmail.com`; no `.githooks/`, no commit-policy workflow; local `user.email` was `noreply@anthropic.com` | decided K452: keep noreply address, `commit-policy.yml` added in this PR, no local hook | S |
| Conventions (repo) | Conventional Commits in English | partial | `agent/WORKFLOW.md` "Git": Indonesian types `fitur`, `perbaikan`, `dokumen` and branch prefixes `fitur/`, `perbaikan/` | switch to `feat/fix/docs/chore/ci/refactor/test` | S |
| Conventions (repo) | Private, proprietary, `THIRD_PARTY_NOTICES.md` | partial | `LICENSE` ok (K138); no notices file; Hugeicons Pro and shadcn studio Pro licences (K418) not yet listed | declined (K451) | — |
| Conventions | Indonesian URL paths, English route names, tables and columns | partial | K431 says code identifiers and "routes in code" English; old app has Indonesian tables (K210); Fondasi: URL paths Indonesian, tables English | decide URL language | S |
| Conventions | Exports and imports (XLSX first, Indonesian headers, IDs as text, `Keterangan` sheet, dated file names, `Baris 12: …` errors) | partial | old exports are Indonesian (`app/Libraries/` Excel code, K413 dates) but not the full checklist | adopt as a design rule | M |
| Users see Indonesian | UI, emails, PDFs, file names, status labels, error pages | ok (plan) | K431 item 2; `bahasa-indonesia-plain` skill in `.claude/skills/` | keep; language files `id` first | – |
| Web baseline §1 | HTTPS, cookies, headers (CSP, HSTS, frame-ancestors), CSRF | missing | old app: Cloudflare + CodeIgniter filters; new stack has none | middleware in skeleton; CSP with Vite nonce | M |
| Web baseline §1 | Passwords argon2id, breached-password check, rate limits, Turnstile | partial | old app: Turnstile without library (K122), throttling; school accounts share one password (K420) | Laravel `Password::uncompromised()`, `RateLimiter`, Turnstile on public forms | M |
| Web baseline §1 | TOTP 2FA for staff, required for super admins | missing | not in K418–K427 | decide scope (platform admin, organiser roles, schools) | M |
| Web baseline §1 | Permission-based authorisation, ownership/scope checks | missing (plan) | K423 item 5: tiered roles per championship | permission keys scoped to championship; policies | L |
| Web baseline §1 | Dependency audit in CI | missing | `.github/workflows/uji.yml` has no audit step | `composer audit`, `npm audit --omit=dev` in the new CI | S |
| Web baseline §2 | Uploads: sniffed type, re-encoded images, random names, private storage | partial | old app stores payment proofs outside web root; new stack none | Laravel private disk + controller; image re-encode | M |
| Web baseline §3 | Personal data: purpose, masking NIK/NISN/phone, retention, privacy page | partial | K422: public profile hides NISN, NIK, full birth date; no retention rule; profiles are meant to be permanent | decide retention and masking; Kebijakan Privasi page | M |
| Web baseline §4 | Audit log, Indonesian, before/after, read-only | partial | old app has admin Riwayat per registration; no platform-wide log | audit module in design | M |
| Web baseline §5 | Identity fields (NIK checks, NISN/NPSN text, single names, phone `+628…`, WIB/WITA/WIT) | partial | old app treats NISN as 10 digits and masks it in the assistant (`app/Libraries/Asisten/TeksAsisten.php`); platform is nationwide (K423) so time zones matter | shared validation rules + per-championship zone | M |
| Web baseline §6 | Content before decoration, skeletons, LCP < 2.5 s | partial | old app lazy-loads Codex art | Inertia deferred props + skeleton components | M |
| Web baseline §7 | `/healthz`, structured logs without personal data, uptime monitor, maintenance page | partial | K119: old `/sehat` and uptime handled by owner | `/healthz` in skeleton; JSON logs | S |
| Web baseline §8 | Staging closed: Cloudflare Access, `noindex`, sandboxed mail/WA | missing (plan) | K419: separate staging server | Access app + header + mail catch-all | S |
| Web baseline §9 | Tests per permission and journey, reversible migrations on PostgreSQL 18 in CI | partial | K418 test stack; K430 PostgreSQL 18 in cloud | name in the CI task | S |
| Web baseline §10 | Kebijakan Privasi, Syarat Penggunaan, Kontak, 404/500, OG tags, offline drafts | partial | old app has 404/OG/WA contact, no privacy or terms page | public pages module | M |
| Web baseline §11 | Print A4 + F4, unique QR style, ≥128-bit tokens | partial | old Bukti PDF with QR (K425 item 6); A4 only | F4 option; QR design brief | M |
| Web baseline §12 | Visitor statistics with daily-salted hash | missing | none | optional public-pages task | S |
| UI | "Never" list, states, forms, 360 px, WCAG 2.2 AA, local formats, white label | partial | old app followed many items (K153 identity); K418 picks shadcn studio Pro + Hugeicons Pro instead of Lucide (K428) | adopt with icon substitution; white label per championship (K423 item 1) | M |
| Feedback | Tiers 0–5, placement, focus, result pages, no-JS fallback | partial | old app: toasts and confirm dialogs, not tiered | pick one placement; components in skeleton | M |
| Settings | Env first, panel second, standard names, "Diatur oleh server", encrypted secrets | partial | old app: AI keys encrypted in panel (K255); Midtrans and WA keys new (K425, K427) | settings module with precedence | M |
| Storage | VPS disk default, S3 optional, location rule for public institutions | missing (plan) | organisers may be dinas/KONI (K423) | decide default and provider rule | S |
| Server | `/opt/apps/<app>/`, `PORTS`, 127.0.0.1 only, compose per env, backups 14 days, restic, revision label, `check-app` | partial | K419: `sigrak-1`, images built on server; old app `milklife-produksi` on 8103 | name app folder and port; compose in skeleton | M |
| Shared data | Regions, schools, postal codes, athletics from `fondasi-sync` with `fondasi.lock` | partial | K428 chose 7 sets; nothing synced yet (`data/` holds old import data) | sync at pinned versions (below) | S |
| Agent workflow (repo) | `CLAUDE.md` + Fondasi pointer, `AGENTS.md`, progress, decisions, session skill | partial | `agent/PROGRESS.md`, `agent/DECISIONS.md` (K…), `agent/WORKFLOW.md` cover the same ground; no pointer block; `AGENTS.md` is Indonesian and Codex-only (K140) | keep own layout; add pointer block | S |
| Assets | Minified served copy, originals kept, hashed URLs, self-hosted libraries | ok (plan) | Vite hashes file names; K140/K211 already self-host | Hugeicons Pro tree-shaken; fonts self-hosted | – |
| AI assistant | Answer order, provider list with rotation and failover, limits, masking | partial | old Sobat MilkLife (K255, K306); K426 adds Gemini and Claude APIs beyond Fondasi's OpenAI-compatible list | adopt order, rotation, limits; adapt providers | M |
| Guides | `/panduan` per role, GitHub Docs anatomy, Markdown per module | partial | old Bantuan pages; no per-role guides | guides per module | M |
| Visual assets | `ai/` briefs, style guide, Codex workflow | partial | `design/` + `AGENTS.md` (K140, K150) serve the same purpose; style is MilkLife anime (K153), platform is neutral (K423) | decide layout and platform identity | S |
| School data, school admin, counselling, typing | Internal school app rules | n/a | lintasan.org holds athletes' registration data, not detailed school records | – | – |

Data sets at Fondasi b68fd7f (K428 choice in bold, others offered):

| Set | Version | Status | Use |
| --- | --- | --- | --- |
| **sekolah** | 2026-11-27 | ready | NPSN sign-up and matching (K420) |
| **wilayah** | 2026-02-13 | ready | championship region limits, addresses (K423) |
| **kodepos** | 2025-06-30 | ready | addresses |
| **atletik-nomor** | 2026-11-28 | ready (WA, O2SN, POPDA) | event catalogue |
| **atletik-kelompok-umur** | 2026-11-28 | partial (no PASI U14/U16 rule) | age-group presets; MilkLife's own rule stays (K425 item 1) |
| **atletik-hasil** | 2026-11-26 | ready (WA, O2SN) | rounding, wind, combined events, O2SN tables |
| **atletik-rekor** | 2026-11-27 | ready (PASI, WA) | comparison records (K422) |
| libur-nasional | 2026-09-15 | ready 2026–2027 | schedule warnings |
| tahun-ajaran | 2026-11-25 | complete | school year and grade per level (age group by level, K425) |
| batas-wilayah | 2026-06-15 | partial (Jawa Tengah) | maps of participants per region |

Questions for the user: asked in the interview; answers are recorded as K451–K459 in `agent/DECISIONS.md`.

Proposed first steps: (1) this PR: pointer block, commit hook and policy, English commit types, decisions;
(2) design session: security, personal data, roles, audit log, settings, storage, feedback and UI rules as chosen;
(3) skeleton session: data sync, CI with audit and commit policy, `/healthz`, headers, server compose and port.
