# Smart School — Updating, Licensing & New Feature Plan

## 1. Current Status & Tracking
- **Status**: Planning & Architecture phase (no code changes made yet).
- **What we have in this workspace**:
  - `smart_school_src/` — Core Smart School PHP (CodeIgniter) web application.
  - `smart_school_addon_bundle_pack/` — 11 existing addons (used as our blueprint for how addons & installers work).
  - `smart-school-admin-teacher-app/` & `smart-school-android-app-mobile-application-v5.0/` — Mobile apps & `staff_mobile_api_src/`.

---

## 1.5 Execution Order (4-Phase Roadmap)
We will execute the work strictly in this order:

1. **Phase 1 — Security Hardening & Performance Optimization (First)**
   - Fix all Critical/High/Medium security issues from Section 6 (`SEC-001` to `SEC-012`: SQL injections, file upload validation, RBAC & path traversal, CSRF, cookie/session hardening, XSS escaping, weak hashing/randomness).
   - Fix core performance bottlenecks (`PERF-001` to `PERF-005`: lazy-load models/languages in `MY_Controller`, session locking, chat search debounce & polling optimization, `SELECT *` cleanup, indexed search).
   - Apply Core System Updates (`7.2 → 7.3`: PHP 8.1–8.3 & MySQL strict-mode compatibility, and the Built-in Chat search/duplicate-name fix).
2. **Phase 2 — New Addons Development**
   - Build self-contained PHP (CodeIgniter) addons following Section 5 Architecture Rules, starting with **Priority 1** (Exam Seating Plan & Hall Ticket Generator, Google & Apple Sign-In SSO, BYOK AI Assistant), then Priority 2+.
   - Test each addon independently on a staging copy.
3. **Phase 3 — Admin In-App Installer, Addon Store & License Auto-Updater**
   - Unlock custom `product_id`s in `Addons_model.php` / `addons` table.
   - Build the **Central License & Update Server** (`verify_license`, `check_update`, `download_update`).
   - Build the **In-App Admin UI**: License Activation screen, In-App Addon Store tab (1-click **Install** / **Buy**), Pre-Update Health Check, One-Click Auto-Updater with automatic backup & **1-click Rollback**, plus manual ZIP fallback.
4. **Phase 4 — Final Packaging, Staging Verification & Installation (Last)**
   - Package the hardened core (`7.3`) and tested addon ZIPs.
   - Run full end-to-end installation & upgrade tests via the Admin In-App Installer on staging (fresh install + `7.2 → 7.3` upgrade + addon install/uninstall + rollback test).
   - Roll out final installation packages to live customer schools.

---

## 2. Core System Updates (`7.2 → 7.3` & Maintenance)
- **Bug Fixes & Stability**: Find and fix bugs in core flows without breaking existing features.
- **PHP & Database Compatibility**:
  - Upgrade compatibility for newer **PHP versions (8.1 / 8.2 / 8.3)** (fix deprecated functions, `null` handling, third-party library quirks).
  - Upgrade compatibility for newer **MySQL / MariaDB** (strict mode `INSERT` defaults, `GROUP BY` queries).
- **Unlock Custom Addons in Installer**:
  - Update `Addons_model.php` / `addons` table so Smart School accepts our new custom `product_id`s (20+ addon catalog) cleanly.
- **Built-in Chat Fix (Search & Duplicate Names)**:
  - Update `Chatuser_model.php` & chat views so users can search by **Admission No / Staff ID / Email** (not just name), and show **Class, Section, Admission No / Staff ID & Role** in both the search dropdown and chat contact list so duplicate names (e.g., 3 students with the same name) are easy to tell apart.
- **Safety Rule**: Always test updates on a staging/backup copy with error logging enabled before pushing to live customer schools.

---

## 3. License Verification & Auto-Updater System (In-App)
Goal: Customers shouldn't have to manually download/upload ZIPs via cPanel/FTP. Everything happens inside their Smart School dashboard if their license is valid.

### How It Will Work
1. **Your Central License & Update Server (Hosted by you)**:
   - Stores customer **License Keys**, allowed **Domain**, active **Plan/Expiry**, and **Update/Addon ZIPs**.
   - Simple API endpoints:
     - `verify_license`: Checks if key + domain is valid.
     - `check_update`: Returns latest available version (e.g., `7.3`) and changelog.
     - `download_update`: Serves the update/addon ZIP only if the license is verified.
