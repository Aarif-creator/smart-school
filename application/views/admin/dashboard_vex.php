<?php
$vx_staff_present = isset($Staffattendence_data) ? (int) $Staffattendence_data : 0;
$vx_staff_total   = isset($getTotalStaff_data) ? (int) $getTotalStaff_data : 0;
$vx_students_tot  = isset($total_students) ? (int) $total_students : 0;
$vx_stu_present   = isset($attendence_data) ? (int) (($attendence_data['total_half_day'] ?? 0) + ($attendence_data['total_late'] ?? 0) + ($attendence_data['total_present'] ?? 0)) : 0;
$vx_stu_pct       = ($vx_students_tot > 0) ? round(($vx_stu_present / $vx_students_tot) * 100) : 0;
$vx_staff_pct     = isset($percentTotalStaff_data) ? round((float) $percentTotalStaff_data) : 0;
$vx_fees_pct      = isset($fessprogressbar) ? round((float) $fessprogressbar) : 0;
?>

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

<!-- Row 1: Vex Analytics Hero + Today's Pulse -->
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
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo $vx_students_tot; ?></div>
                            <small class="opacity-75">Total Students</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo $vx_staff_present; ?>/<?php echo $vx_staff_total; ?></div>
                            <small class="opacity-75">Staff Present</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo isset($total_paid) ? (int) $total_paid : 0; ?>/<?php echo isset($total_fees) ? (int) $total_fees : 0; ?></div>
                            <small class="opacity-75">Fees Paid</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="vex-stat-box">
                            <div class="fs-5 fw-bold"><?php echo isset($total_complete) ? (int) $total_complete : 0; ?>/<?php echo isset($total_enquiry) ? (int) $total_enquiry : 0; ?></div>
                            <small class="opacity-75">Converted Leads</small>
                        </div>
                    </div>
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
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Monthly Bar Chart + Income Donut -->
<div class="row g-4 mb-4">
    <?php if (($this->module_lib->hasActive('fees_collection') || $this->module_lib->hasActive('expense')) && $this->rbac->hasPrivilege('fees_collection_and_expense_monthly_chart', 'can_view')): ?>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('fees_collection_expenses_for'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?></small>
                </div>
                <span class="badge bg-label-primary">Monthly</span>
            </div>
            <div class="card-body">
                <div id="vexBarChart" style="min-height:290px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($this->module_lib->hasActive('income') && $this->rbac->hasPrivilege('income_donut_graph', 'can_view')): ?>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('income'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?></small>
                </div>
                <span class="badge bg-label-success">Breakdown</span>
            </div>
            <div class="card-body">
                <div id="vexIncomeDonut" style="min-height:290px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Row 3: Yearly Area Chart + Expense Donut -->
<div class="row g-4 mb-4">
    <?php if (($this->module_lib->hasActive('fees_collection') || $this->module_lib->hasActive('expense')) && $this->rbac->hasPrivilege('fees_collection_and_expense_yearly_chart', 'can_view')): ?>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('fees_collection_expenses_for_session'); ?></h5>
                    <small class="text-body-secondary">Session <?php echo html_escape($this->setting_model->getCurrentSessionName()); ?></small>
                </div>
                <span class="badge bg-label-info">Yearly</span>
            </div>
            <div class="card-body">
                <div id="vexYearlyChart" style="min-height:290px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($this->module_lib->hasActive('expense') && $this->rbac->hasPrivilege('expense_donut_graph', 'can_view')): ?>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="card-title mb-0"><?php echo $this->lang->line('expense'); ?></h5>
                    <small class="text-body-secondary"><?php echo $this->lang->line(strtolower(date('F'))) . ' ' . date('Y'); ?></small>
                </div>
                <span class="badge bg-label-danger">Breakdown</span>
            </div>
            <div class="card-body">
                <div id="vexExpenseDonut" style="min-height:290px;"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Row 4: Overview Cards -->
<div class="row g-4">
    <?php if ($this->module_lib->hasActive('fees_collection') && $this->rbac->hasPrivilege('fees_overview_widegts', 'can_view') && !empty($fees_overview)): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title mb-0"><?php echo $this->lang->line('fees_overview'); ?></h5></div>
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

    <?php if ($this->module_lib->hasActive('front_office') && $this->rbac->hasPrivilege('enquiry_overview_widegts', 'can_view') && !empty($enquiry_overview)): ?>
    <div class="col-lg-4 col-md-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title mb-0"><?php echo $this->lang->line('enquiry_overview'); ?></h5></div>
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
            <div class="card-header"><h5 class="card-title mb-0"><?php echo $this->lang->line('library_overview'); ?></h5></div>
            <div class="card-body d-flex flex-column gap-3">
                <div class="d-flex justify-content-between align-items-center p-2 rounded bg-label-warning">
                    <span><?php echo $this->lang->line('due_for_return'); ?></span>
                    <strong><?php echo (int) $book_overview['dueforreturn']; ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center p-2 rounded bg-label-success">
                    <span><?php echo $this->lang->line('returned'); ?></span>
                    <strong><?php echo (int) $book_overview['forreturn']; ?></strong>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof ApexCharts === 'undefined') return;
    var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    var textMuted = isDark ? '#9a97b0' : '#6d6b77';
    var borderColor = isDark ? '#44485e' : '#e6e6e8';
    var vxColors = ['#7367f0', '#00bad1', '#28c76f', '#ff9f43', '#ea5455', '#a8aaae'];

    var barEl = document.getElementById('vexBarChart');
    if (barEl) {
        new ApexCharts(barEl, {
            chart: { type: 'bar', height: 290, toolbar: { show: false }, fontFamily: 'Public Sans, sans-serif' },
            series: [
                <?php if ($this->module_lib->hasActive('income')): ?>{ name: 'Collection', data: <?php echo json_encode(array_map('floatval', $days_collection ?? [])); ?> },<?php endif; ?>
                <?php if ($this->module_lib->hasActive('expense')): ?>{ name: 'Expense', data: <?php echo json_encode(array_map('floatval', $days_expense ?? [])); ?> }<?php endif; ?>
            ],
            colors: ['#7367f0', '#ea5455'],
            plotOptions: { bar: { borderRadius: 6, columnWidth: '48%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: <?php echo json_encode($current_month_days ?? []); ?>, labels: { style: { colors: textMuted, fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { style: { colors: textMuted, fontSize: '11px' } } },
            grid: { borderColor: borderColor, strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'left', labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    var yearlyEl = document.getElementById('vexYearlyChart');
    if (yearlyEl) {
        new ApexCharts(yearlyEl, {
            chart: { type: 'area', height: 290, toolbar: { show: false }, fontFamily: 'Public Sans, sans-serif' },
            series: [
                <?php if ($this->module_lib->hasActive('income')): ?>{ name: 'Collection', data: <?php echo json_encode(array_map('floatval', $yearly_collection ?? [])); ?> },<?php endif; ?>
                <?php if ($this->module_lib->hasActive('expense')): ?>{ name: 'Expense', data: <?php echo json_encode(array_map('floatval', $yearly_expense ?? [])); ?> }<?php endif; ?>
            ],
            colors: ['#28c76f', '#ff9f43'],
            stroke: { curve: 'smooth', width: 2.5 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 0.9, opacityFrom: 0.35, opacityTo: 0.04 } },
            dataLabels: { enabled: false },
            xaxis: { categories: <?php echo json_encode($total_month ?? []); ?>, labels: { style: { colors: textMuted, fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { labels: { style: { colors: textMuted, fontSize: '11px' } } },
            grid: { borderColor: borderColor, strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'left', labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }

    var incEl = document.getElementById('vexIncomeDonut');
    if (incEl) {
        var incLabels = <?php echo json_encode(array_map(function($v){ return $v['income_category']; }, $incomegraph ?? [])); ?>;
        var incData   = <?php echo json_encode(array_map(function($v){ return (float) $v['total']; }, $incomegraph ?? [])); ?>;
        if (!incData.length) { incLabels = ['No Data']; incData = [1]; }
        new ApexCharts(incEl, {
            chart: { type: 'donut', height: 290, fontFamily: 'Public Sans, sans-serif' },
            labels: incLabels, series: incData, colors: vxColors,
            plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Income', color: textMuted } } } } },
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
            chart: { type: 'donut', height: 290, fontFamily: 'Public Sans, sans-serif' },
            labels: expLabels, series: expData, colors: ['#ea5455', '#ff9f43', '#7367f0', '#00bad1', '#28c76f', '#a8aaae'],
            plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Expense', color: textMuted } } } } },
            dataLabels: { enabled: false }, stroke: { width: 0 },
            legend: { position: 'bottom', labels: { colors: textMuted } },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }
});
</script>
