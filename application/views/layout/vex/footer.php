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
                if (this.parentElement !== document.body) {
                    document.body.appendChild(this);
                }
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
<?php if ($this->router->fetch_class() === 'calendar'): ?>
<script src="<?php echo base_url('backend/fullcalendar/dist/fullcalendar.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/fullcalendar/dist/locale-all.js'); ?>"></script>
<script>
(function($) {
    var $calendar = $('#calendar');
    if (!$calendar.length) return;
    var today = new Date();
    $calendar.fullCalendar({
        header: { center: 'title', right: 'month,agendaWeek,agendaDay', left: 'prev,next,today' },
        firstDay: start_week,
        defaultDate: today,
        defaultView: 'month',
        selectable: true,
        selectHelper: true,
        timezone: 'UTC',
        editable: false,
        eventLimit: false,
        events: { url: baseurl + 'admin/calendar/getevents' },
        eventRender: function(event, element) {
            element.attr('title', event.title + (event.description ? ' - ' + event.description : ''));
            if (!event.url && event.event_type !== 'task') {
                element.on('click', function() { view_event(event.id); });
            }
        },
        dayClick: function(date) {
            <?php if ($this->rbac->hasPrivilege('calendar_to_do_list', 'can_add')): ?>
            var $m = $('#newEventModal');
            $('#input-field').val('');
            $('#desc-field').val('');
            var dt = new Date(date);
            if ($('.event_from', $m).data('DateTimePicker')) $('.event_from', $m).data('DateTimePicker').date(dt);
            if ($('.event_to', $m).data('DateTimePicker')) $('.event_to', $m).data('DateTimePicker').date(dt);
            $m.modal('show');
            <?php endif; ?>
            return false;
        }
    });

    window.view_event = function(id) {
        if (typeof id === 'undefined') return;
        $('.selectevent').find('.cpicker-big').removeClass('cpicker-big').addClass('cpicker-small');
        $.ajax({
            url: baseurl + 'admin/calendar/view_event/' + id,
            type: 'POST',
            dataType: 'json',
            success: function(msg) {
                $('#event_title').val(msg.event_title);
                $('#event_desc').text(msg.event_description);
                $('#eventid').val(id);
                $('input:radio[name=eventtype][value="' + msg.event_type + '"]').prop('checked', true);
                var $vm = $('#viewEventModal');
                if ($('.event_from', $vm).data('DateTimePicker')) $('.event_from', $vm).data('DateTimePicker').date(new Date(msg.start_date));
                if ($('.event_to', $vm).data('DateTimePicker')) $('.event_to', $vm).data('DateTimePicker').date(new Date(msg.end_date));
                $('#event_color').val(msg.event_color);
                $('#delete_event').attr('onclick', "deleteevent(" + id + ",'Event')");
                $('#' + msg.colorid).removeClass('cpicker-small').addClass('cpicker-big');
                $vm.modal('show');
            }
        });
    };

    window.deleteevent = function(id, msg) {
        if (typeof id === 'undefined') return;
        if (confirm("<?php echo html_escape($this->lang->line('are_you_sure_want_to_delete')); ?>")) {
            $.ajax({
                url: baseurl + 'admin/calendar/delete_event/' + id,
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'fail') errorMsg(res.message);
                    else { successMsg(msg + " <?php echo html_escape($this->lang->line('delete_message')); ?>"); window.location.reload(true); }
                }
            });
        }
    };

    $('#addevent_form').on('submit', function(e) {
        e.preventDefault();
        $('.submit_addevent').prop('disabled', true);
        $.ajax({
            url: baseurl + 'admin/calendar/saveevent',
            type: 'POST',
            data: new FormData(this),
            dataType: 'json',
            contentType: false, cache: false, processData: false,
            success: function(res) {
                if (res.status === 'fail') {
                    var msg = ''; $.each(res.error, function(i, v) { msg += v; }); errorMsg(msg);
                } else {
                    successMsg(res.message); window.location.reload(true);
                }
                $('.submit_addevent').prop('disabled', false);
            }
        });
    });

    $('#updateevent_form').on('submit', function(e) {
        e.preventDefault();
        $('.submit_update').prop('disabled', true);
        $.ajax({
            url: baseurl + 'admin/calendar/updateevent',
            type: 'POST',
            data: new FormData(this),
            dataType: 'json',
            contentType: false, cache: false, processData: false,
            success: function(res) {
                if (res.status === 'fail') {
                    var msg = ''; $.each(res.error, function(i, v) { msg += v; }); errorMsg(msg);
                } else {
                    successMsg(res.message); window.location.reload(true);
                }
                $('.submit_update').prop('disabled', false);
            }
        });
    });

    $('body').on('click', '.cpicker', function() {
        var color = $(this).data('color');
        if ($(this).hasClass('cpicker-big')) return false;
        $(this).parents('.cpicker-wrapper').find('.cpicker-big').removeClass('cpicker-big').addClass('cpicker-small');
        $(this).removeClass('cpicker-small').addClass('cpicker-big');
        if ($(this).hasClass('calendar-cpicker')) {
            $('input[name="eventcolor"]').val(color);
        }
    });
})(jQuery);
</script>
<?php endif; ?>

<?php if ($this->router->fetch_class() === 'schsettings'): ?>
<script>
function toggleTheme() {
    var html = document.documentElement;
    var isDark = html.getAttribute('data-bs-theme') === 'dark';
    var next = isDark ? 'light' : 'dark';
    html.setAttribute('data-bs-theme', next);
    document.body.classList.toggle('dark', next === 'dark');
    document.body.classList.toggle('light-mode', next !== 'dark');
    var bgInput = document.querySelector('.theme_background');
    if (bgInput) bgInput.value = (next === 'dark') ? 'dark' : 'light-mode';
    var icon = document.getElementById('theme-icon');
    if (icon) icon.className = (next === 'dark') ? 'icon-moon-star' : 'icon-sun';
}
(function($) {
    $(document).on('click', '.theme-link:not(.colorPickerBtn)', function() {
        var color = $(this).data('theme');
        if (!color) return;
        document.documentElement.style.setProperty('--bs-primary', color);
        $('.theme_color').val(color);
        $('.theme_type').val('preset');
        $('.theme-link').removeClass('active');
        $(this).addClass('active');
    });
    $(document).on('click', '.togglewide', function() {
        var $c = $('.layout-page > .content-wrapper > div').first();
        var isFluid = $c.hasClass('container-fluid');
        $c.toggleClass('container-fluid', !isFluid).toggleClass('container-xxl', isFluid);
        $('.theme_content').val(isFluid ? 'container-xxl' : 'container-fluid');
        $('#content-icon').attr('class', isFluid ? 'icon-minimize' : 'icon-maximize');
    });
})(jQuery);
</script>
<?php endif; ?>
</body>
</html>
