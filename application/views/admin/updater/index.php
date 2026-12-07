<?php
$csrf_name     = $this->security->get_csrf_token_name();
$csrf_hash     = $this->security->get_csrf_hash();
$is_ready      = !empty($preflight['ready']);
$is_verified   = !empty($verified);
$verified_data = ($is_verified && isset($verified['data']) && is_array($verified['data'])) ? $verified['data'] : array();
$r2_url        = isset($verified_data['download_url']) ? $verified_data['download_url'] : '';
$changelog     = isset($verified_data['changelog']) ? $verified_data['changelog'] : '';
?>
<style>
    .ss-updater-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 16px 20px;
        margin-bottom: 16px;
        background: #ffffff;
    }
    .ss-updater-card.step-done {
        border-left: 4px solid #00a65a;
    }
    .ss-updater-card.step-error {
        border-left: 4px solid #dd4b39;
    }
    .ss-updater-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
        gap: 10px;
    }
    .ss-updater-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ss-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #3c8dbc;
        color: #fff;
        font-weight: 700;
        font-size: 13px;
        flex-shrink: 0;
    }
    .ss-updater-title {
        font-size: 15px;
        font-weight: 600;
        margin: 0;
    }
    .ss-updater-desc {
        color: #555;
        font-size: 13px;
        margin: 0 0 12px 38px;
    }
    .ss-updater-body {
        margin-left: 38px;
    }
    .ss-updater-msg {
        margin: 10px 0 0 38px;
        font-size: 13px;
    }
    .ss-inline-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .ss-inline-row .form-control {
        flex: 1 1 260px;
        max-width: 460px;
    }
    .ss-source-box {
        border: 1px solid #e5e7eb;
        border-radius: 5px;
        padding: 12px 14px;
        background: #f9fafb;
        margin-bottom: 10px;
    }
    .ss-source-box label {
        display: block;
        font-weight: 600;
        font-size: 13px;
        margin-bottom: 8px;
    }
    .ss-file-input {
        display: block;
        width: 100%;
        padding: 6px 0;
        margin-bottom: 8px;
        font-size: 13px;
    }
    .preflight-item {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f1f1;
        font-size: 13px;
    }
    .preflight-item:last-child {
        border-bottom: none;
    }
    .rollback-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 5px;
        margin-bottom: 8px;
        background: #fafafa;
        gap: 8px;
    }
</style>