2. **Inside Customer's Smart School App**:
   - **License Activation Screen**: Customer enters their License Key once.
   - **In-App Addon Store Tab**: Browse all addons; click **Install** (if unlocked) or **Buy / Unlock**.
   - **Pre-Update Health Check**: Checks PHP version, MySQL version, folder permissions, and disk space before updating.
   - **One-Click Auto-Updater & Rollback**: Automatically backs up touched files, downloads the ZIP, extracts new files, runs `db.sql`, and allows **1-click Rollback** if anything goes wrong.
   - **1-Click Support Diagnostic Bundle**: Exports error logs + PHP/DB versions (without passwords) for fast debugging.
   - **Fallback**: Keep a manual ZIP upload option in case a school's hosting blocks outgoing downloads.

---

## 4. New Addons & Feature Roadmap

### Priority 1 — Build First
1. **Exam Seating Plan & Hall Ticket Generator**
   - Define exam rooms/halls, rows, and seats per bench (1/2/3).
   - Smart anti-cheating auto-seating (mix classes/sections) + manual seat swap.
   - Printable room seat maps & door lists for invigilators.
   - Bulk PDF Hall Tickets / Admit Cards (photo, roll no., timetable, room/seat, optional QR/barcode, optional unpaid-fee lock).
2. **Google & Apple Sign-In (SSO) Addon**
   - **Continue with Google** & **Continue with Apple** on login screen (plus mobile API support).
   - Matches verified email to existing Staff/Student/Parent accounts; link/unlink in profile; Admin settings for Client IDs/Secrets.
3. **BYOK AI Assistant Addon ("Chat to Do All Admin/Teacher Work")**
   - Schools plug in **their own** OpenAI / Gemini / Claude API key (so **they pay their own AI token bill**, \$0 cost to you).
   - Staff chat in plain English (e.g., *"Draft fee reminders for unpaid Class 8 students"*, *"Generate 20 Class 7 science MCQs"*, *"Write report card remarks"*) with a **Confirm before Save/Send** safety step.

### Priority 2 — Next Wave
4. **Live Bus GPS Tracking & Check-In Alerts (Free Map + Google Maps BYOK)**
   - Driver/attendant phone sends live GPS during a trip; parents see the bus on a map + get boarding/drop-off/5-min-away alerts.
   - Supports **100% Free OpenStreetMap (Leaflet)** out of the box, OR the school can plug in their own **Google Maps API Key**.
5. **Visitor & Student Gate Pass Addon** *(Easy)* — Visitor log + early-leave student gate pass with slip/thermal print.
6. **Staff Leave & Substitute Teacher Manager** *(Easy–Medium)* — Shows affected classes on leave and assigns a free substitute in 1 click.
7. **School Canteen / Tuck Shop & Student Wallet** *(Medium)* — Parent wallet top-up + QR/ID scan at canteen.
8. **Inventory / Uniform & Book Store Sales** *(Medium)* — School store POS, stock tracking, and receipt printing.

### Priority 3 — Future Catalog (Expanding to 50–60 Addons: "No Other Software Needed")

The goal is for a school to say *"everything we need is inside Smart School ERP"*—replacing separate tools like Tally/QuickBooks, admission CRMs, helpdesks, and Excel sheets.

#### A. Admissions & CRM (Replaces Separate Admission/Lead Tools)
- **Admission Enquiry & Lead Pipeline** (Follow-up reminders, counselor assignment, source ROI)
- **Online Entrance Exam & Merit List Generator**
- **Referral & Sibling Discount Tracker**

#### B. Finance, Accounting & Payroll (Replaces Tally / QuickBooks / Excel)
- **Full Double-Entry Accounting** (Ledgers, Balance Sheet, Profit & Loss, Trial Balance)
- **Automated Staff Payroll, Tax/PF/TDS & Payslip Generator**
- **Vendor, Purchase Order & Expense Approval Workflow**
- **Auto Bank Reconciliation & Multi-Gateway Webhooks**
- **Scholarship & Fee Concession Approval Workflow**
- **Scheduled Fee-Due & Late-Fine Auto-Reminders**

#### C. Academics, Exams & AI (Replaces Separate LMS / Grading Tools)
- **Auto-Timetable Generator & Conflict Checker**
- **AI Lesson Plan, Question Bank & Worksheet Generator**
- **OMR Sheet Scanner & Auto-Grading** (MCQ tests)
- **Academic Calendar & Syllabus Progress Tracker**
- **Lab & Practical Exam Marks + Equipment Log**
- **Remedial / Extra Class & Doubt-Clearing Scheduler**
- **Student Achievement & Portfolio Timeline**

