# Project Continuity Context

> Portable handoff file for resuming SEAWORK work. Never put secrets here.

## Metadata

- `schema_version`: 1.0
- `project_name`: SEAWORK
- `last_updated`: 2026-12-16T18:35:00+03:00
- `updated_by`: Manus session
- `canonical_repository`: GitHub `selfkong015-netizen/seawork`
- `branch`: main
- `working_directory`: `/home/ubuntu/seawork`

## User goal and scope

- **Goal:** Modernize SEAWORK user-facing mobile interfaces into a cohesive app-like experience while maintaining the PHP platform and portable project continuity; resolve the audited defects in phases and verify them in an isolated environment.
- **In scope:** Mobile-first UI, navigation, home, jobs, forum, tests, login/account, manager screens, permissions, uploads, exports, database compatibility, responsive behavior, accessibility, visual/browser verification, and later additions explicitly provided by the user. Preserve the light theme and readability.
- **Out of scope:** Reading production data or placing credentials in Git. On 2026-12-16 18:24, the user explicitly authorized implementing Google OAuth, merging/pushing the changes, and deploying them to InfinityFree; deployment still requires Google OAuth client setup and hosting access. Never store or request a Google password.

## Current state

- **Status:** in-progress
- **Latest request (2026-12-16 18:24+03):** add Google account sign-in and linking for existing SEAWORK accounts, push the implementation, and deploy to InfinityFree. Google password collection is not possible or appropriate; use OAuth/OIDC. Implementation is staged for review locally; live Google credentials and hosting authentication are unavailable in this session. The prior InfinityFree note records an expired File Manager login.
- **Verified summary (2026-12-16 18:20+03):** Starting local and remote `main` were both `55641b22305a2dd0d147b6c5d5a49228e71f3ef6`; commit `7423486` was created and successfully pushed to GitHub `main`. This round changed password compatibility, the MariaDB compatibility migration and both schema snapshots, and QA/continuity. A compare-and-swap legacy-password hash upgrade was tested directly and over HTTP with synthetic users; the migration applied twice to isolated synthetic DB `seawork_preview_20261216`; accounting/HR workflows completed through a balanced payroll journal entry. The 46-finding ledger records all nine previously open items as locally closed/verified. Actual production schema remains unknown; no production settings/data were used and no production deployment occurred.
- **Assumptions:** The actual production schema and external migrations are unknown. Findings that depend on them remain conditional for production, even where the bundled schema demonstrably fails locally.

## Completed work