<div class="content-wrapper">
    <section class="content">
        <!-- Server Readiness Check -->
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><?php echo $this->lang->line('system_update'); ?></h3>
                        <div class="box-tools pull-right">
                            <span class="label label-primary" style="font-size: 12px; padding: 5px 10px;">
                                <?php echo $this->lang->line('your_app_name_version'); ?> <?php echo html_escape($this->customlib->getAppVersion()); ?>
                            </span>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="alert <?php echo $is_ready ? 'alert-success' : 'alert-danger'; ?>" id="preflight-banner" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                            <div>
                                <i class="fa <?php echo $is_ready ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                                <strong id="preflight-banner-text">
                                    <?php echo $is_ready ? 'Server Pre-Flight Check Passed — Ready to Update' : 'Server Pre-Flight Check Failed — Fix the issues below before updating'; ?>
                                </strong>
                            </div>
                            <button type="button" class="btn btn-xs btn-default" id="btn-recheck-preflight">
                                <i class="fa fa-refresh"></i> Re-check
                            </button>
                        </div>

                        <div id="preflight-list" style="border: 1px solid #e5e7eb; border-radius: 5px;">
                            <?php if (!empty($preflight['checks'])) { ?>
                                <?php foreach ($preflight['checks'] as $chk) {
                                    $badge = 'label-success';
                                    $icon  = 'fa-check';
                                    if ($chk['status'] === 'fail') {
                                        $badge = 'label-danger';
                                        $icon  = 'fa-times';
                                    } elseif ($chk['status'] === 'info') {
                                        $badge = 'label-info';
                                        $icon  = 'fa-info-circle';
                                    }
                                ?>
                                    <div class="preflight-item">
                                        <span class="label <?php echo $badge; ?>"><i class="fa <?php echo $icon; ?>"></i> <?php echo strtoupper($chk['status']); ?></span>
                                        <strong style="margin-left: 8px;"><?php echo html_escape($chk['label']); ?></strong>
                                        <span class="text-muted" style="margin-left: 8px;"><?php echo html_escape($chk['detail']); ?></span>
                                        <?php if ($chk['status'] === 'fail' && !empty($chk['fix'])) { ?>
                                            <div class="text-danger" style="margin-top: 4px; font-size: 12px;">
                                                <i class="fa fa-wrench"></i> Fix: <?php echo html_escape($chk['fix']); ?>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left: 6-Step Update Process -->
            <div class="col-md-8">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Update Process <small class="text-muted">(Run each step in order)</small></h3>
                    </div>
                    <div class="box-body">
                        <!-- Step 1 -->
                        <div class="ss-updater-card <?php echo $is_verified ? 'step-done' : ''; ?>" id="card-step-1">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">1</span>
                                    <h4 class="ss-updater-title">Verify your purchase</h4>
                                </div>
                                <span class="label <?php echo $is_verified ? 'label-success' : 'label-default'; ?>" id="badge-step-1">
                                    <?php echo $is_verified ? 'Verified' : 'Pending'; ?>
                                </span>
                            </div>
                            <p class="ss-updater-desc">
                                Enter your purchase code. It is validated with <strong>codemeonline.in</strong> before any update can run.
                            </p>
                            <div class="ss-updater-body">
                                <div class="ss-inline-row">
                                    <input type="text" class="form-control" id="input-purchase-code" placeholder="Enter your purchase / license code" autocomplete="off">
                                    <button type="button" class="btn btn-primary" id="btn-verify-license">Verify</button>
                                </div>
                                <div id="changelog-box" class="alert alert-info" style="margin-top: 10px; <?php echo $changelog ? '' : 'display:none;'; ?>">
                                    <strong><i class="fa fa-file-text-o"></i> Release Changelog:</strong>
                                    <div id="changelog-content" style="margin-top: 4px; white-space: pre-wrap;"><?php echo html_escape($changelog); ?></div>
                                </div>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-1"></div>
                        </div>

                        <!-- Step 2 -->
                        <div class="ss-updater-card" id="card-step-2">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">2</span>
                                    <h4 class="ss-updater-title">Backup files &amp; database</h4>
                                </div>
                                <span class="label label-default" id="badge-step-2">Pending</span>
                            </div>
                            <p class="ss-updater-desc">
                                Full backup of code + database before any change (saved safely in protected cache).
                            </p>
                            <div class="ss-updater-body">
                                <button type="button" class="btn btn-primary" id="btn-run-backup" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                    <i class="fa fa-database"></i> Start backup
                                </button>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-2"></div>
                        </div>

                        <!-- Step 3 -->
                        <div class="ss-updater-card" id="card-step-3">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">3</span>
                                    <h4 class="ss-updater-title">Upload or fetch update ZIP</h4>
                                </div>
                                <span class="label label-default" id="badge-step-3">Pending</span>
                            </div>
                            <p class="ss-updater-desc">
                                Stage the update package using <strong>either</strong> Option A or Option B below, then run <strong>Step 4 (Apply)</strong>.
                            </p>
                            <div class="ss-updater-body">
                                <div class="ss-source-box">
                                    <label for="input-update-zip">Option A: Upload Update ZIP (.zip)</label>
                                    <input type="file" class="ss-file-input" id="input-update-zip" accept=".zip">
                                    <button type="button" class="btn btn-primary" id="btn-upload-zip" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                        <i class="fa fa-upload"></i> Upload &amp; Stage ZIP
                                    </button>
                                </div>
                                <div class="ss-source-box" style="margin-bottom: 0;">
                                    <label for="input-package-url">Option B: Fetch from R2 / GitHub ZIP URL</label>
                                    <div class="ss-inline-row">
                                        <input type="url" class="form-control" id="input-package-url" value="<?php echo html_escape($r2_url); ?>" placeholder="https://github.com/.../archive/refs/heads/main.zip">
                                        <button type="button" class="btn btn-primary" id="btn-fetch-url" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                            <i class="fa fa-cloud-download"></i> Fetch &amp; Stage ZIP
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-3"></div>
                        </div>

                        <!-- Step 4 -->
                        <div class="ss-updater-card" id="card-step-4">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">4</span>
                                    <h4 class="ss-updater-title">Apply update</h4>
                                </div>
                                <span class="label label-default" id="badge-step-4">Pending</span>
                            </div>
                            <p class="ss-updater-desc">
                                Extracts and overwrites code only — <code>uploads/</code>, <code>database.php</code>, <code>config.php</code>, <code>.htaccess</code>, and sessions stay safe.
                            </p>
                            <div class="ss-updater-body">
                                <button type="button" class="btn btn-primary" id="btn-apply-update" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                    <i class="fa fa-bolt"></i> Apply
                                </button>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-4"></div>
                        </div>

                        <!-- Step 5 -->
                        <div class="ss-updater-card" id="card-step-5">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">5</span>
                                    <h4 class="ss-updater-title">Run migrations</h4>
                                </div>
                                <span class="label label-default" id="badge-step-5">Pending</span>
                            </div>
                            <p class="ss-updater-desc">
                                Adds any new tables/columns from the package. Never removes your data.
                            </p>
                            <div class="ss-updater-body">
                                <button type="button" class="btn btn-primary" id="btn-run-migrate" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                    <i class="fa fa-cogs"></i> Migrate
                                </button>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-5"></div>
                        </div>

                        <!-- Step 6 -->
                        <div class="ss-updater-card" id="card-step-6" style="margin-bottom: 0;">
                            <div class="ss-updater-head">
                                <div class="ss-updater-title-wrap">
                                    <span class="ss-step-badge">6</span>
                                    <h4 class="ss-updater-title">Finalize &amp; health check</h4>
                                </div>
                                <span class="label label-default" id="badge-step-6">Pending</span>
                            </div>
                            <p class="ss-updater-desc">
                                Clears caches, resets OPcache, cleans staging files, and verifies everything is healthy.
                            </p>
                            <div class="ss-updater-body">
                                <button type="button" class="btn btn-primary" id="btn-finalize" <?php echo $is_ready ? '' : 'disabled'; ?>>
                                    <i class="fa fa-check"></i> Finalize
                                </button>
                            </div>
                            <div class="ss-updater-msg" id="msg-step-6"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Rollback Safety Net -->
            <div class="col-md-4">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-history"></i> Safety Net — Rollback</h3>
                    </div>
                    <div class="box-body">
                        <p class="text-muted" style="font-size: 13px;">
                            Restore code + database from a previous backup if something went wrong.
                        </p>
                        <div id="rollback-list">
                            <?php if (empty($backups)) { ?>
                                <div class="text-muted" style="font-size: 13px;">No backups created yet. Run Step 2 to create a snapshot.</div>
                            <?php } else { ?>
                                <?php foreach ($backups as $b) { ?>
                                    <div class="rollback-row">
                                        <div>
                                            <strong>v<?php echo html_escape($b['version']); ?></strong><br>
                                            <small class="text-muted"><?php echo html_escape($b['created_at']); ?></small>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-warning btn-rollback" data-id="<?php echo html_escape($b['id']); ?>" data-ver="<?php echo html_escape($b['version']); ?>">
                                            <i class="fa fa-undo"></i> Rollback
                                        </button>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                        <div id="rollback-msg" style="margin-top: 10px; font-size: 13px;"></div>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title">Official Support</h3>
                    </div>
                    <div class="box-body font15">
                        <?php echo $this->lang->line('please_check'); ?>
                        <a href="https://codemeonline.in" target="_blank" rel="noopener noreferrer" class="font-weight-bold">codemeonline.in</a>
                        <?php echo $this->lang->line('for_latest_version_update'); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hosting Server PHP Information -->
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">Hosting Server PHP Information</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-12 font15" id="btnhide">
                                <a href="#" class="displayinline align-text-top font-weight-bold showinfo"><?php echo $this->lang->line('show'); ?></a>
                            </div>
                            <div class="col-md-12 hide" id="showinfo">
                                <div class="table-responsive">
                                    <?php $this->load->view('admin/updater/qdtest'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Rollback Confirmation Modal -->
<div class="modal fade" id="confirm-rollback-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Confirm Rollback</h4>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to restore code &amp; database to snapshot <strong id="rollback-target-label"></strong>?</p>
                <p class="text-danger"><small>Any changes made after that backup will be overwritten.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="btn-confirm-rollback">Yes, Restore Backup</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
(function ($) {
    var baseUrl = '<?php echo site_url('admin/updater'); ?>';
    var csrfName = '<?php echo $csrf_name; ?>';
    var csrfHash = '<?php echo $csrf_hash; ?>';
    var pendingRollbackId = '';

    function setStepState(step, ok, message) {
        var $card  = $('#card-step-' + step);
        var $badge = $('#badge-step-' + step);
        var $msg   = $('#msg-step-' + step);
        $card.removeClass('step-done step-error');
        if (ok) {
            $card.addClass('step-done');
            $badge.removeClass('label-default label-danger').addClass('label-success').text('Done');
            $msg.html('<span class="text-success"><i class="fa fa-check-circle"></i> ' + $('<div>').text(message).html() + '</span>');
        } else {
            $card.addClass('step-error');
            $badge.removeClass('label-default label-success').addClass('label-danger').text('Error');
            $msg.html('<span class="text-danger"><i class="fa fa-times-circle"></i> ' + $('<div>').text(message).html() + '</span>');
        }
    }

    function renderBackups(backups) {
        var $list = $('#rollback-list');
        if (!backups || !backups.length) {
            $list.html('<div class="text-muted" style="font-size: 13px;">No backups created yet. Run Step 2 to create a snapshot.</div>');
            return;
        }
        var html = '';
        $.each(backups, function (_, b) {
            html += '<div class="rollback-row">'
                 + '  <div><strong>v' + $('<div>').text(b.version).html() + '</strong><br>'
                 + '  <small class="text-muted">' + $('<div>').text(b.created_at).html() + '</small></div>'
                 + '  <button type="button" class="btn btn-xs btn-warning btn-rollback" data-id="' + $('<div>').text(b.id).html() + '" data-ver="' + $('<div>').text(b.version).html() + '">'
                 + '    <i class="fa fa-undo"></i> Rollback'
                 + '  </button>'
                 + '</div>';
        });
        $list.html(html);
    }

    function postAction(endpoint, payload, $btn, stepNum, onDone) {
        var origText = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Working...');
        payload = payload || {};
        payload[csrfName] = csrfHash;

        $.ajax({
            url: baseUrl + '/' + endpoint,
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                $btn.prop('disabled', false).html(origText);
                if (stepNum) {
                    setStepState(stepNum, !!res.ok, res.message || (res.ok ? 'Completed.' : 'Failed.'));
                }
                if (res && res.backups) {
                    renderBackups(res.backups);
                }
                if (typeof onDone === 'function') {
                    onDone(res);
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(origText);
                var msg = 'Request failed (HTTP ' + xhr.status + ').';
                if (stepNum) {
                    setStepState(stepNum, false, msg);
                }
            }
        });
    }

    $('.showinfo').on('click', function (e) {
        e.preventDefault();
        $('#showinfo').removeClass('hide');
        $('#btnhide').addClass('hide');
    });

    $('#btn-recheck-preflight').on('click', function () {
        postAction('preflight', {}, $(this), null, function (res) {
            if (!res || !res.checks) return;
            var html = '';
            $.each(res.checks, function (_, c) {
                var badge = c.status === 'fail' ? 'label-danger' : (c.status === 'info' ? 'label-info' : 'label-success');
                var icon  = c.status === 'fail' ? 'fa-times' : (c.status === 'info' ? 'fa-info-circle' : 'fa-check');
                html += '<div class="preflight-item">'
                     + '<span class="label ' + badge + '"><i class="fa ' + icon + '"></i> ' + c.status.toUpperCase() + '</span> '
                     + '<strong style="margin-left:8px;">' + $('<div>').text(c.label).html() + '</strong> '
                     + '<span class="text-muted" style="margin-left:8px;">' + $('<div>').text(c.detail).html() + '</span>';
                if (c.status === 'fail' && c.fix) {
                    html += '<div class="text-danger" style="margin-top:4px;font-size:12px;"><i class="fa fa-wrench"></i> Fix: ' + $('<div>').text(c.fix).html() + '</div>';
                }
                html += '</div>';
            });
            $('#preflight-list').html(html);
            $('#preflight-banner').toggleClass('alert-success', !!res.ready).toggleClass('alert-danger', !res.ready);
            $('#preflight-banner-text').text(res.ready ? 'Server Pre-Flight Check Passed — Ready to Update' : 'Server Pre-Flight Check Failed — Fix the issues below before updating');
            $('#btn-run-backup, #btn-upload-zip, #btn-fetch-url, #btn-apply-update, #btn-run-migrate, #btn-finalize').prop('disabled', !res.ready);
        });
    });

    $('#btn-verify-license').on('click', function () {
        var code = $.trim($('#input-purchase-code').val());
        postAction('verify', { purchase_code: code }, $(this), 1, function (res) {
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

    $('#btn-run-backup').on('click', function () {
        postAction('backup', {}, $(this), 2);
    });

    $('#btn-upload-zip').on('click', function () {
        var fileInput = $('#input-update-zip')[0];
        if (!fileInput.files || !fileInput.files.length) {
            setStepState(3, false, 'Please select a .zip file first.');
            return;
        }
        var $btn = $(this);
        var origText = $btn.html();
        var fd = new FormData();
        fd.append('update_zip', fileInput.files[0]);
        fd.append(csrfName, csrfHash);

        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
        $.ajax({
            url: baseUrl + '/upload_package',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html(origText);
                var msg = res.message || 'Upload complete.';
                if (res && res.ok) {
                    msg += ' Now click Step 4 (Apply) below to install it.';
                }
                setStepState(3, !!res.ok, msg);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html(origText);
                setStepState(3, false, 'Upload failed (HTTP ' + xhr.status + ').');
            }
        });
    });

    $('#btn-fetch-url').on('click', function () {
        var url = $.trim($('#input-package-url').val());
        postAction('fetch_package', { package_url: url }, $(this), 3, function (res) {
            if (res && res.ok) {
                setStepState(3, true, (res.message || 'Fetched.') + ' Now click Step 4 (Apply) below to install it.');
            }
        });
    });

    $('#btn-apply-update').on('click', function () {
        postAction('apply', {}, $(this), 4);
    });

    $('#btn-run-migrate').on('click', function () {
        postAction('migrate', {}, $(this), 5);
    });

    $('#btn-finalize').on('click', function () {
        postAction('finalize', {}, $(this), 6);
    });

    $(document).on('click', '.btn-rollback', function () {
        pendingRollbackId = $(this).data('id');
        var ver = $(this).data('ver');
        $('#rollback-target-label').text('v' + ver + ' (' + pendingRollbackId + ')');
        $('#confirm-rollback-modal').modal('show');
    });

    $('#btn-confirm-rollback').on('click', function () {
        $('#confirm-rollback-modal').modal('hide');
        if (!pendingRollbackId) return;
        var $msg = $('#rollback-msg');
        $msg.html('<span class="text-info"><i class="fa fa-spinner fa-spin"></i> Restoring backup...</span>');
        var payload = { backup_id: pendingRollbackId };
        payload[csrfName] = csrfHash;
        $.ajax({
            url: baseUrl + '/rollback',
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                if (res && res.ok) {
                    $msg.html('<span class="text-success"><i class="fa fa-check-circle"></i> ' + $('<div>').text(res.message).html() + '</span>');
                } else {
                    $msg.html('<span class="text-danger"><i class="fa fa-times-circle"></i> ' + $('<div>').text((res && res.message) || 'Rollback failed.').html() + '</span>');
                }
            },
            error: function (xhr) {
                $msg.html('<span class="text-danger">Rollback request failed (HTTP ' + xhr.status + ').</span>');
            }
        });
    });
})(jQuery);
</script>
