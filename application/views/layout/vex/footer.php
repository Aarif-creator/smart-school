                </div><!-- /.container-xxl -->

                <footer class="content-footer footer bg-footer-theme">
                    <div class="container-xxl">
                        <div class="footer-container d-flex align-items-center justify-content-between py-3 flex-md-row flex-column">
                            <div class="text-body">
                                &copy; <?php echo date('Y'); ?> <?php echo html_escape($this->customlib->getAppName()); ?>
                            </div>
                        </div>
                    </div>
                </footer>
            </div><!-- /.content-wrapper -->
        </div><!-- /.layout-page -->
    </div><!-- /.layout-container -->
    <div class="layout-overlay layout-menu-toggle"></div>
</div><!-- /.layout-wrapper -->

<!-- Session Switcher Modal -->
<div class="modal fade" id="sessionModal" tabindex="-1" aria-labelledby="sessionModalLabel" aria-hidden="true">
    <form action="<?php echo site_url('admin/admin/activeSession'); ?>" id="form_modal_session">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sessionModalLabel"><?php echo $this->lang->line('current_session'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body sessionmodal_body"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary submit_session" data-loading-text="<i class='fa fa-spinner fa-spin'></i> <?php echo html_escape($this->lang->line('please_wait')); ?>">
                        <?php echo $this->lang->line('save'); ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Vex Bootstrap 5 Core JS -->
<script src="<?php echo base_url('backend/vex/js/bootstrap.js'); ?>"></script>
<script src="<?php echo base_url('backend/vex/perfect-scrollbar/perfect-scrollbar.js'); ?>"></script>
<script src="<?php echo base_url('backend/vex/js/menu.js'); ?>"></script>

<!-- Smart School Core JS & Plugins -->
<script src="<?php echo base_url('backend/toast-alert/toastr.js'); ?>"></script>
<script src="<?php echo base_url('backend/plugins/select2/select2.full.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/dist/js/moment.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/plugins/datepicker/bootstrap-datepicker.js'); ?>"></script>
<script src="<?php echo base_url('backend/plugins/daterangepicker/daterangepicker.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/school-custom.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/school-admin-custom.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/sstoast.js'); ?>"></script>

<!-- BS3 -> BS5 Bridge Script (for legacy inner Smart School modules) -->
<script>
(function($) {
    // 1. Initialize Vex vertical menu
    var menuEl = document.getElementById('layout-menu');
    if (menuEl && typeof Menu !== 'undefined') {
        new Menu(menuEl, { orientation: 'vertical' });
    }
    document.querySelectorAll('.layout-menu-toggle').forEach(function(el) {
        el.addEventListener('click', function() {
            if (window.Helpers && typeof window.Helpers.toggleCollapsed === 'function') {
                window.Helpers.toggleCollapsed();
            } else {
                document.documentElement.classList.toggle('layout-menu-expanded');
            }
        });
    });

    // 2. Bridge BS3 data-toggle/data-dismiss attributes to BS5
    function bridgeBs3Attributes(root) {
        $(root).find('[data-toggle="modal"]').each(function() {
            $(this).attr('data-bs-toggle', 'modal');
        });
        $(root).find('[data-dismiss="modal"]').each(function() {
            $(this).attr('data-bs-dismiss', 'modal');
        });
        $(root).find('[data-toggle="tab"]').each(function() {
            $(this).attr('data-bs-toggle', 'tab');
        });
    }
    bridgeBs3Attributes(document);

    // 3. Bridge jQuery $().modal('show'|'hide'|options) & $().button('loading'|'reset') to BS5
    if ($.fn && typeof bootstrap !== 'undefined') {
        $.fn.modal = function(action) {
            return this.each(function() {
                var opts = (typeof action === 'object' && action !== null) ? {
                    backdrop: action.backdrop !== undefined ? action.backdrop : true,
                    keyboard: action.keyboard !== undefined ? action.keyboard : true
                } : undefined;
                var instance = bootstrap.Modal.getOrCreateInstance(this, opts);
                if (action === 'hide') {
                    instance.hide();
                } else if (action === 'toggle') {
                    instance.toggle();
                } else if (typeof action === 'object' && action !== null) {
                    if (action.show !== false) instance.show();
                } else {
                    instance.show();
                }
            });
        };
        $.fn.button = function(state) {
            return this.each(function() {
                var $btn = $(this);
                if (state === 'loading') {
                    $btn.data('orig-html', $btn.html()).prop('disabled', true);
                    if ($btn.data('loading-text')) $btn.html($btn.data('loading-text'));
                } else if (state === 'reset') {
                    $btn.prop('disabled', false);
                    if ($btn.data('orig-html')) $btn.html($btn.data('orig-html'));
                }
            });
        };
    }
})(jQuery);
</script>
</body>
</html>