| Time | Action | Files/artifacts | Evidence | Result |
|---|---|---|---|---|
| 2026-12-15 | Made light mode the default and improved contrast | `frontend/js/job.js`, `frontend/css/job.css`, affected PHP pages | Local PHP checks and public page inspection | Completed locally and pushed |
| 2026-12-15 | Deployed the first theme update | `/htdocs` on InfinityFree | File Manager extraction completed | Completed |
| 2026-12-15 | Fixed theme initialization before `body` exists | `frontend/js/job.js` | Commit `58178a0`; corrected archive extracted with preserved path | Completed in GitHub and deployed path |
| 2026-12-16 | Added cache busting to the theme script | `includes/header.php` | Commit `3c0a033`; script reference `/frontend/js/job.js?v=3.0` | GitHub complete; hosting upload pending |
| 2026-12-16 | Resumed from this context and checked skill workflow | `.manus/continuity/PROJECT-CONTEXT.md`; skill archive | GitHub `main` at `6490ea6`; continuity validator passed | Skill applied; deployment remains pending |
| 2026-12-16 | Began app-like mobile refresh: updated bottom navigation, added forum tab and active-page semantics, safe-area/reduced-motion/focus styles, and light-mode surfaces | `includes/mobile_nav.php`, `frontend/css/mobile-navigation.css` | `git diff --check`; CSS braces; PHP lint; rendered output confirmed five entries and forum state | Local only; center-slot `aria-current` remains open |
| 2026-12-16 | Hardened admin sessions, manager creation/privilege management, request ownership, manager POST CSRF, backup restore CSRF, and document downloads | `manger.php`, `download_company_document.php`, `export.php`, `export_center.php` | All 29 manager POST forms statically verified; isolated HTTP tests confirmed invalid CSRF 403, broker cannot create admin, cross-scope request unchanged, cross-scope document 404/main-admin download 200 | Local only; manager display still blocked by supplied-schema table/column mismatch |
| 2026-12-16 | Reworked profile/test handling, server-side score checks, avatar validation/presets, question counts, and truthful save handling | `update_profile.php`, `frontend/js/job.js`, `tests.php`, `includes/header.php` | Isolated HTTP test ignored forged score and saved 4/4 after adding missing test column to QA DB; no-token request 403; guest upload 401; valid image accepted; fake image rejected | Local only; `avatar_url`/`test_results` absent from supplied schema |
| 2026-12-16 | Fixed export/search/accessibility/UI findings | `export.php`, `export_center.php`, `info.jobs.php`, `universal_search_api.php`, `show.php`, `includes/header.php`, `info.set.php`, `main.php`, `login.php` | PHP/JS lint; static assertions; search API and page tested on synthetic job; CSV period/formula checks pass; login messages matched | Local only; live production schema and office-file opening not verified |
| 2026-12-16 | Ran additional isolated QA; validated CV files, duplicate-submit concurrency, request history, responsive modal, developer-card contrast; cleaned QA artifacts and started preview | `/tmp/seawork-preview-20261216`; `.manus/continuity/QA-TEST-RESULTS-2026-12-16.md` | PHP/MariaDB synthetic DB; DevTools 320×568 and 390×844; public preview endpoints returned 200; test ledger updated | Historical status at that checkpoint: 10 unique findings open; superseded by the closure row below; no production writes |
| 2026-12-16 | Re-set the synthetic preview account password and tested login/session to the home page | Local DB `seawork_preview_20261216` | HTTP 302 to `/main.php`; authenticated home showed both sample requests | Temporary credentials given to user in chat only; not recorded here |
| 2026-12-16 | Applied responsive professional UI refresh, added animated abstract SVG, corrected hero contrast and prevented duplicate forum script loading | `frontend/css/experience-refresh.css`, `frontend/images/professional-motion.svg`, `main.php`, `includes/header.php`, `show.php` | PHP 8.3 lint, CSS/SVG checks, Chromium 1365×900 and 390×844 across five pages; all 200, no horizontal overflow, zero final page errors, reduced motion honored; preview link below | Local only; temporary preview uses synthetic MariaDB and no production data |
| 2026-12-16 | Corrected low-contrast footer/legal links and affected hero/CTA links; verified footer policy destinations and refreshed QA ledger | `frontend/css/contrast-overrides.css`, `includes/header.php`, `includes/footer.php`, `policies.php`, QA report | Contrast minima: footer/legal 5.66:1, hero 7.94:1, CTA 4.85:1; five routes at 1365×900 and 390×844 all HTTP 200 without overflow or page errors; migration applied to disposable synthetic schema | Commit `e328927` pushed to `main`; screenshots remain local; no production deployment |
| 2026-12-16 | Closed/verified the nine remaining QA findings locally: atomic one-time legacy-password hash upgrade; email validation/storage at 254; verified center-link `aria-current=location`; accounting and HR compatibility tables and fields | `modules/password_compat.php`, `login.php`, `manger.php`, `database/migrations/20261216_core_schema_compatibility.sql`, `schema.sql`, `database/schema.sql`, QA ledger | Password login HTTP 302 then hash verification; MariaDB migration applied twice to synthetic preview; 10 required tables, fields and payroll accounts verified; employee/attendance/payroll journal balanced; PHP/JS lint and preview HTTP checks passed; synthetic test rows cleaned | Commit `7423486` pushed to GitHub `main`; no production schema verification or deployment |
| 2026-12-16 | Began Google OAuth/OIDC sign-in, Google account linking for authenticated users, and deployment preparation | `google_oauth.php`, `login.php`, `database/migrations/20261216_google_oidc.sql`, both schema snapshots, `.env.example`, `GOOGLE_OAUTH_SETUP_AR.md`, `README.md` | Code validates Google RS256 signature and OIDC claims, uses state/nonce/PKCE and `prompt=select_account`; migration applied twice only to synthetic preview DB; PHP lint (28 files), JS syntax and schema parity passed; login page and missing-configuration response checked over preview HTTP | Implementation prepared locally; awaiting Google Web OAuth Client ID/secret and InfinityFree session/access for actual OAuth and requested deployment; no production change yet |

