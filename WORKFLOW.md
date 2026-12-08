# Project Processing Workflow

Read this file first in any new chat so we never lose track.

## Ownership & Support
- **Owner:** Aarif (Founder of **codemeonline**)
- **Website & Support:** `https://codemeonline.in` — all customer support requests, update/download links, and licensing must point to `codemeonline.in` (replace any old author/Envato/QDOCS links).

## Folder Layout
- `work on this/` — Paste **one** project folder here at a time to check and wire up (move it out manually when done).
- `LicenseServer/` — Backup of the Cloudflare Worker (`worker-standalone.js`) deployed on `codemeonline.in`.

## License Server (`codemeonline.in`)
- **Endpoint:** `https://codemeonline.in/api/verify` (Cloudflare Worker, `POST` or `GET` with `code` and `domain`).
- **Localhost / Docker rule:** `localhost`, `127.0.0.1`, `host.docker.internal`, `*.local`, `*.localhost`, `*.test` only check that `code` is in `LICENSES` (no domain lock).
- **Live domain rule:** Checks both `code` and `domain` against `LICENSES` (unless set to `'*'`).
- **How to add a key:** Cloudflare Dashboard → Workers & Pages → Worker → **Edit code** → add `'CODE': 'domain.com'` (or `'*'`) inside `LICENSES` → **Deploy**.

## Standard Steps for Each Project in `work on this/`
1. **Locate** licensing, update, and install verification files (read-only first).
2. **Security scan** for backdoors, webshells, dangerous execution calls (`eval`, `exec`, `shell_exec`, `system`, etc.), suspicious outbound URLs, and zip-bomb / zip-slip risks.
3. **Wire to `codemeonline.in`** (with user confirmation) to replace dead/Envato checks with `https://codemeonline.in/api/verify`, redirect update/download links to `https://codemeonline.in`, and point support/branding links to `codemeonline.in`.
4. **Log** the finished project in the table below (user moves the folder out of `work on this/` manually).

## Completed Projects
| Project | Status | Notes |
|---|---|---|
| `WaDesk` (`v1.9.0`, build `25`) | Ready (in root `WaDesk/`) | Wired `Licence.php`, `config/license.php`, `InstallController.php`, `UpdaterService.php`, and install/update Blade views to `codemeonline.in/api/verify`. Security scan clean. Don't apply old `Update/update_1.2`–`1.9` ZIPs. |
| `Addons/unofficial-api` (`v1.0.0`) | Ready (in `Addons/`) | Security scan clean. Zip and upload in Admin → Extensions (uses `codemeonline.in`). |
| `Instagram/Instagram/addoninstagram.zip` (`v1.1.0`) | Ready (in `Instagram/`) | Security scan clean (`52` entries, `0.48 MB`, `0` Envato/backdoor hits). Upload in Admin → Extensions. |
| `Smart School` (`codecanyon-19426018`) | Ready (in `work on this/`) | Security scan clean (`0` backdoors). Wired `Auth.php`, `Admin.php` to `codemeonline.in/api/verify`; `Updater.php` + updater/addon/certificate views redirect updates & support to `codemeonline.in`. |
| `Smart School v7.3 Upgrade` (`smart_school_src_v7.3/`) | **In Progress — Phase 2 Ready** | See `SMART_SCHOOL_UPDATE_AND_FEATURE_PLAN.md` for the 4-phase roadmap. **`smart_school_src/`** is the clean v7.2 baseline with all Phase 1 fixes applied (SQLi, upload whitelist, path traversal, RBAC, hashing/randomness, cookie/session hardening, `MY_Controller` lazy-loading, chat search/polling + `session_write_close()`, and 13 PHP 8.2 syntax fixes across `libraries/` & `views/` — `1,508` files scanned, `0` syntax errors). **`smart_school_src_v7.3/`** is the new copy for building Phase 2 (New Addons), Phase 3 (Admin In-App Installer & Licensing), and Phase 4 (Final Packaging & Install). |
| `Licensebox-license-manager` (`v1.7.2`) | Ready (in `work on this/`) | Security scan clean (`0` backdoors). Wired `core_init.php` (`L1c3n5380x4P1`) and `install/install.php` to `codemeonline.in/api/verify` (`product: 'licensebox'`); added `LICENSEBOX_LICENSES` to `LicenseServer/worker-standalone.js`; updated support/download/branding links in `install/` and views to `codemeonline.in`. |
| `smart_school_addon_bundle_pack` (11 addons) | Ready (in `work on this/`) | Security scan clean (`21` ZIPs, `0` PHP backdoors/webshells, `0` Zip-Slip). No separate Envato/QDOCS license endpoints inside addons—all checks route through Smart School's `Auth.php` (`addonchk()` & `multiupdate()`), already wired to `codemeonline.in/api/verify`. Upload `installer/*.zip` via **Admin → Addons**. |

## Next Session (Resume Here — Smart School v7.3)
- **Done (`main` @ `a84219d6`):**
  - Slim 2-step **System Updater** (`System_updater.php`, `admin/Updater.php`, `admin/updater/index.php`) with server readiness check, allowlisted R2/GitHub/codemeonline.in fetch, 1-click Backup + Install + Migrate + Finalize, and Rollback.
  - **Classic / Modern Portal** switcher in **System Settings → Backend Theme** (`Schsettings.php`, `backendtheme.php`, `Customlib.php`, `header.php`, `backend/dist/css/modern-admin.css`).
- **Tomorrow Morning:**
  1. User will provide **UI mockup files** for the Modern Portal admin theme.
  2. Rebuild `modern-admin.css` (and any minimal layout/view polish needed) to match the mockups cleanly without breaking Smart School modules.
  3. Test Updater + Modern Theme on Cloudways, and move untracked `worker-standalone.js` out of the repo root.

