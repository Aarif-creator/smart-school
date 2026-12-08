<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class System_updater
{
    /** @var CI_Controller */
    protected $CI;

    /** @var string */
    protected $backup_root;

    /** @var string */
    protected $staging_root;

    /**
     * Paths relative to FCPATH that must NEVER be overwritten during update.
     *
     * @var array
     */
    protected $protected_paths = array(
        'uploads/',
        'application/cache/',
        'application/config/database.php',
        'application/config/config.php',
        '.htaccess',
        '.env',
        '.git/',
        'backup/',
        'manifest.json',
        'update.sql',
    );

    /**
     * Directories excluded when creating a code backup ZIP.
     *
     * @var array
     */
    protected $backup_excludes = array(
        'uploads/',
        'application/cache/',
        '.git/',
        'backup/',
        'node_modules/',
    );

    public function __construct()
    {
        $this->CI           = &get_instance();
        $this->backup_root  = APPPATH . 'cache/backups/';
        $this->staging_root = APPPATH . 'cache/update_staging/';
    }

    /**
     * Ensure protected backup/staging directories exist with .htaccess protection.
     */
    public function ensure_directories()
    {
        foreach (array($this->backup_root, $this->staging_root) as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $htaccess = $dir . '.htaccess';
            if (is_dir($dir) && !file_exists($htaccess)) {
                @file_put_contents(
                    $htaccess,
                    "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n"
                );
            }
            $index = $dir . 'index.html';
            if (is_dir($dir) && !file_exists($index)) {
                @file_put_contents($index, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>\n");
            }
        }
    }

    /**
     * Pre-flight readiness check before any update action can run.
     *
     * @return array
     */
    public function preflight_check()
    {
        $this->ensure_directories();

        $checks     = array();
        $all_passed = true;

        // 1. PHP Version
        $php_ok   = version_compare(PHP_VERSION, '7.4.0', '>=');
        $checks[] = array(
            'key'     => 'php_version',
            'label'   => 'PHP Version (>= 7.4)',
            'status'  => $php_ok ? 'pass' : 'fail',
            'detail'  => 'Current: PHP ' . PHP_VERSION,
            'fix'     => $php_ok ? '' : 'Upgrade PHP to 7.4 or 8.x on your hosting control panel.',
        );
        if (!$php_ok) {
            $all_passed = false;
        }

        // 2. ZipArchive extension
        $zip_ok   = class_exists('ZipArchive');
        $checks[] = array(
            'key'    => 'zip_ext',
            'label'  => 'PHP ZipArchive Extension',
            'status' => $zip_ok ? 'pass' : 'fail',
            'detail' => $zip_ok ? 'Enabled' : 'Missing',
            'fix'    => $zip_ok ? '' : 'Enable the php-zip extension in PHP settings.',
        );
        if (!$zip_ok) {
            $all_passed = false;
        }

        // 3. cURL extension
        $curl_ok  = function_exists('curl_init');
        $checks[] = array(
            'key'    => 'curl_ext',
            'label'  => 'PHP cURL Extension',
            'status' => $curl_ok ? 'pass' : 'fail',
            'detail' => $curl_ok ? 'Enabled' : 'Missing',
            'fix'    => $curl_ok ? '' : 'Enable php-curl to verify licenses and fetch remote packages.',
        );
        if (!$curl_ok) {
            $all_passed = false;
        }

        // 4. Database connection
        $db_ok = false;
        if (isset($this->CI->db)) {
            $q     = @$this->CI->db->query('SELECT 1 AS ok');
            $db_ok = ($q !== false);
        }
        $checks[] = array(
            'key'    => 'db_conn',
            'label'  => 'Database Connection',
            'status' => $db_ok ? 'pass' : 'fail',
            'detail' => $db_ok ? 'Connected' : 'Unable to query database',
            'fix'    => $db_ok ? '' : 'Check application/config/database.php credentials.',
        );
        if (!$db_ok) {
            $all_passed = false;
        }

        // 5. Backup & staging directory writability
        $backup_ok = is_dir($this->backup_root) && is_writable($this->backup_root)
            && is_dir($this->staging_root) && is_writable($this->staging_root);
        $checks[]  = array(
            'key'    => 'backup_dir',
            'label'  => 'Backup & Staging Directory Writable',
            'status' => $backup_ok ? 'pass' : 'fail',
            'detail' => $backup_ok ? 'application/cache/backups/ is writable' : 'Not writable',
            'fix'    => $backup_ok ? '' : 'Run chmod -R 755 application/cache and ensure web server ownership.',
        );
        if (!$backup_ok) {
            $all_passed = false;
        }

        // 6. Application root & controllers writability
        $root_ok  = is_writable(FCPATH) && is_writable(APPPATH) && is_writable(APPPATH . 'controllers') && is_writable(APPPATH . 'views');
        $checks[] = array(
            'key'    => 'app_writable',
            'label'  => 'Application Files Writable',
            'status' => $root_ok ? 'pass' : 'fail',
            'detail' => $root_ok ? 'Root, controllers, and views are writable' : 'Insufficient write permissions',
            'fix'    => $root_ok ? '' : 'Grant write permissions to the web server user on the application folder.',
        );
        if (!$root_ok) {
            $all_passed = false;
        }

        // 7. Free disk space (>= 100 MB recommended)
        $free_bytes = @disk_free_space(FCPATH);
        $free_mb    = ($free_bytes !== false) ? round($free_bytes / 1048576, 1) : null;
        $disk_ok    = ($free_mb === null || $free_mb >= 100);
        $checks[]   = array(
            'key'    => 'disk_space',
            'label'  => 'Free Disk Space (>= 100 MB)',
            'status' => $disk_ok ? 'pass' : 'fail',
            'detail' => ($free_mb !== null) ? ($free_mb . ' MB free') : 'Unknown (host restricts disk_free_space)',
            'fix'    => $disk_ok ? '' : 'Free up at least 100 MB on the server before creating backups.',
        );
        if (!$disk_ok) {
            $all_passed = false;
        }

        // 8. Informational PHP upload/memory limits (warn only, does not block R2/GitHub fetch)
        $upload_max = ini_get('upload_max_filesize');
        $post_max   = ini_get('post_max_size');
        $mem_limit  = ini_get('memory_limit');
        $checks[]   = array(
            'key'    => 'php_limits',
            'label'  => 'PHP Upload & Memory Limits',
            'status' => 'info',
            'detail' => "upload_max_filesize: {$upload_max}, post_max_size: {$post_max}, memory_limit: {$mem_limit}",
            'fix'    => 'If manual ZIP upload fails for large files, use URL Fetch (R2 / GitHub) or raise upload_max_filesize.',
        );

        return array(
            'ready'  => $all_passed,
            'checks' => $checks,
        );
    }

    /**
     * Step 1: Verify purchase code with codemeonline.in.
     *
     * @param string $code
     * @return array
     */
    public function verify_license($code)
    {
        $res = $this->CI->auth->verify_codemeonline_license($code);
        if (!empty($res['ok'])) {
            $this->CI->session->set_userdata('updater_verified', array(
                'code_hint'   => substr(trim((string) $code), 0, 4) . '****',
                'verified_at' => date('c'),
                'data'        => isset($res['data']) ? $res['data'] : array(),
            ));
        }
        return $res;
    }

    /**
     * Step 2: Full backup of database + application code.
     *
     * @return array
     */
    public function create_backup()
    {
        $this->ensure_directories();
        @set_time_limit(0);

        $version   = $this->CI->customlib->getAppVersion();
        $safe_ver  = preg_replace('/[^A-Za-z0-9._-]/', '', $version);
        $backup_id = date('Ymd_His') . '_v' . ($safe_ver ?: '0.0.0');
        $dir       = $this->backup_root . $backup_id . '/';

        if (!@mkdir($dir, 0755, true)) {
            return array('ok' => false, 'message' => 'Could not create backup directory: ' . $backup_id);
        }

        // 1. Export database
        $this->CI->load->dbutil();
        $prefs = array(
            'format'     => 'sql',
            'filename'   => 'database.sql',
            'add_drop'   => true,
            'add_insert' => true,
            'newline'    => "\n",
        );
        $sql_dump = $this->CI->dbutil->backup($prefs);
        if ($sql_dump === false || $sql_dump === '') {
            return array('ok' => false, 'message' => 'Database backup failed.');
        }
        $db_file = $dir . 'database.sql';
        if (@file_put_contents($db_file, $sql_dump) === false) {
            return array('ok' => false, 'message' => 'Failed to write database.sql.');
        }

        // 2. Zip codebase
        $zip_file = $dir . 'code.zip';
        $zip      = new ZipArchive();
        if ($zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return array('ok' => false, 'message' => 'Failed to initialize code.zip.');
        }

        $base_len = strlen(rtrim(str_replace('\\', '/', FCPATH), '/') . '/');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(FCPATH, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            $full = str_replace('\\', '/', $file->getPathname());
            $rel  = substr($full, $base_len);
            if ($rel === false || $rel === '') {
                continue;
            }
            if ($this->starts_with_any($rel, $this->backup_excludes)) {
                continue;
            }
            if ($file->isDir()) {
                $zip->addEmptyDir(rtrim($rel, '/'));
            } else {
                $zip->addFile($full, $rel);
            }
        }
        $zip->close();

        $meta = array(
            'id'         => $backup_id,
            'version'    => $version,
            'created_at' => date('d M Y, H:i'),
            'timestamp'  => time(),
            'db_bytes'   => @filesize($db_file) ?: 0,
            'code_bytes' => @filesize($zip_file) ?: 0,
        );
        @file_put_contents($dir . 'meta.json', json_encode($meta, JSON_PRETTY_PRINT));

        return array(
            'ok'      => true,
            'message' => 'Backup created: ' . $backup_id,
            'backup'  => $meta,
        );
    }

    /**
     * Step 3A: Stage an uploaded ZIP file.
     *
     * @param string $field_name
     * @return array
     */
    public function stage_uploaded_zip($field_name = 'update_zip')
    {
        $this->ensure_directories();
        $this->clear_directory($this->staging_root, array('.htaccess', 'index.html'));

        if (empty($_FILES[$field_name]['tmp_name']) || !is_uploaded_file($_FILES[$field_name]['tmp_name'])) {
            $err_code = isset($_FILES[$field_name]['error']) ? (int) $_FILES[$field_name]['error'] : -1;
            return array('ok' => false, 'message' => 'No valid ZIP file uploaded (upload error code: ' . $err_code . ').');
        }

        $orig_name = isset($_FILES[$field_name]['name']) ? $_FILES[$field_name]['name'] : 'update.zip';
        if (strtolower(pathinfo($orig_name, PATHINFO_EXTENSION)) !== 'zip') {
            return array('ok' => false, 'message' => 'Only .zip packages are allowed.');
        }

        $dest_zip = $this->staging_root . 'package.zip';
        if (!@move_uploaded_file($_FILES[$field_name]['tmp_name'], $dest_zip)) {
            return array('ok' => false, 'message' => 'Failed to move uploaded ZIP to staging directory.');
        }

        return $this->extract_and_validate_package($dest_zip, 'upload:' . basename($orig_name));
    }

    /**
     * Step 3B: Fetch update ZIP from a remote HTTPS URL (codemeonline.in / R2 / GitHub).
     *
     * @param string $url
     * @return array
     */
    public function stage_remote_zip($url)
    {
        $this->ensure_directories();
        $this->clear_directory($this->staging_root, array('.htaccess', 'index.html'));
        @set_time_limit(0);

        $url = trim((string) $url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || stripos($url, 'https://') !== 0) {
            return array('ok' => false, 'message' => 'Please provide a valid HTTPS download URL.');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowed_suffixes = array('codemeonline.in', 'r2.dev', 'r2.cloudflarestorage.com', 'github.com', 'githubusercontent.com');
        $host_allowed = false;
        foreach ($allowed_suffixes as $suffix) {
            if ($host === $suffix || substr($host, -strlen('.' . $suffix)) === '.' . $suffix) {
                $host_allowed = true;
                break;
            }
        }
        if (!$host_allowed) {
            return array('ok' => false, 'message' => 'Download URL host (' . $host . ') is not in the allowed list (codemeonline.in, Cloudflare R2, GitHub).');
        }

        $dest_zip = $this->staging_root . 'package.zip';
        $fp       = @fopen($dest_zip, 'wb');
        if (!$fp) {
            return array('ok' => false, 'message' => 'Cannot write package.zip to staging directory.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_FILE           => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 180,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'SmartSchool-Updater/1.0',
        ));
        $ok   = curl_exec($ch);
        $err  = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (!$ok || $err !== '' || $http < 200 || $http >= 300 || !file_exists($dest_zip) || filesize($dest_zip) < 100) {
            @unlink($dest_zip);
            return array('ok' => false, 'message' => 'Download failed (HTTP ' . $http . ($err ? ': ' . $err : '') . ').');
        }

        return $this->extract_and_validate_package($dest_zip, $url);
    }

    /**
     * Validate ZIP entries (no Zip-Slip), extract to staging, and detect root folder.
     *
     * @param string $zip_path
     * @param string $source_label
     * @return array
     */
    protected function extract_and_validate_package($zip_path, $source_label)
    {
        $zip = new ZipArchive();
        if ($zip->open($zip_path) !== true) {
            return array('ok' => false, 'message' => 'Invalid or corrupted ZIP archive.');
        }

        $entry_count = $zip->numFiles;
        if ($entry_count === 0) {
            $zip->close();
            return array('ok' => false, 'message' => 'The ZIP archive is empty.');
        }

        for ($i = 0; $i < $entry_count; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }
            $norm = str_replace('\\', '/', $name);
            if (strpos($norm, '../') !== false || strpos($norm, '..\\') !== false || substr($norm, 0, 1) === '/' || preg_match('/^[A-Za-z]:/', $norm)) {
                $zip->close();
                return array('ok' => false, 'message' => 'Security check failed: unsafe path inside ZIP (' . $name . ').');
            }
        }

        $extract_dir = $this->staging_root . 'extracted/';
        // Clear any leftover files from a previous staged package before extracting
        $this->clear_directory($extract_dir);
        @mkdir($extract_dir, 0755, true);
        if (!$zip->extractTo($extract_dir)) {
            $zip->close();
            return array('ok' => false, 'message' => 'Failed to extract ZIP to staging directory.');
        }
        $zip->close();

        // Detect GitHub-style single top-level directory wrapper
        $package_root = $this->resolve_package_root($extract_dir);
        $manifest     = array();
        if (file_exists($package_root . 'manifest.json')) {
            $decoded = json_decode(@file_get_contents($package_root . 'manifest.json'), true);
            if (is_array($decoded)) {
                $manifest = $decoded;
            }
        }

        $file_count = $this->count_files($package_root);
        $state      = array(
            'source'       => $source_label,
            'package_root' => $package_root,
            'file_count'   => $file_count,
            'version'      => isset($manifest['version']) ? $manifest['version'] : 'Custom/ZIP',
            'changelog'    => isset($manifest['changelog']) ? $manifest['changelog'] : '',
            'staged_at'    => date('c'),
        );
        @file_put_contents($this->staging_root . 'state.json', json_encode($state, JSON_PRETTY_PRINT));

        return array(
            'ok'      => true,
            'message' => 'Package staged and verified (' . $file_count . ' files).',
            'state'   => $state,
        );
    }

    /**
     * Step 4: Apply staged code files over FCPATH while skipping protected paths.
     *
     * @return array
     */
    public function apply_update()
    {
        @set_time_limit(0);
        $state_file = $this->staging_root . 'state.json';
        if (!file_exists($state_file)) {
            return array('ok' => false, 'message' => 'No staged update package found. Complete Step 3 first.');
        }

        $state        = json_decode(@file_get_contents($state_file), true);
        $package_root = isset($state['package_root']) ? $state['package_root'] : '';
        if ($package_root === '' || !is_dir($package_root)) {
            return array('ok' => false, 'message' => 'Staged package directory is missing.');
        }

        $base_len = strlen(rtrim(str_replace('\\', '/', $package_root), '/') . '/');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($package_root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $updated = 0;
        $skipped = 0;
        $failed  = array();

        $protected = $this->protected_paths;
        if ($this->CI->config->item('installed') === true) {
            $protected[] = 'application/controllers/install/';
            $protected[] = 'install/';
        }

        foreach ($iterator as $item) {
            $src = str_replace('\\', '/', $item->getPathname());
            $rel = substr($src, $base_len);
            if ($rel === false || $rel === '') {
                continue;
            }

            if ($this->starts_with_any($rel, $protected)) {
                $skipped++;
                continue;
            }

            $dest = FCPATH . $rel;
            if ($item->isDir()) {
                if (!is_dir($dest)) {
                    @mkdir($dest, 0755, true);
                }
            } else {
                $parent = dirname($dest);
                if (!is_dir($parent)) {
                    @mkdir($parent, 0755, true);
                }
                if (@copy($src, $dest)) {
                    $updated++;
                } else {
                    $failed[] = $rel;
                }
            }
        }

        if (!empty($failed)) {
            return array(
                'ok'      => false,
                'message' => 'Some files could not be written (' . count($failed) . '). Check permissions or use Rollback.',
                'failed'  => array_slice($failed, 0, 10),
            );
        }

        return array(
            'ok'      => true,
            'message' => "Applied update: {$updated} files updated, {$skipped} protected/skipped.",
            'updated' => $updated,
            'skipped' => $skipped,
        );
    }

    /**
     * Step 5: Run SQL migrations from staged package and/or CodeIgniter migrations.
     *
     * @return array
     */
    public function run_migrations()
    {
        @set_time_limit(0);
        $ran      = array();
        $warnings = array();

        // 1. Check staged package for update.sql or migrations/*.sql
        $state_file = $this->staging_root . 'state.json';
        if (file_exists($state_file)) {
            $state        = json_decode(@file_get_contents($state_file), true);
            $package_root = isset($state['package_root']) ? $state['package_root'] : '';
            $sql_files    = array();

            if ($package_root && file_exists($package_root . 'update.sql')) {
                $sql_files[] = $package_root . 'update.sql';
            }
            if ($package_root && is_dir($package_root . 'migrations/')) {
                $found = glob($package_root . 'migrations/*.sql');
                if (is_array($found)) {
                    sort($found);
                    $sql_files = array_merge($sql_files, $found);
                }
            }

            foreach ($sql_files as $sql_path) {
                $res = $this->execute_sql_file($sql_path, true);
                if (!$res['ok']) {
                    return $res;
                }
                $ran[]    = basename($sql_path) . ' (' . $res['executed'] . ' statements)';
                $warnings = array_merge($warnings, $res['warnings']);
            }
        }

        // 2. Run CodeIgniter migrations if any exist in application/migrations/
        $ci_migrations = glob(APPPATH . 'migrations/*.php');
        if (is_array($ci_migrations) && count($ci_migrations) > 0) {
            $this->CI->load->library('migration');
            if ($this->CI->migration->current() === false) {
                return array('ok' => false, 'message' => 'CodeIgniter migration error: ' . $this->CI->migration->error_string());
            }
            $ran[] = 'CodeIgniter migrations (' . count($ci_migrations) . ' file(s))';
        }

        $msg = empty($ran)
            ? 'No new database migrations required.'
            : 'Migrations completed: ' . implode(', ', $ran) . '.';

        return array(
            'ok'       => true,
            'message'  => $msg,
            'warnings' => $warnings,
        );
    }

    /**
     * Step 6: Clear caches, clean staging, reset OPcache, and run health check.
     *
     * @return array
     */
    public function finalize()
    {
        // Clear staging
        $this->clear_directory($this->staging_root, array('.htaccess', 'index.html'));

        // Clear application/cache except sessions, backups, index.html, .htaccess, admin_ui_style.json
        $cache_dir = APPPATH . 'cache/';
        $this->clear_directory($cache_dir, array('sessions', 'backups', 'update_staging', '.htaccess', 'index.html', 'admin_ui_style.json'));

        $opcache = false;
        if (function_exists('opcache_reset')) {
            $opcache = @opcache_reset();
        }

        // Health check (reconnect DB in case backup/copy exceeded MySQL wait_timeout)
        $db_ok = false;
        if (isset($this->CI->db)) {
            if (method_exists($this->CI->db, 'reconnect')) {
                @$this->CI->db->reconnect();
            }
            $q     = @$this->CI->db->query('SELECT 1 AS ok');
            $db_ok = ($q !== false);
        }
        $core_ok = file_exists(FCPATH . 'index.php')
            && file_exists(APPPATH . 'config/database.php')
            && file_exists(APPPATH . 'core/MY_Controller.php');

        if (!$db_ok || !$core_ok) {
            $reason = !$db_ok ? 'database connection check failed' : 'core files missing';
            return array(
                'ok'      => false,
                'message' => 'Health check failed after update (' . $reason . '). Use Rollback to restore previous snapshot.',
            );
        }

        return array(
            'ok'      => true,
            'message' => 'Update finalized! Caches cleared' . ($opcache ? ', OPcache reset' : '') . ', and health check passed.',
        );
    }

    /**
     * One-click update: preflight -> backup -> apply -> migrate -> finalize.
     *
     * @return array
     */
    public function run_full_update()
    {
        $preflight = $this->preflight_check();
        if (empty($preflight['ready'])) {
            return array('ok' => false, 'message' => 'Server readiness check failed. Fix the highlighted issues before updating.');
        }

        if (!file_exists($this->staging_root . 'state.json')) {
            return array('ok' => false, 'message' => 'No update package staged. Upload a ZIP or fetch from URL in Step 1 first.');
        }

        $log    = array();
        $backup = $this->create_backup();
        if (empty($backup['ok'])) {
            return array('ok' => false, 'message' => 'Backup failed (update aborted, no files changed): ' . $backup['message']);
        }
        $backup_id = isset($backup['backup']['id']) ? $backup['backup']['id'] : '';
        $log[]     = $backup['message'];

        $apply = $this->apply_update();
        if (empty($apply['ok'])) {
            return array(
                'ok'        => false,
                'backup_id' => $backup_id,
                'message'   => $apply['message'] . ($backup_id ? ' Use Rollback (' . $backup_id . ') to restore.' : ''),
            );
        }
        $log[] = $apply['message'];

        $migrate = $this->run_migrations();
        if (empty($migrate['ok'])) {
            return array(
                'ok'        => false,
                'backup_id' => $backup_id,
                'message'   => $migrate['message'] . ($backup_id ? ' Use Rollback (' . $backup_id . ') to restore.' : ''),
            );
        }
        $log[] = $migrate['message'];

        $final = $this->finalize();
        if (empty($final['ok'])) {
            return array(
                'ok'        => false,
                'backup_id' => $backup_id,
                'message'   => $final['message'],
            );
        }
        $log[] = $final['message'];

        return array(
            'ok'       => true,
            'message'  => implode(' | ', $log),
            'warnings' => isset($migrate['warnings']) ? $migrate['warnings'] : array(),
        );
    }

    /**
     * List available rollback snapshots, newest first.
     *
     * @return array
     */
    public function list_backups()
    {
        $this->ensure_directories();
        $dirs = glob($this->backup_root . '*', GLOB_ONLYDIR);
        if (!is_array($dirs)) {
            return array();
        }

        $list = array();
        foreach ($dirs as $d) {
            $id        = basename($d);
            $meta_file = $d . '/meta.json';
            $meta      = file_exists($meta_file) ? json_decode(@file_get_contents($meta_file), true) : array();
            if (!is_array($meta)) {
                $meta = array();
            }
            $list[] = array(
                'id'         => $id,
                'version'    => isset($meta['version']) ? $meta['version'] : 'Unknown',
                'created_at' => isset($meta['created_at']) ? $meta['created_at'] : date('d M Y, H:i', filemtime($d)),
                'timestamp'  => isset($meta['timestamp']) ? (int) $meta['timestamp'] : filemtime($d),
                'has_code'   => file_exists($d . '/code.zip'),
                'has_db'     => file_exists($d . '/database.sql'),
            );
        }

        usort($list, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return $list;
    }

    /**
     * Restore code + database from a saved backup snapshot.
     *
     * @param string $backup_id
     * @return array
     */
    public function rollback($backup_id)
    {
        @set_time_limit(0);
        $backup_id = trim((string) $backup_id);
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $backup_id)) {
            return array('ok' => false, 'message' => 'Invalid backup ID.');
        }

        $dir      = $this->backup_root . $backup_id . '/';
        $zip_file = $dir . 'code.zip';
        $db_file  = $dir . 'database.sql';

        if (!is_dir($dir) || !file_exists($zip_file) || !file_exists($db_file)) {
            return array('ok' => false, 'message' => 'Backup snapshot is incomplete or missing.');
        }

        // 1. Restore code files (never touch application/cache/ or uploads/)
        $zip = new ZipArchive();
        if ($zip->open($zip_file) !== true) {
            return array('ok' => false, 'message' => 'Unable to open backup code.zip.');
        }

        $restored_files = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }
            $norm = str_replace('\\', '/', $name);
            if (strpos($norm, '../') !== false || substr($norm, 0, 1) === '/') {
                continue;
            }
            if ($this->starts_with_any($norm, array('application/cache/', 'uploads/'))) {
                continue;
            }
            $dest = FCPATH . $norm;
            if (substr($norm, -1) === '/') {
                if (!is_dir($dest)) {
                    @mkdir($dest, 0755, true);
                }
                continue;
            }
            $parent = dirname($dest);
            if (!is_dir($parent)) {
                @mkdir($parent, 0755, true);
            }
            $stream = $zip->getStream($name);
            if ($stream) {
                $out = @fopen($dest, 'wb');
                if ($out) {
                    stream_copy_to_stream($stream, $out);
                    fclose($out);
                    $restored_files++;
                }
                fclose($stream);
            }
        }
        $zip->close();

        // 2. Restore database
        $db_res = $this->execute_sql_file($db_file, false);
        if (!$db_res['ok']) {
            return $db_res;
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return array(
            'ok'      => true,
            'message' => "Rollback to {$backup_id} completed ({$restored_files} files & {$db_res['executed']} SQL statements restored).",
        );
    }

    /**
     * Execute a .sql file statement-by-statement.
     *
     * @param string $sql_path
     * @param bool   $ignore_idempotent_errors
     * @return array
     */
    protected function execute_sql_file($sql_path, $ignore_idempotent_errors = true)
    {
        $sql = @file_get_contents($sql_path);
        if ($sql === false) {
            return array('ok' => false, 'message' => 'Could not read SQL file: ' . basename($sql_path));
        }

        $statements = $this->split_sql_statements($sql);
        $executed   = 0;
        $warnings   = array();

        $this->CI->db->query('SET FOREIGN_KEY_CHECKS=0');
        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);
            if ($trimmed === '') {
                continue;
            }
            $ok = @$this->CI->db->query($trimmed);
            if ($ok === false) {
                $err  = $this->CI->db->error();
                $code = isset($err['code']) ? (int) $err['code'] : 0;
                // 1050: table exists, 1060: duplicate column, 1061: duplicate key, 1062: duplicate entry
                if ($ignore_idempotent_errors && in_array($code, array(1050, 1060, 1061, 1062), true)) {
                    $warnings[] = $err['message'];
                    continue;
                }
                $this->CI->db->query('SET FOREIGN_KEY_CHECKS=1');
                return array(
                    'ok'      => false,
                    'message' => 'SQL error in ' . basename($sql_path) . ': ' . (isset($err['message']) ? $err['message'] : 'Unknown error'),
                );
            }
            $executed++;
        }
        $this->CI->db->query('SET FOREIGN_KEY_CHECKS=1');

        return array('ok' => true, 'executed' => $executed, 'warnings' => $warnings);
    }

    /**
     * Split SQL dump into individual statements respecting single/double quotes and comments.
     *
     * @param string $sql
     * @return array
     */
    protected function split_sql_statements($sql)
    {
        $statements = array();
        $buffer     = '';
        $in_single  = false;
        $in_double  = false;
        $len        = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch   = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            // Skip -- line comments when not in quotes
            if (!$in_single && !$in_double && (($ch === '-' && $next === '-') || $ch === '#')) {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Skip /* ... */ block comments when not in quotes
            if (!$in_single && !$in_double && $ch === '/' && $next === '*') {
                $i += 2;
                while ($i < $len - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }

            if ($ch === "'" && !$in_double) {
                $escaped   = ($i > 0 && $sql[$i - 1] === '\\');
                if (!$escaped) {
                    $in_single = !$in_single;
                }
            } elseif ($ch === '"' && !$in_single) {
                $escaped   = ($i > 0 && $sql[$i - 1] === '\\');
                if (!$escaped) {
                    $in_double = !$in_double;
                }
            }

            if ($ch === ';' && !$in_single && !$in_double) {
                if (trim($buffer) !== '') {
                    $statements[] = $buffer;
                }
                $buffer = '';
            } else {
                $buffer .= $ch;
            }
        }

        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }
        return $statements;
    }

    protected function resolve_package_root($extract_dir)
    {
        $ignored = array('.', '..', '__MACOSX', '.DS_Store', 'Thumbs.db');
        $entries = array_values(array_diff(scandir($extract_dir), $ignored));
        if (count($entries) === 1 && is_dir($extract_dir . $entries[0])) {
            return rtrim($extract_dir . $entries[0], '/') . '/';
        }
        return rtrim($extract_dir, '/') . '/';
    }

    protected function count_files($dir)
    {
        $count = 0;
        $it    = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $item) {
            if ($item->isFile()) {
                $count++;
            }
        }
        return $count;
    }

    protected function starts_with_any($path, array $prefixes)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        foreach ($prefixes as $prefix) {
            if (substr($prefix, -1) === '/') {
                if (strpos($path, $prefix) === 0 || $path . '/' === $prefix) {
                    return true;
                }
            } elseif ($path === $prefix) {
                return true;
            }
        }
        return false;
    }

    protected function clear_directory($dir, array $keep = array())
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..' || in_array($item, $keep, true)) {
                continue;
            }
            $full = rtrim($dir, '/') . '/' . $item;
            if (is_dir($full)) {
                $this->clear_directory($full, array());
                @rmdir($full);
            } else {
                @unlink($full);
            }
        }
    }
}