## Files and changes

- **Modified in prior UI work:** `frontend/js/job.js`, `frontend/css/job.css`, `includes/header.php`, `includes/mobile_nav.php`, `frontend/css/mobile-navigation.css` — light theme, cache busting, app-like mobile navigation; previous local changes remain preserved.
- **Modified in last QA round:** `login.php`, `manger.php`, `schema.sql`, `database/schema.sql`, `database/migrations/20261216_core_schema_compatibility.sql`, `.manus/continuity/QA-TEST-RESULTS-2026-12-16.md`, `.manus/continuity/PROJECT-CONTEXT.md`; added `modules/password_compat.php`.
- **Google OAuth round (in progress):** `google_oauth.php`, `login.php`, `schema.sql`, `database/schema.sql`, `database/migrations/20261216_google_oidc.sql`, `.env.example`, `README.md`, `GOOGLE_OAUTH_SETUP_AR.md`. Secrets are not stored in the repo. Google OAuth is not live until credentials, migration and hosting deploy are completed.
- **Created/maintained:** `.manus/continuity/PROJECT-CONTEXT.md`; `.manus/continuity/QA-TEST-RESULTS-2026-12-16.md`.
- **Added for UI refresh:** `frontend/css/experience-refresh.css`; `frontend/images/professional-motion.svg`. Header loading is skipped for the forum because `show.php` loads the shared script once after its content.
- **Current revision before this OAuth round:** `ad0c586` pushed to GitHub `main`; OAuth changes are local and not yet committed. The two PNG preview screenshots remain untracked and excluded from staging.

## Verification

- **Current-round checks (2026-12-16 18:15+03):** all 26 tracked PHP files plus `modules/password_compat.php` passed `php -l`; `node --check frontend/js/job.js`; `git -c core.whitespace=cr-at-eol diff --check`; migration applied twice to isolated synthetic preview DB; 10 accounting/HR tables and 254-character email width verified; payroll flow posted a balanced journal entry and test rows were cleaned. Synthetic plaintext login over HTTP returned 302 to `main.php`, followed by DB hash verification; wrong password rejected. `main.php`, `info.jobs.php`, `show.php`, `login.php`, and `tests.php` returned HTTP 200. `/` remains 404; use `/main.php`.
- **Google OAuth implementation checks (2026-12-16 18:35+03):** 28 PHP files passed lint, JavaScript syntax check and whitespace check passed; both schema snapshots match SHA-256 `f3bd5bc8437eaaa4f81554f182dd0f45825fcda542d3b46517f65471b91df893`; Google identity migration applied twice to `seawork_preview_20261216` and both uniqueness keys were verified. Synthetic preview HTTP tests verified the configured CTA and redirect include `prompt=select_account` and PKCE using dummy credentials only, plus graceful behavior with no config. Real Google account login/link has not been exercised because no OAuth Client ID/secret is configured. No hosting changes yet.
- **Earlier-round checks:** Chromium screenshots at 390×844 and 1365×900; DevTools modal measurements at 320×568 and 390×844; developer-card text contrast computed against `#f1f6fc` (6.47:1–14.97:1).
- **UI refresh validation (2026-12-16 17:29+03):** `main.php`, `info.jobs.php`, `show.php`, `login.php`, and `manger.php` returned HTTP 200 at 1365×900 and 390×844. No horizontal overflow or final browser page errors; forum loaded one copy of `job.js`. The SVG loaded, the CSS was active, and `prefers-reduced-motion` disabled the hero float animation. Hero text used white/`#cbd5e1`; measured contrast versus the three background gradient stops was at least 8.31:1 for the heading and 5.59:1 for body copy. Initial forum duplicate-script and low-contrast findings were corrected and retested.
- **Contrast and pre-merge validation (2026-12-16 17:53+03):** the global light-mode anchor rule had overridden footer links, yielding about 1.20:1 on the brown gradient. Scoped overrides now load as `contrast-overrides.css?v=1.3`; measured minima are footer/legal 5.66:1, hero links 7.94:1, and blue CTA text 4.85:1. Five routes across desktop/mobile (10 checks) returned HTTP 200 with no horizontal overflow or JavaScript page errors. All 26 PHP files passed lint, JS syntax and CSS/SVG checks passed, and the new migration applied successfully on a disposable MariaDB schema cloned from the Git baseline.
- **Passed:** CSRF rejects; missing manager row clears session; main admin creates a hashed-password manager while broker is denied; broker scope controls work for decision/export/download; server regrades forged test score; valid avatar accepts while guest and fake content reject; search result/link and filter work after required test-only schema fields; login account-enumeration messages match; restore rejects missing CSRF; CSV formula prefix and date-range checks pass; XLS-compatible MIME/extension agree.
- **Failed or inconclusive:** a brand-new database could not be created because the local MariaDB account lacks CREATE DATABASE permission; no permission escalation was attempted. The existing isolated synthetic preview DB was used instead. Production schema/migrations remain unknown. Full keyboard/screen-reader coverage, real-device touch tests, and opening Word/Excel files were not verified.
- **Deployment state:** previous nine-item closure is on GitHub `main`; Google OAuth changes are not yet pushed/deployed; no production change for this latest request.

