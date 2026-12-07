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
6. **Static `.css` requests overwriting `ci_session` cookie (the primary Cloudways / Nginx trigger)**:
   - On Nginx + Apache stacks (like Cloudways), Nginx strips `Cookie` headers on static file extensions (`.css`, `.js`, images, fonts).
   - Every admin page loads `theme.css` (a dynamic CodeIgniter route `theme/css`) and `backend/dist/css/all.min.css` (a missing file that fell through `.htaccess` to `welcome/show_404`).
   - Because CodeIgniter autoloads `session`, both `theme.css` and the missing `all.min.css` 404 saw no `ci_session` cookie, started a **new empty session**, and returned `Set-Cookie: ci_session=<empty_id>` — **overwriting the user's logged-in `ci_session` cookie on every single admin page load**.

## Changes Made
1. **`application/libraries/Session/MY_Session.php`**
   - Subclasses `CI_Session` (placed in `application/libraries/Session/` because CodeIgniter 3's `CI_Loader::_ci_load_stock_library()` loads `Session` from the `Session/` subdirectory) to skip starting a PHP session (and emitting `Set-Cookie`) on static asset extensions (`.css`, `.js`, images, fonts, `.map`), preventing `theme.css` / `fronttheme.css` or any static-asset request from overwriting `ci_session`.
2. **`application/views/layout/header.php`**
   - Removed the missing `backend/dist/css/all.min.css` `<link>` tag that was triggering a 404 → `welcome/show_404` → `site/userlogin` redirect on every admin page.
3. **`.htaccess`**
   - Kept `theme.css` and `fronttheme.css` routed to `index.php`, while excluding other missing static asset extensions from rewriting to `index.php` so they return a clean 404 without booting PHP.
4. **`application/config/config.php`**
   - Kept `$config['base_url'] = '';` and `$config['cookie_domain'] = '';` so the application works dynamically on **any domain**.
   - Updated `$config['sess_save_path']` to use `APPPATH . 'cache/sessions'` (auto-created if missing, with safe fallback to `sys_get_temp_dir()`).
   - Changed `$config['sess_regenerate_destroy']` from `TRUE` to `FALSE`.
   - Aligned `$config['cookie_secure']` with `is_https()` so cookie security matches proxy/HTTPS detection consistently.
5. **`application/cache/sessions/.htaccess` & `application/cache/sessions/index.html`**
   - Added directory protection (`Require all denied` / `Deny from all`) so session files cannot be accessed over HTTP.
6. **`.gitignore`**
   - Ignored `application/cache/sessions/ci_session*` and `sess_*` files so live session data is never committed to Git.
7. **`application/libraries/Auth.php`, `application/core/MY_Controller.php`, `application/controllers/Site.php`**
   - Added `Auth::set_nocache_headers()` sending `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` and `Pragma: no-cache` on `Admin_Controller`, `Auth::is_logged_in()` redirects, and `Site::login()`.
   - Cleared `$_SESSION['redirect_to']` after redirecting in `Site::login()` and called `session_write_close()` before post-login redirects so the session file is flushed before the browser follows the `302`.
   - Declared `protected $data = array();` on `MY_Controller` to prevent PHP 8.x `Indirect modification of overloaded property ...::$data` notices.
8. **`application/views/layout/header.php`, `application/views/layout/footer.php`, `application/views/layout/top_sidemenu.php`**
   - Guarded `$this->db->multi_branch` with `!empty($this->db->multi_branch)` in `header.php` and `footer.php` to avoid PHP 8.x `Undefined property: CI_DB_mysqli_driver::$multi_branch` warnings.
   - Deferred `mCustomScrollbar()` initialization in `top_sidemenu.php` to `$(function() { ... })` with `if ($.fn.mCustomScrollbar)` guards in `top_sidemenu.php` and `footer.php` so scripts in `header` never run before `footer.php` loads the plugin.

## Next / Follow-up Items
- Investigate `DataTables warning: table id=DataTables_Table_0 - Ajax error` (`https://datatables.net/tn/7`).
- Fix button hover styling where hovered buttons turn white text on white background.
- Continue work on the **AI Addon**.

## Deployment Notes (Cloudways / VPS)
- After pulling/deploying to the VPS, make sure `application/cache/sessions` is writable by the web server (`chmod -R 755 application/cache`).
- If Cloudways **Varnish** is enabled for the app, purge Varnish cache once after deploying (or add a Varnish exclusion rule for `/site/*` and `/admin/*` or cookie `ci_session` if needed).
- If deploying to a server where the database is already imported (skipping the web installer) and `application/controllers/install` is removed, ensure `$config['installed'] = true;` in `application/config/config.php` and configure your DB credentials in `application/config/database.php`. Leaving `$config['installed'] = false;` after deleting `application/controllers/install` causes an infinite redirect loop (`ERR_TOO_MANY_REDIRECTS`) between `/install/start` and `welcome/show_404` → `page/404-page` (or `site/userlogin`).
