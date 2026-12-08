<?php
$vx_staff_present = isset($Staffattendence_data) ? (int) $Staffattendence_data : 0;
$vx_staff_total   = isset($getTotalStaff_data) ? (int) $getTotalStaff_data : 0;
$vx_students_tot  = isset($total_students) ? (int) $total_students : 0;
$vx_stu_present   = isset($attendence_data) ? (int) (($attendence_data['total_half_day'] ?? 0) + ($attendence_data['total_late'] ?? 0) + ($attendence_data['total_present'] ?? 0)) : 0;
$vx_stu_pct       = ($vx_students_tot > 0) ? round(($vx_stu_present / $vx_students_tot) * 100) : 0;
$vx_staff_pct     = isset($percentTotalStaff_data) ? round((float) $percentTotalStaff_data) : 0;
$vx_fees_pct      = isset($fessprogressbar) ? round((float) $fessprogressbar) : 0;

$can_students = $this->rbac->hasPrivilege('student', 'can_view');
$can_staff    = $this->rbac->hasPrivilege('staff', 'can_view') || $this->rbac->hasPrivilege('staff_present_today_widegts', 'can_view');
$can_fees     = $this->module_lib->hasActive('fees_collection') && ($this->rbac->hasPrivilege('fees_overview_widegts', 'can_view') || $this->rbac->hasPrivilege('fees_awaiting_payment_widegts', 'can_view'));
$can_enquiry  = $this->module_lib->hasActive('front_office') && $this->rbac->hasPrivilege('enquiry_overview_widegts', 'can_view');
$can_stu_att  = $this->module_lib->hasActive('student_attendance') && ($this->rbac->hasPrivilege('student_present_today_widegts', 'can_view') || $can_students);
$can_monthly  = ($this->module_lib->hasActive('fees_collection') || $this->module_lib->hasActive('expense')) && $this->rbac->hasPrivilege('fees_collection_and_expense_monthly_chart', 'can_view');
$can_yearly   = ($this->module_lib->hasActive('fees_collection') || $this->module_lib->hasActive('expense')) && $this->rbac->hasPrivilege('fees_collection_and_expense_yearly_chart', 'can_view');
$can_inc_d    = $this->module_lib->hasActive('income') && $this->rbac->hasPrivilege('income_donut_graph', 'can_view');
$can_exp_d    = $this->module_lib->hasActive('expense') && $this->rbac->hasPrivilege('expense_donut_graph', 'can_view');
?>

<link rel="stylesheet" href="<?php echo base_url('backend/vex/apex-charts/apex-charts.css'); ?>" />

<?php if (ENVIRONMENT != 'production'): ?>
<div class="alert alert-warning alert-dismissible mb-4" role="alert">
    <strong>Environment: <?php echo html_escape(ENVIRONMENT); ?></strong> — Switch back to <code>production</code> in <code>index.php</code> when live.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($mysqlVersion && $sqlMode && strpos($sqlMode->mode, 'ONLY_FULL_GROUP_BY') !== false): ?>
<div class="alert alert-danger mb-4" role="alert">
    MySQL <code>ONLY_FULL_GROUP_BY</code> is enabled. Please disable it in <code>sql_mode</code>.
</div>
<?php endif; ?>