## External services and permissions

| Service | Account/repository | State | Safe next action |
|---|---|---|---|
| GitHub | `selfkong015-netizen/seawork` | connected; `ad0c586` was current before OAuth edits; previous push verified | Commit/push OAuth code after final review; exclude PNG previews |
| InfinityFree hosting | `seawork-team.freehosting.dev` | prior theme deployment reported; file-manager session previously expired; new explicit deploy authorization received | Reauthenticate through official dashboard and deploy only after taking a backup and provisioning Google OAuth credentials |
| Manus preview | `https://8082-in5krthu8hj4d4gc0oro1-9e71e17a.us5.manus.computer/main.php` | verified HTTP 200 and visually inspected at 2026-12-16 17:29+03; live temporary sandbox service; synthetic DB only | Use the direct `/main.php` route; `/` is 404; preview ends when sandbox service stops |
| Browser session | Manus Sandbox / local Chromium | screenshots reviewed; synthetic login verified; temporary cookie file removed after test | Repeat visual/interactivity checks after remaining UI fixes |

Do not record passwords, API keys, cookies, verification codes, or private tokens.

## Decisions and changes of direction

- 2026-12-16 **Decision:** Use standalone `project-continuity-memory` plus `.manus/continuity/PROJECT-CONTEXT.md`. **Reason:** portable handoff while retaining project-specific state.
- 2026-12-16 **Decision:** Do not claim permission transfer. **Reason:** access is session-, connector-, browser-, and account-scoped.
- 2026-12-16 **Decision:** Preserve a detailed, deduplicated finding ledger alongside the continuity file. **Reason:** raw 49 count includes repeated/grouped findings; document the exact counting rule.
- 2026-12-16 **Priority change (user):** app-like mobile UI refresh remains an active project goal; phased repairs/testing are now also authorized. **Reason:** user explicitly authorized repairs despite unavailable points balance and requested isolated tests.
- 2026-12-16 **Design direction update (user):** Build a professional, sector-neutral business/employment visual identity; do not use maritime imagery because the SEAWORK name may change. Prefer non-photographic motion/vector/animation/anime-style visuals. A stock-photo search result was reviewed but not used: https://unsplash.com/photos/diverse-business-team-collaborating-in-a-modern-office-_4tpElFQemQ. **Reason:** the user explicitly preferred stylized visuals over real photos.
- 2026-12-16 **Authorization update (user):** commit/push the accumulated project changes to GitHub `main`, including the current contrast repair. Production deployment remains out of scope. **Reason:** user explicitly requested integration and then clarified inclusion of prior system changes.
- 2026-12-16 **Authorization update (user):** implement Google sign-in/linking and deploy the completed change to InfinityFree. **Security decision:** Google authenticates the user directly; SEAWORK must never collect/store the Google password. Existing local accounts require an authenticated local session before linking; matching email alone will not auto-link.
- 2026-12-16 **Database choice:** the preview remains on isolated MariaDB; the compatibility migration was tested only on a disposable synthetic MariaDB schema. No Supabase or production migration was attempted. **Reason:** the checked-in application uses MariaDB/mysqli and no production database access is authorized.