#### D. HR & Staff Operations
- **Staff Appraisal, KPI & Performance Review**
- **Staff Document Expiry & Compliance Alerts** (Contracts, police verification, visas)
- **Teacher Training, Workshop & Certification Tracker**

#### E. Campus, Hostel & Security
- **Biometric / RFID Attendance Bridge**
- **QR-Verified Certificates** (TC, Bonafide, Character with online QR check)
- **Hostel Room Allocation & Mess / Meal Billing**
- **Medical / Sick Bay & Health Records**
- **School Asset & Maintenance Helpdesk**
- **Facility / Auditorium / Computer Lab Booking Calendar**
- **Smart ID Card Designer & Bulk PVC Print Export**
- **Lost & Found Portal**

#### F. Parent Engagement, Events & Reporting
- **PTM (Parent-Teacher Meeting) Slot Booking**
- **Digital Circulars with Parent Read Receipts**
- **Parent ↔ Teacher Live Chat (with Office-Hours Control)**
- **Digital Consent & E-Signature Forms** (Field trips, policies)
- **School Campaigns, Donations & Event Ticketing**
- **Custom Drag-and-Drop Report Builder** (Export any data to Excel/PDF)
- **School Magazine / Newsletter & Photo Gallery Builder**

---

## 5. Architecture Rules
- **Build addons in PHP (CodeIgniter)** so they run on every customer's standard cPanel/shared hosting.
- **Keep addons self-contained** (own controllers, views, config, `db.sql`) so they don't overwrite core files or clash with other addons.
- **Go / Rust** only if we ever build a separate external cloud microservice (e.g., high-volume GPS bus tracking or hardware/queue workers).

---

## 6. Main Web Codebase Audit Findings (`smart_school_src/` — Read-Only Scan)

> Scanned **only** `smart_school_src/` (skipped mobile apps and third-party vendor directories). No source code was modified.

### 📂 Scan Tracker
- [x] `index.php` & `application/config/`
- [x] `application/core/` & `application/hooks/`
- [x] `application/libraries/` & `application/helpers/`
- [x] `application/models/`
- [x] `application/controllers/`
- [x] `application/views/` & `backend/js/`
- [x] `application/controllers/install/database.sql`

### 🔴 Critical & High Security Findings
| ID | File Path & Line(s) | Vulnerability Type | Details & Impact |
| :--- | :--- | :--- | :--- |
| SEC-001 | `smart_school_src/application/models/Chatuser_model.php:28` + `application/controllers/admin/Chat.php:164,173` | **SQL Injection** | `searchuser()` passes `$this->input->post('keyword')` directly into raw SQL `LIKE '%" . $keyword . "%'` without `$this->db->escape_like_str()` or bindings. |
| SEC-002 | `smart_school_src/application/models/Onlinestudent_model.php:502,514,520,527,534,545`, `Classteacher_model.php:82`, `Resume_model.php:304`, `Route_model.php:191,197` | **SQL Injection (Raw Concatenation)** | Multiple raw `$this->db->query(...)` calls concatenate `$email`, `$reference_no`, `$id`, `$value`, `$status`, `$student_id`, `$class_id` directly into SQL strings without bindings or escaping. |
| SEC-003 | `smart_school_src/application/libraries/Media_storage.php:18-55` | **Unrestricted File Upload** | `Media_storage::fileupload()` moves `$_FILES[$media_name]` using `basename($original_name)` with **no file extension whitelist or MIME validation** inside the helper (relies entirely on each caller validating first). |
| SEC-004 | `smart_school_src/application/controllers/admin/Admin.php:751-767` | **Missing RBAC & Path Traversal (DB Backup)** | `downloadbackup($file)` has **no** `$this->rbac->hasPrivilege()` check (unlike `dropbackup()`), and both `downloadbackup($file)` and `dropbackup($file)` concatenate `$file` into `./backup/database_backup/` without `basename()`. |
| SEC-005 | `smart_school_src/application/controllers/user/Onlineexam.php:271-278` | **Path Traversal (File Download)** | `downloadattachment($doc)` reads `./uploads/onlinexam_images/" . $doc` without `basename()` or directory boundary checks. |
| SEC-006 | `smart_school_src/application/config/config.php:444` | **CSRF Disabled Globally** | `$config['csrf_protection'] = FALSE;` leaves all state-changing forms and AJAX endpoints vulnerable to Cross-Site Request Forgery. |

