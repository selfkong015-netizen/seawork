# Project Continuity Context

> Portable handoff file for resuming SEAWORK work. No credentials or secrets are stored here.

## Metadata

- `schema_version`: 1.0
- `project_name`: SEAWORK
- `last_updated`: 2026-12-16T13:39:20+03:00
- `updated_by`: Manus session
- `canonical_repository`: GitHub `selfkong015-netizen/seawork`
- `branch`: main
- `working_directory`: `/home/ubuntu/seawork`

## User goal and scope

- **Goal:** Maintain and deploy the SEAWORK PHP platform, with the light theme as the default and readable contrast, while preserving a portable record of all work so another conversation can resume safely.
- **In scope:** Theme behavior, contrast fixes, GitHub updates, InfinityFree deployment, browser verification, and continuity handoffs.
- **Out of scope:** Storing credentials or transferring permissions between accounts.

## Current state

- **Status:** in-progress
- **Verified summary:** The local project and GitHub `main` branch contain the light-theme changes. The theme script now guards against loading before `body` exists. The deployed `frontend/js/job.js` was updated with the corrected path-preserving archive. A cache-busting header update is committed locally and on GitHub but still needs to be uploaded to InfinityFree because the file-manager session expired.
- **Assumptions:** The InfinityFree hosting account and file-manager login remain available to the user.

## Completed work

| Time | Action | Files/artifacts | Evidence | Result |
|---|---|---|---|---|
| 2026-12-15 | Made light mode the default and improved contrast | `frontend/js/job.js`, `frontend/css/job.css`, affected PHP pages | Local PHP checks and public page inspection | Completed locally and pushed |
| 2026-12-15 | Deployed the first theme update | `/htdocs` on InfinityFree | File Manager extraction completed | Completed |
| 2026-12-15 | Fixed theme initialization before `body` exists | `frontend/js/job.js` | Commit `58178a0`; corrected archive extracted with the preserved path | Completed in GitHub and deployed path |
| 2026-12-16 | Added cache busting to the theme script | `includes/header.php` | Commit `3c0a033`; script reference is `/frontend/js/job.js?v=3.0` | GitHub complete; hosting upload pending |

## Files and changes

- **Modified:** `frontend/js/job.js` — default light theme, safe initialization, saved dark-mode preference respected.
- **Modified:** `frontend/css/job.css` — readable light-mode colors and final contrast layer.
- **Modified:** `includes/header.php` — cache-busting query `v=3.0` for the theme script.
- **Created:** `.manus/continuity/PROJECT-CONTEXT.md` — this portable handoff file.
- **Last relevant commit:** `3c0a033` — Bust theme script cache on deployed pages.
- **Uncommitted changes:** continuity file is newly created and must be committed after validation.

## Verification

- **Checks run:** PHP syntax checks on the affected PHP pages; public page content inspection; browser DOM and script-source checks; InfinityFree File Manager extraction progress.
- **Passed:** GitHub push to `main`; theme archive extraction; deployed `job.js` source contains the safe `body` guard.
- **Failed or inconclusive:** Existing browser tab continued to use a cached script URL before the `v=3.0` header change was deployed.
- **Deployment state:** `https://seawork-team.freehosting.dev` is reachable. Final cache-busting package is prepared but not yet uploaded after the File Manager authentication session expired.

## External services and permissions

| Service | Account/repository | State | Safe next action |
|---|---|---|---|
| GitHub | `selfkong015-netizen/seawork` | connected and pushed | Commit and push this continuity file |
| InfinityFree hosting | `seawork-team.freehosting.dev` | site reachable; file manager session expired | User signs into the official InfinityFree dashboard and reopens Online File Manager |
| Browser session | Manus sandbox | public browsing available; file-manager authentication expired | Reauthenticate without sharing credentials in chat |

Do not record passwords, API keys, cookies, verification codes, or private tokens.

## Decisions and changes of direction

- 2026-12-16 **Decision:** Use a standalone `project-continuity-memory` skill plus a project-local `.manus/continuity/PROJECT-CONTEXT.md`. **Reason:** The skill is reusable, while the project file carries SEAWORK-specific state.
- 2026-12-16 **Decision:** Never promise transfer of absolute permissions. **Reason:** Permissions are session-, connector-, browser-, and account-scoped.
- 2026-12-16 **Decision:** Attach the updated continuity file in every task handoff or final response. **Reason:** The user wants the current project memory available directly in each conversation.

## Blockers and risks

- **Blocker:** InfinityFree File Manager requires reauthentication. **Owner:** user. **Resolution:** Sign in through the official InfinityFree dashboard, then reopen Online File Manager.
- **Risk:** A browser cache can show the old theme script. **Mitigation:** Deploy `includes/header.php` with `job.js?v=3.0`, then verify in a fresh tab.

## Next actions

1. Reauthenticate InfinityFree File Manager without sending credentials in chat.
2. Upload and extract `/home/ubuntu/seawork-theme-final.zip` into `/htdocs`.
3. Open the public site in a fresh tab and verify `localStorage.theme`, `html.light-mode`, `body.light-mode`, and readable light-mode colors.
4. Commit and push this continuity file to the SEAWORK repository.
5. Package and save the `project-continuity-memory` skill, then use this file for future resumes.

## Resume instructions

Start by reading this file, checking repository status and the listed evidence, then continue with the first unblocked action. Reconfirm current credentials and permissions; this file does not transfer access from another account or session.