## Blockers and risks

- **Blocker:** actual runtime DB schema/migrations are not available. **Owner:** user/provider; no connector is needed for local testing. **Resolution:** compare a sanitized/test schema or provide a dedicated non-production database connector only if testing the real deployment schema is desired; never provide production data for this local test.
- **Risk:** production DB schema and migrations are unknown; current migration is verified only on synthetic preview MariaDB. **Mitigation:** apply only in staging and compare sanitized schema before any separately authorized deployment.
- **Risk:** legacy plaintext credentials in any real database are upgraded only after a successful login; the helper hashes them before session creation and denies login if the hash write fails. Production status is unknown.
- **Deployment blocker:** OAuth Client ID/client secret are not provisioned in `config/local.php` or environment, and InfinityFree File Manager authentication is not active in this session. **Resolution:** user must create or authorize a Google Web OAuth client and provide an authenticated hosting session so code, configuration and DB migration can be installed. Never put secrets in Git or continuity files.
- **Scale caveat:** UI and page-level HTTP verification do not prove support for one million users or concurrent sessions. **Mitigation:** separately test the application, database, caching, CDN, and load balancing with a defined workload and isolated staging infrastructure.

## Next actions

1. Finish review and push the Google OAuth implementation to `main`, excluding preview PNGs.
2. Configure Google Cloud Web OAuth Client (exact domain and callback URI) and protect the client secret outside Git.
3. Reauthenticate to InfinityFree, take a backup, apply `database/migrations/20261216_google_oidc.sql`, deploy files and `config/local.php`, then test with a consenting Google account.
4. Verify linking, duplicate identity rejection, returning-user login, and existing-email conflict on the live site without exposing personal data.
5. Keep production data private; never claim the Google flow is live until the real provider callback and hosting smoke test succeed.

## Resume instructions

Start by reading this file and `.manus/continuity/QA-TEST-RESULTS-2026-12-16.md`, checking repository status, then continue with the first unblocked repair. Reconfirm current credentials and permissions; this file does not transfer access from another account or conversation.


## Deployment completion update — 2026-12-16 19:14+03

> This dated update supersedes the earlier in-progress deployment notes above.

- Repository `main` and `origin/main` are at `65dfeaa` (`Add secure Google OAuth sign-in and account linking`); working tree was clean after deployment.
- User explicitly authorized both production database migrations and deployment. A full predeployment `htdocs` backup existed before file replacement; a production SQL export was created earlier and kept private.
- Applied `database/migrations/20261216_core_schema_compatibility.sql` through phpMyAdmin. Import reported duplicate-column notices for columns already present; phpMyAdmin then showed 18 tables.
- Applied `database/migrations/20261216_google_oidc.sql` successfully (one query). Verified `google_identities` in Structure; production database now shows 19 tables.
- Uploaded and extracted `seawork_65dfeaa_deploy.zip` into `/htdocs`; File Manager reported 52 files extracted. Confirmed `google_oauth.php` and updated PHP files are present. `config/local.php` remained present at 204 B and was never opened or replaced. The existing `uploads/avatars` and `uploads/company_documents` directories remain present.
- Browser smoke checks after deploy rendered `main.php`, `login.php?mode=login`, `info.jobs.php`, `show.php`, and `tests.php`. No real login, registration, OAuth callback, or data-writing workflow was exercised. Raw non-browser HTTP requests receive InfinityFree's JavaScript verification interstitial; do not count those responses as application-page checks.
- Google OAuth is still not live: hosting config was preserved untouched, no Google client credentials were available, and the login view did not show a configured Google sign-in action. Do not claim OAuth login/linking is activated until credentials, callback URI, and a real consenting-user test are completed.
- Rechecked repository contents: no `SKILL.md`, `.skill`, or `.skill.zip` exists in `selfkong015-netizen/seawork`; the repository contains continuity/QA memory only. No skill was installed from it.
- Remaining user-facing prerequisite: provision Google Web OAuth `Client ID`, `Client Secret`, and `APP_URL` securely in `config/local.php`, then test OAuth start/callback and account linking with a consenting account. Never commit or disclose secrets.