### 🟠 Medium & Low Security Findings
| ID | File Path & Line(s) | Vulnerability Type | Details & Impact |
| :--- | :--- | :--- | :--- |
| SEC-007 | `smart_school_src/application/config/config.php:319,379,399,400` | **Weak Cookie & Config Flags** | `cookie_httponly = FALSE` (cookies readable by JS), `cookie_secure = FALSE`, `sess_regenerate_destroy = FALSE`, and `encryption_key = ''` (empty). |
| SEC-008 | `smart_school_src/application/libraries/Auth.php:122` | **Weak Password Hashing (Reset)** | `Auth::reset_password()` hashes the reset password with `sha1($new_password)` instead of `password_hash()`. |
| SEC-009 | `smart_school_src/application/libraries/Role.php:25,36` | **Weak Randomness (`rand()`)** | Uses `rand()` instead of `random_int()` / `random_bytes()` for password/token generation. |
| SEC-010 | `smart_school_src/application/views/student/*.php` | **Missing Output Escaping (XSS)** | Only 1 occurrence of `html_escape` / `htmlspecialchars` found across `views/student/*.php`; user-supplied fields are echoed directly in views. |
| SEC-011 | `smart_school_src/application/controllers/admin/Onlinestudent.php:486` | **Open Redirect** | Uses `redirect($_SERVER['HTTP_REFERER'])` without validating the host/origin. |
| SEC-012 | `smart_school_src/application/controllers/admin/Addons.php:127,142` | **Missing RBAC on Install/Uninstall** | `Addons::index()` checks `hasPrivilege`, but `install()` and `uninstall()` do not check `$this->rbac->hasPrivilege()`. |

### 🐢 Slow / Bad Performance Patterns Found
| ID | File Path & Line(s) | Bottleneck Type | Bad Pattern Observed & Why It Slows the App |
| :--- | :--- | :--- | :--- |
| PERF-001 | `smart_school_src/application/core/MY_Controller.php:19-23,41-46` | **Bloated Base Constructor** | `MY_Controller::__construct()` eagerly loads **115+ models**, 10+ libraries, and scans/loads all language files via `directory_map()` on **every single request** (including lightweight AJAX & 2s chat polling). |
| PERF-002 | `smart_school_src/application/config/config.php:372` | **File-Based Session Locking** | `$config['sess_driver'] = 'files';` causes concurrent AJAX requests or long PDF/CSV exports from the same user to block each other. |
| PERF-003 | `smart_school_src/application/views/admin/chat/chat.php:162,259,532` | **Unthrottled Keyup & 2s Polling** | `keyup` on `.search-query` fires an AJAX DB search on every keystroke with no debounce, and `setInterval(getChatsUpdates, 2000)` polls the server every 2 seconds while chat is open. |
| PERF-004 | `smart_school_src/application/models/*.php` | **Over-Fetching (`SELECT *`)** | `$this->db->select('*')` appears **118 times** across models, fetching unused columns on large tables. |
| PERF-005 | `smart_school_src/application/models/Chatuser_model.php:28` | **Leading-Wildcard `LIKE`** | `LIKE '%keyword%'` forces full table scans on `staff` and `students` tables, bypassing indexes. |

### 🚀 Good / Fast Patterns Observed
| ID | File Path & Line(s) | Area | Good Practice Observed |
| :--- | :--- | :--- | :--- |
| GOOD-001 | `smart_school_src/index.php:57,82` | **Error Handling** | `ENVIRONMENT` is set to `'production'` with `display_errors = 0`, preventing stack-trace leaks in production. |
| GOOD-002 | `smart_school_src/application/config/autoload.php:130` | **Autoload Config** | `$autoload['model']` is empty (though `MY_Controller.php` overrides this benefit by loading models manually). |
| GOOD-003 | `smart_school_src/application/libraries/Enc_lib.php:26-31` | **Password Hashing** | Uses `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()` for standard user authentication. |
| GOOD-004 | `smart_school_src/application/models/*.php` | **DB Transactions** | `trans_start()` is used **290 times** across models to protect multi-step database writes. |
| GOOD-005 | `smart_school_src/application/controllers/install/database.sql` | **Schema Indexing** | Contains **257 `ADD KEY` index definitions** across core tables. |
