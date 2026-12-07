# Admin Panel Auto-Logout Fix Workflow

## Problem Summary
After installing Smart School v7.3 via the browser installer and logging into the admin panel (tested on Cloudways VPS `https://phpstack-1694570-6824343.cloudwaysapps.com/site/login`, with multi-domain support), clicking any admin menu item (such as **Settings** or **Addon**) immediately logged the user out and redirected to `site/login`:

1. Click **Settings** → `Auth::is_logged_in()` finds no `admin` session → saves `$_SESSION['redirect_to']` → redirects to `site/login`.
2. Log in → `Site::login()` redirects to `$_SESSION['redirect_to']` → **Settings** loads.
3. Click **Addon** (or another page) → session is lost again → redirected back to `site/login`.

## Root Causes
1. **Shared/unreliable `sess_save_path` (`sys_get_temp_dir()`)** in `application/config/config.php`:
   - Using the system temp directory (`/tmp`) on VPS/PHP-FPM environments can fail or lose session files due to `open_basedir`, permissions, or temp cleanup.
2. **`sess_regenerate_destroy = TRUE`** in `application/config/config.php`:
   - When concurrent requests or AJAX calls occur during session ID regeneration, the old session file is destroyed immediately while parallel requests still reference it, causing sudden logouts.
3. **Strict `cookie_secure` check** in `application/config/config.php`:
   - Behind SSL-terminating reverse proxies (such as Cloudways Nginx/Varnish), `HTTPS` may not be `'on'` even when `is_https()` detects HTTPS via proxy headers (`HTTP_X_FORWARDED_PROTO`, `HTTP_FRONT_END_HTTPS`).
4. **Missing `Cache-Control` no-cache headers on admin/auth responses**:
   - Reverse-proxy caches (like Cloudways **Varnish**) can cache `302` redirects to `site/login` or authenticated pages if `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` is not sent.
5. **Lingering `$_SESSION['redirect_to']`** in `application/controllers/Site.php`:
   - `$_SESSION['redirect_to']` was never unset after redirecting post-login.

## Changes Made
1. **`application/config/config.php`**
   - Kept `$config['base_url'] = '';` and `$config['cookie_domain'] = '';` so the application works dynamically on **any domain**.
   - Updated `$config['sess_save_path']` to use `APPPATH . 'cache/sessions'` (auto-created if missing, with safe fallback to `sys_get_temp_dir()`).
   - Changed `$config['sess_regenerate_destroy']` from `TRUE` to `FALSE`.
   - Aligned `$config['cookie_secure']` with `is_https()` so cookie security matches proxy/HTTPS detection consistently.
2. **`application/cache/sessions/.htaccess` & `application/cache/sessions/index.html`**
   - Added directory protection (`Require all denied` / `Deny from all`) so session files cannot be accessed over HTTP.
3. **`.gitignore`**
   - Ignored `application/cache/sessions/ci_session*` and `sess_*` files so live session data is never committed to Git.
4. **`application/libraries/Auth.php`, `application/core/MY_Controller.php`, `application/controllers/Site.php`**
   - Added `Auth::set_nocache_headers()` sending `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` and `Pragma: no-cache` on `Admin_Controller`, `Auth::is_logged_in()` redirects, and `Site::login()`.
   - Cleared `$_SESSION['redirect_to']` after redirecting in `Site::login()`.

## Deployment Notes (Cloudways / VPS)
- After pulling/deploying to the VPS, make sure `application/cache/sessions` is writable by the web server (`chmod -R 755 application/cache`).
- If Cloudways **Varnish** is enabled for the app, purge Varnish cache once after deploying (or add a Varnish exclusion rule for `/site/*` and `/admin/*` or cookie `ci_session` if needed).