<!-- Row 1: Vex Analytics Hero + Today's Pulse (RBAC-aware for all staff/teachers) -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 vex-hero-card h-100">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div>
                        <h4 class="text-white mb-1">Welcome back, <?php echo html_escape($this->customlib->getAdminSessionUserName()); ?></h4>
                        <p class="mb-0 opacity-75">
                            <?php echo html_escape($this->setting_model->getCurrentSchoolName()); ?> &middot; Session <?php echo html_escape($this->setting_model->getCurrentSessionName()); ?>
                        </p>
                    </div>
                    <span class="badge bg-white text-primary px-3 py-2 rounded-pill">Live Overview</span>
                </div>

                <div class="row g-3 mt-1">
                    <?php if ($can_students): ?>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo $vx_students_tot; ?></div>
                            <small class="opacity-75">Total Students</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_staff): ?>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo $vx_staff_present; ?>/<?php echo $vx_staff_total; ?></div>
                            <small class="opacity-75">Staff Present</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_fees): ?>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo isset($total_paid) ? (int) $total_paid : 0; ?>/<?php echo isset($total_fees) ? (int) $total_fees : 0; ?></div>
                            <small class="opacity-75">Fees Paid</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_enquiry): ?>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo isset($total_complete) ? (int) $total_complete : 0; ?>/<?php echo isset($total_enquiry) ? (int) $total_enquiry : 0; ?></div>
                            <small class="opacity-75">Converted Leads</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!$can_fees && !$can_enquiry): ?>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo date('d M'); ?></div>
                            <small class="opacity-75"><?php echo date('l'); ?></small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between pb-2">
                <h5 class="card-title mb-0">Today's Pulse</h5>
                <small class="text-body-secondary">Real-time</small>
            </div>
            <div class="card-body d-flex flex-column justify-content-between gap-3">
                <?php if ($can_stu_att): ?>
                <div class="d-flex align-items-center">
                    <span class="badge bg-label-primary p-2 me-3 rounded"><i class="icon-base ti tabler-school icon-md"></i></span>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-medium">Student Attendance</span>
                            <strong><?php echo $vx_stu_pct; ?>%</strong>
                        </div>
                        <div class="progress" style="height:6px;"><div class="progress-bar" style="width:<?php echo $vx_stu_pct; ?>%"></div></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($can_staff): ?>
                <div class="d-flex align-items-center">
                    <span class="badge bg-label-success p-2 me-3 rounded"><i class="icon-base ti tabler-users icon-md"></i></span>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-medium">Staff Attendance</span>
                            <strong><?php echo $vx_staff_pct; ?>%</strong>
                        </div>
                        <div class="progress" style="height:6px;"><div class="progress-bar bg-success" style="width:<?php echo $vx_staff_pct; ?>%"></div></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($can_fees): ?>
                <div class="d-flex align-items-center">
                    <span class="badge bg-label-info p-2 me-3 rounded"><i class="icon-base ti tabler-currency-dollar icon-md"></i></span>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-medium">Fees Collection</span>
                            <strong><?php echo $vx_fees_pct; ?>%</strong>
                        </div>
                        <div class="progress" style="height:6px;"><div class="progress-bar bg-info" style="width:<?php echo $vx_fees_pct; ?>%"></div></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!$can_stu_att && !$can_staff && !$can_fees): ?>
                <div class="d-flex flex-column gap-2">
                    <a href="<?php echo base_url('admin/calendar/events'); ?>" class="btn btn-label-primary w-100 justify-content-start">
                        <i class="icon-base ti tabler-calendar me-2"></i> <?php echo $this->lang->line('calendar'); ?>
                    </a>
                    <a href="<?php echo base_url('admin/staff/profile/' . ($this->customlib->getStaffID())); ?>" class="btn btn-label-secondary w-100 justify-content-start">
                        <i class="icon-base ti tabler-user me-2"></i> <?php echo $this->lang->line('my_profile'); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Vuexy-Style Monthly Bar Report + Yearly Smooth Area -->
