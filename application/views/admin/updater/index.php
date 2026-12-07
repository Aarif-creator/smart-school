<?php
$csrf_name     = $this->security->get_csrf_token_name();
$csrf_hash     = $this->security->get_csrf_hash();
$is_ready      = !empty($preflight['ready']);
$is_verified   = !empty($verified);
$verified_data = ($is_verified && isset($verified['data']) && is_array($verified['data'])) ? $verified['data'] : array();
$r2_url        = isset($verified_data['download_url']) ? $verified_data['download_url'] : '';
$changelog     = isset($verified_data['changelog']) ? $verified_data['changelog'] : '';
?>
<div class="content-wrapper">
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-refresh"></i> System Updater <small>v<?php echo html_escape($this->customlib->getAppVersion()); ?></small></h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-default btn-sm" id="btn-recheck-preflight">
                                <i class="fa fa-stethoscope"></i> Re-check Server
                            </button>
                        </div>
                    </div>
                    <div class="box-body">

                        <div id="preflight-banner" class="alert <?php echo $is_ready ? 'alert-success' : 'alert-danger'; ?>">
                            <strong id="preflight-banner-text">
                                <?php echo $is_ready ? 'Server Ready — You can safely run updates.' : 'Server Check Failed — Fix the items below in cPanel / VPS before updating.'; ?>
                            </strong>
                        </div>
                        <div id="preflight-list" class="panel panel-default"></div>

                        <div class="row">
                            <div class="col-md-7">
                                <div class="panel panel-default">
                                    <div class="panel-heading"><strong>Step 1: Verify License &amp; Get Update Package</strong></div>
                                    <div class="panel-body">
                                        <div class="form-group">
                                            <label>Purchase Code (optional for local ZIP)</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="input-purchase-code" placeholder="Enter purchase code (e.g. AARIFCODEMEONLINE)" value="<?php echo $is_verified ? html_escape($verified['code_hint']) : ''; ?>">
                                                <span class="input-group-btn">
                                                    <button type="button" class="btn btn-primary" id="btn-verify-license">Verify</button>
                                                </span>
                                            </div>
                                        </div>

                                        <div id="changelog-box" class="alert alert-info" style="<?php echo $changelog ? '' : 'display:none;'; ?>">
                                            <strong>Release Notes:</strong>
                                            <pre id="changelog-content" style="background:transparent;border:none;padding:4px 0 0;margin:0;white-space:pre-wrap;"><?php echo html_escape($changelog); ?></pre>
                                        </div>

                                        <div class="form-group">
                                            <label>Option A: Download from Cloudflare R2 / GitHub URL</label>
                                            <div class="input-group">
                                                <input type="url" class="form-control" id="input-package-url" placeholder="https://pub-xxx.r2.dev/smart-school-update.zip" value="<?php echo html_escape($r2_url); ?>">
                                                <span class="input-group-btn">
                                                    <button type="button" class="btn btn-info" id="btn-fetch-url" <?php echo $is_ready ? '' : 'disabled'; ?>>Fetch ZIP</button>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="form-group" style="margin-bottom:0;">
                                            <label>Option B: Upload Update ZIP</label>
                                            <div class="input-group">
                                                <input type="file" class="form-control" id="input-update-zip" accept=".zip">
                                                <span class="input-group-btn">
                                                    <button type="button" class="btn btn-default" id="btn-upload-zip" <?php echo $is_ready ? '' : 'disabled'; ?>>Upload ZIP</button>
                                                </span>
                                            </div>
                                        </div>
                                        <div id="step1-msg" style="margin-top:10px;"></div>
                                    </div>
                                </div>

                                <div class="panel panel-default">
                                    <div class="panel-heading"><strong>Step 2: Backup &amp; Install Update</strong></div>
                                    <div class="panel-body">
                                        <p class="text-muted">Automatically creates a full Database + Code backup, extracts files safely, runs SQL migrations, and clears caches.</p>
                                        <button type="button" class="btn btn-success btn-lg" id="btn-install-update" disabled>
                                            <i class="fa fa-cloud-download"></i> Backup &amp; Install Update
                                        </button>
                                        <div id="step2-msg" style="margin-top:12px;"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-5">
                                <div class="panel panel-default">
                                    <div class="panel-heading"><strong><i class="fa fa-history"></i> Rollback Snapshots</strong></div>
                                    <div class="panel-body" id="backups-list"></div>
                                    <div id="rollback-msg" class="panel-footer" style="display:none;"></div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="confirm-rollback-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa fa-warning text-danger"></i> Confirm Rollback</h4>
            </div>
            <div class="modal-body">
                <p>Restore files &amp; database to <strong id="rollback-target-label"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="btn-confirm-rollback">Yes, Restore</button>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var baseUrl = '<?php echo rtrim(site_url("admin/updater"), "/"); ?>';
    var csrfName = '<?php echo $csrf_name; ?>';
    var csrfHash = '<?php echo $csrf_hash; ?>';
    var initialPreflight = <?php echo json_encode($preflight); ?>;
    var initialBackups = <?php echo json_encode($backups); ?>;
    var pendingRollbackId = null;

    function esc(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function setAlert($el, ok, msg) {
        $el.html('<div class="alert alert-' + (ok ? 'success' : 'danger') + '" style="margin-bottom:0;">' + esc(msg) + '</div>');
    }

    function renderPreflight(res) {
        if (!res || !res.checks) return;
        var html = '<ul class="list-group" style="margin-bottom:0;">';
        $.each(res.checks, function (_, c) {
            var cls = c.status === 'fail' ? 'label-danger' : (c.status === 'info' ? 'label-info' : 'label-success');
            html += '<li class="list-group-item">'
                 + '<span class="label ' + cls + '">' + esc(c.status.toUpperCase()) + '</span> '
                 + '<strong>' + esc(c.label) + '</strong> '
                 + '<span class="text-muted">(' + esc(c.detail) + ')</span>';
            if (c.status === 'fail' && c.fix) {
                html += '<div class="text-danger" style="margin-top:4px;font-size:12px;"><i class="fa fa-wrench"></i> ' + esc(c.fix) + '</div>';
            }
            html += '</li>';
        });
        html += '</ul>';
        $('#preflight-list').html(html);
        $('#preflight-banner').toggleClass('alert-success', !!res.ready).toggleClass('alert-danger', !res.ready);
        $('#preflight-banner-text').text(res.ready ? 'Server Ready — You can safely run updates.' : 'Server Check Failed — Fix the items below in cPanel / VPS before updating.');
        $('#btn-fetch-url, #btn-upload-zip').prop('disabled', !res.ready);
    }

    function renderBackups(backups) {
        if (!backups || !backups.length) {
            $('#backups-list').html('<p class="text-muted" style="margin:0;">No backups yet. One is created automatically when you click Step 2.</p>');
            return;
        }
        var html = '<ul class="list-group" style="margin-bottom:0;">';
        $.each(backups, function (_, b) {
            html += '<li class="list-group-item clearfix">'
                 + '<div class="pull-left"><strong>v' + esc(b.version) + '</strong><br><small class="text-muted">' + esc(b.created_at) + '</small></div>'
                 + '<button type="button" class="btn btn-xs btn-warning pull-right btn-rollback" data-id="' + esc(b.id) + '" data-ver="' + esc(b.version) + '"><i class="fa fa-undo"></i> Rollback</button>'
                 + '</li>';
        });
        html += '</ul>';
        $('#backups-list').html(html);
    }

    function postAction(endpoint, payload, $btn, onDone) {
        var orig = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Working...');
        payload = payload || {};
        payload[csrfName] = csrfHash;
        $.ajax({
            url: baseUrl + '/' + endpoint,
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                $btn.prop('disabled', false).html(orig);
                if (res && res.csrf_hash) csrfHash = res.csrf_hash;
                if (res && res.backups) renderBackups(res.backups);
                if (onDone) onDone(res);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(orig);
                if (onDone) onDone({ ok: false, message: 'Request failed (HTTP ' + xhr.status + ').' });
            }
        });
    }

    renderPreflight(initialPreflight);
    renderBackups(initialBackups);

    $('#btn-recheck-preflight').on('click', function () {
        postAction('preflight', {}, $(this), renderPreflight);
    });

    $('#btn-verify-license').on('click', function () {
        postAction('verify', { purchase_code: $.trim($('#input-purchase-code').val()) }, $(this), function (res) {
            setAlert($('#step1-msg'), !!res.ok, res.message || 'Verification finished.');
            if (res && res.ok && res.data) {
                if (res.data.changelog) {
                    $('#changelog-content').text(res.data.changelog);
                    $('#changelog-box').show();
                }
                if (res.data.download_url && !$('#input-package-url').val()) {
                    $('#input-package-url').val(res.data.download_url);
                }
            }
        });
    });

    $('#btn-fetch-url').on('click', function () {
        postAction('fetch_package', { package_url: $.trim($('#input-package-url').val()) }, $(this), function (res) {
            setAlert($('#step1-msg'), !!res.ok, res.message || 'Fetch finished.');
            $('#btn-install-update').prop('disabled', !res.ok);
        });
    });

    $('#btn-upload-zip').on('click', function () {
        var input = $('#input-update-zip')[0];
        if (!input.files || !input.files.length) {
            setAlert($('#step1-msg'), false, 'Please select a .zip file first.');
            return;
        }
        var $btn = $(this), orig = $btn.html(), fd = new FormData();
        fd.append('update_zip', input.files[0]);
        fd.append(csrfName, csrfHash);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
        $.ajax({
            url: baseUrl + '/upload_package',
            type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html(orig);
                if (res && res.csrf_hash) csrfHash = res.csrf_hash;
                setAlert($('#step1-msg'), !!res.ok, res.message || 'Upload finished.');
                $('#btn-install-update').prop('disabled', !res.ok);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(orig);
                setAlert($('#step1-msg'), false, 'Upload failed (HTTP ' + xhr.status + ').');
            }
        });
    });

    $('#btn-install-update').on('click', function () {
        postAction('install', {}, $(this), function (res) {
            setAlert($('#step2-msg'), !!res.ok, res.message || 'Update finished.');
            if (res && res.ok) $('#btn-install-update').prop('disabled', true);
        });
    });

    $(document).on('click', '.btn-rollback', function () {
        pendingRollbackId = $(this).data('id');
        $('#rollback-target-label').text('v' + $(this).data('ver') + ' (' + pendingRollbackId + ')');
        $('#confirm-rollback-modal').modal('show');
    });

    $('#btn-confirm-rollback').on('click', function () {
        $('#confirm-rollback-modal').modal('hide');
        if (!pendingRollbackId) return;
        var $msg = $('#rollback-msg').show().html('<span class="text-info"><i class="fa fa-spinner fa-spin"></i> Restoring...</span>');
        postAction('rollback', { backup_id: pendingRollbackId }, $(this), function (res) {
            setAlert($msg, !!res.ok, res.message || 'Rollback finished.');
        });
    });
})(jQuery);
</script>