<?php if ($can_monthly || $can_yearly): ?>
<div class="row g-4 mb-4">
    <?php if ($can_monthly): ?>
    <div class="<?php echo $can_yearly ? 'col-lg-6' : 'col-lg-12'; ?>">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between pb-0">
                <div>
                    <h5 class="card-title mb-1"><?php echo $this->lang->line('fees_collection_expenses_for'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?> Overview</small>
                </div>
                <span class="badge bg-label-primary">Monthly</span>
            </div>
            <div class="card-body">
                <div id="vexBarChart" style="min-height:270px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_yearly): ?>
    <div class="<?php echo $can_monthly ? 'col-lg-6' : 'col-lg-12'; ?>">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between pb-0">
                <div>
                    <h5 class="card-title mb-1"><?php echo $this->lang->line('fees_collection_expenses_for_session'); ?></h5>
                    <small class="text-body-secondary">Session <?php echo html_escape($this->setting_model->getCurrentSessionName()); ?></small>
                </div>
                <span class="badge bg-label-success">Yearly Trend</span>
            </div>
            <div class="card-body">
                <div id="vexYearlyChart" style="min-height:270px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Row 3: Vuexy Segmented Tracker + Income & Expense Donuts -->
<?php if ($can_stu_att || $can_inc_d || $can_exp_d): ?>
<div class="row g-4 mb-4">
    <?php if ($can_stu_att): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between pb-0">
                <div>
                    <h5 class="card-title mb-1">Attendance Tracker</h5>
                    <small class="text-body-secondary">Today's Presence</small>
                </div>
                <span class="badge bg-label-primary"><?php echo $vx_stu_present; ?> / <?php echo $vx_students_tot; ?></span>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <div id="vexTrackerGauge" style="min-height:230px;"></div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-label-success p-2 rounded"><i class="icon-base ti tabler-users"></i></span>
                        <div>
                            <small class="text-body-secondary d-block">Staff</small>
                            <strong><?php echo $vx_staff_pct; ?>%</strong>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-label-info p-2 rounded"><i class="icon-base ti tabler-school"></i></span>
                        <div>
                            <small class="text-body-secondary d-block">Students</small>
                            <strong><?php echo $vx_stu_pct; ?>%</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_inc_d): ?>
    <div class="<?php echo $can_stu_att ? 'col-lg-4 col-md-6' : 'col-lg-6'; ?>">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('income'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?></small>
                </div>
                <span class="badge bg-label-success">Breakdown</span>
            </div>
            <div class="card-body">
                <div id="vexIncomeDonut" style="min-height:270px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_exp_d): ?>
    <div class="<?php echo $can_stu_att ? 'col-lg-4 col-md-12' : 'col-lg-6'; ?>">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('expense'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?></small>
                </div>
                <span class="badge bg-label-danger">Breakdown</span>
            </div>
            <div class="card-body">
                <div id="vexExpenseDonut" style="min-height:270px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Row 4: Overview Cards -->
<div class="row g-4">
    <?php if ($can_fees && !empty($fees_overview)): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="badge bg-label-primary p-2 rounded"><i class="icon-base ti tabler-cash"></i></span>
                <h5 class="card-title mb-0"><?php echo $this->lang->line('fees_overview'); ?></h5>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $fees_overview['total_unpaid']; ?> <?php echo $this->lang->line('unpaid'); ?></span><strong><?php echo round($fees_overview['unpaid_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-danger" style="width:<?php echo $fees_overview['unpaid_progress']; ?>%"></div></div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $fees_overview['total_partial']; ?> <?php echo $this->lang->line('partial'); ?></span><strong><?php echo round($fees_overview['partial_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-warning" style="width:<?php echo $fees_overview['partial_progress']; ?>%"></div></div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $fees_overview['total_paid']; ?> <?php echo $this->lang->line('paid'); ?></span><strong><?php echo round($fees_overview['paid_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-success" style="width:<?php echo $fees_overview['paid_progress']; ?>%"></div></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($can_enquiry && !empty($enquiry_overview)): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="badge bg-label-info p-2 rounded"><i class="icon-base ti tabler-trending-up"></i></span>
                <h5 class="card-title mb-0"><?php echo $this->lang->line('enquiry_overview'); ?></h5>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $enquiry_overview['active']; ?> <?php echo $this->lang->line('active'); ?></span><strong><?php echo round($enquiry_overview['active_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-primary" style="width:<?php echo $enquiry_overview['active_progress']; ?>%"></div></div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $enquiry_overview['won']; ?> <?php echo $this->lang->line('won'); ?></span><strong><?php echo round($enquiry_overview['won_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-success" style="width:<?php echo $enquiry_overview['won_progress']; ?>%"></div></div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1"><span><?php echo (int) $enquiry_overview['lost']; ?> <?php echo $this->lang->line('lost'); ?></span><strong><?php echo round($enquiry_overview['lost_progress'], 1); ?>%</strong></div>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-danger" style="width:<?php echo $enquiry_overview['lost_progress']; ?>%"></div></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($this->module_lib->hasActive('library') && $this->rbac->hasPrivilege('book_overview_widegts', 'can_view') && !empty($book_overview)): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="badge bg-label-warning p-2 rounded"><i class="icon-base ti tabler-book"></i></span>
                <h5 class="card-title mb-0"><?php echo $this->lang->line('library_overview'); ?></h5>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <div class="d-flex justify-content-between align-items-center p-3 rounded bg-label-warning">
                    <span><?php echo $this->lang->line('due_for_return'); ?></span>
                    <strong><?php echo (int) $book_overview['dueforreturn']; ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center p-3 rounded bg-label-success">
                    <span><?php echo $this->lang->line('returned'); ?></span>
                    <strong><?php echo (int) $book_overview['forreturn']; ?></strong>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="<?php echo base_url('backend/vex/apex-charts/apexcharts.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof ApexCharts === 'undefined') return;
    var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var textMuted = isDark ? '#9a97b0' : '#6d6b77';
    var headingColor = isDark ? '#e4e6f4' : '#2f2b3d';
    var primary = getComputedStyle(document.documentElement).getPropertyValue('--bs-primary').trim() || '#7367f0';
    var vxColors = [primary, '#00bad1', '#28c76f', '#ff9f43', '#ea5455', '#a8aaae'];

    // 1. Vuexy-style rounded bar chart (no heavy gridlines)
    var barEl = document.getElementById('vexBarChart');
    if (barEl) {
        new ApexCharts(barEl, {
            chart: { type: 'bar', height: 270, toolbar: { show: false }, fontFamily: 'Public Sans, sans-serif' },
            series: [
                <?php if ($this->module_lib->hasActive('income')): ?>{ name: 'Collection', data: <?php echo json_encode(array_map('floatval', $days_collection ?? [])); ?> },<?php endif; ?>
                <?php if ($this->module_lib->hasActive('expense')): ?>{ name: 'Expense', data: <?php echo json_encode(array_map('floatval', $days_expense ?? [])); ?> }<?php endif; ?>
            ],
            colors: [primary, 'rgba(115, 103, 240, 0.22)'],
            plotOptions: { bar: { borderRadius: 6, columnWidth: '46%', borderRadiusApplication: 'end' } },
            dataLabels: { enabled: false },
            xaxis: { categories: <?php echo json_encode($current_month_days ?? []); ?>, labels: { style: { colors: textMuted, fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { show: false },
            grid: { show: false, padding: { top: 0, right: 0, bottom: -6, left: -10 } },
            legend: { position: 'top', horizontalAlign: 'left', markers: { radius: 12 }, labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    // 2. Vuexy-style smooth area wave (Average Daily Sales look)
    var yearlyEl = document.getElementById('vexYearlyChart');
    if (yearlyEl) {
        new ApexCharts(yearlyEl, {
            chart: { type: 'area', height: 270, toolbar: { show: false }, fontFamily: 'Public Sans, sans-serif' },
            series: [
                <?php if ($this->module_lib->hasActive('income')): ?>{ name: 'Collection', data: <?php echo json_encode(array_map('floatval', $yearly_collection ?? [])); ?> },<?php endif; ?>
                <?php if ($this->module_lib->hasActive('expense')): ?>{ name: 'Expense', data: <?php echo json_encode(array_map('floatval', $yearly_expense ?? [])); ?> }<?php endif; ?>
            ],
            colors: ['#28c76f', '#ff9f43'],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.42, opacityTo: 0.02, stops: [0, 95, 100] } },
            dataLabels: { enabled: false },
            xaxis: { categories: <?php echo json_encode($total_month ?? []); ?>, labels: { style: { colors: textMuted, fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { show: false },
            grid: { show: false, padding: { top: 0, right: 6, bottom: -6, left: 6 } },
            legend: { position: 'top', horizontalAlign: 'left', markers: { radius: 12 }, labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    // 3. Vuexy-style Segmented Radial Tracker (Support Tracker look)
    var trackerEl = document.getElementById('vexTrackerGauge');
    if (trackerEl) {
        new ApexCharts(trackerEl, {
            chart: { type: 'radialBar', height: 240, fontFamily: 'Public Sans, sans-serif' },
            series: [<?php echo (int) $vx_stu_pct; ?>],
            labels: ['Present Today'],
            colors: [primary],
            plotOptions: {
                radialBar: {
                    offsetY: 10,
                    startAngle: -140,
                    endAngle: 130,
                    hollow: { size: '65%' },
                    track: { background: 'transparent', strokeWidth: '100%' },
                    dataLabels: {
                        name: { offsetY: -12, color: textMuted, fontSize: '13px', fontWeight: 400 },
                        value: { offsetY: 8, color: headingColor, fontSize: '34px', fontWeight: 600 }
                    }
                }
            },
            fill: {
                type: 'gradient',
                gradient: { shade: 'dark', shadeIntensity: 0.4, inverseColors: false, opacityFrom: 1, opacityTo: 0.65, stops: [30, 70, 100] }
            },
            stroke: { dashArray: 9 },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    // 4. Income & Expense Donuts
    var incEl = document.getElementById('vexIncomeDonut');
    if (incEl) {
        var incLabels = <?php echo json_encode(array_map(function($v){ return $v['income_category']; }, $incomegraph ?? [])); ?>;
        var incData   = <?php echo json_encode(array_map(function($v){ return (float) $v['total']; }, $incomegraph ?? [])); ?>;
        if (!incData.length) { incLabels = ['No Data']; incData = [1]; }
        new ApexCharts(incEl, {
            chart: { type: 'donut', height: 270, fontFamily: 'Public Sans, sans-serif' },
            labels: incLabels, series: incData, colors: vxColors,
            plotOptions: { pie: { donut: { size: '72%', labels: { show: true, total: { show: true, label: 'Income', color: textMuted } } } } },
            dataLabels: { enabled: false }, stroke: { width: 0 },
            legend: { position: 'bottom', labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    var expEl = document.getElementById('vexExpenseDonut');
    if (expEl) {
        var expLabels = <?php echo json_encode(array_map(function($v){ return $v['exp_category']; }, $expensegraph ?? [])); ?>;
        var expData   = <?php echo json_encode(array_map(function($v){ return (float) $v['total']; }, $expensegraph ?? [])); ?>;
        if (!expData.length) { expLabels = ['No Data']; expData = [1]; }
        new ApexCharts(expEl, {
            chart: { type: 'donut', height: 270, fontFamily: 'Public Sans, sans-serif' },
            labels: expLabels, series: expData, colors: ['#ea5455', '#ff9f43', primary, '#00bad1', '#28c76f', '#a8aaae'],
            plotOptions: { pie: { donut: { size: '72%', labels: { show: true, total: { show: true, label: 'Expense', color: textMuted } } } } },
            dataLabels: { enabled: false }, stroke: { width: 0 },
            legend: { position: 'bottom', labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }
});
</script>
