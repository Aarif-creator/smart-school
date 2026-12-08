<?php
$theme_setting = $this->customlib->getCurrentThemeSetting();
$is_dark       = (!empty($theme_setting['theme_background']) && $theme_setting['theme_background'] === 'dark');
$theme_color   = !empty($theme_setting['theme_color']) ? trim($theme_setting['theme_color']) : '#7367f0';
$is_rtl        = ($this->customlib->getRTL() !== '');
$result        = $this->customlib->getLoggedInUserData();
?>
<!doctype html>
<html lang="en" class="layout-navbar-fixed layout-menu-fixed layout-compact" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>" data-bs-theme="<?php echo $is_dark ? 'dark' : 'light'; ?>">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title><?php echo html_escape($this->customlib->getAppName()); ?></title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $this->customlib->getBaseUrl(); ?>uploads/school_content/admin_small_logo/<?php echo $this->setting_model->getAdminsmalllogo(); ?>" />

    <!-- Fonts & Vex Bootstrap 5 Core -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?php echo base_url('backend/vex/fonts/vex-icons.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/vex/css/core.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/vex/perfect-scrollbar/perfect-scrollbar.css'); ?>" />

    <!-- Legacy Smart School Plugin CSS for inner modules -->
    <link rel="stylesheet" href="<?php echo base_url('backend/dist/css/font-awesome.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/plugins/datepicker/datepicker3.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/plugins/daterangepicker/daterangepicker-bs3.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/toast-alert/toastr.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/plugins/select2/select2.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo base_url('backend/vex/css/vex-bs3-bridge.css?v=3'); ?>" />
    <?php if ($this->router->fetch_class() === 'calendar'): ?>
    <link rel="stylesheet" href="<?php echo base_url('backend/fullcalendar/dist/fullcalendar.min.css'); ?>" />
    <?php endif; ?>

    <style>
        :root { --bs-primary: <?php echo html_escape($theme_color); ?>; }
    </style>

    <script src="<?php echo base_url('backend/custom/jquery.min.js'); ?>"></script>
    <script src="<?php echo base_url('backend/vex/js/helpers.js'); ?>"></script>
    <script>
        var baseurl = "<?php echo base_url(); ?>";
        var start_week = <?php echo (int) $this->customlib->getStartWeek(); ?>;
        var chk_validate = "<?php echo html_escape($this->config->item('SSLK')); ?>";
    </script>
</head>
<body class="<?php echo $is_dark ? 'dark' : 'light-mode'; ?>">
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <?php $this->load->view('layout/vex/sidebar'); ?>

        <div class="layout-page">
            <!-- Vex Floating Navbar -->
            <nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
                <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                    <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                        <i class="icon-base ti tabler-menu-2 icon-md"></i>
                    </a>
                </div>

                <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
                    <!-- Search -->
                    <?php if ($this->rbac->hasPrivilege('student', 'can_view')): ?>
                    <form id="header_search_form" action="<?php echo site_url('admin/admin/search'); ?>" method="POST" class="d-flex align-items-center flex-grow-1" style="max-width: 340px;">
                        <?php echo $this->customlib->getCSRF(); ?>
                        <div class="input-group input-group-merge">
                            <span class="input-group-text border-0 bg-transparent ps-1"><i class="icon-base ti tabler-search icon-md"></i></span>
                            <input type="text" name="search_text1" id="search_text1" value="<?php echo set_value('search_text1'); ?>" class="form-control border-0 shadow-none bg-transparent" placeholder="<?php echo html_escape($this->lang->line('search_by_student_name')); ?>" />
                        </div>
                    </form>
                    <?php else: ?>
                    <span class="fw-semibold text-heading"><?php echo html_escape($this->setting_model->getCurrentSchoolName()); ?></span>
                    <?php endif; ?>

                    <ul class="navbar-nav flex-row align-items-center ms-auto gap-1">
                        <li class="nav-item d-none d-md-flex align-items-center me-2">
                            <span class="badge bg-label-primary"><?php echo html_escape($this->setting_model->getCurrentSchoolName()); ?></span>
                        </li>

                        <?php if ($this->module_lib->hasActive('calendar_to_do_list') && $this->rbac->hasPrivilege('calendar_to_do_list', 'can_view')): ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-icon rounded-pill" href="<?php echo base_url('admin/calendar/events'); ?>" title="<?php echo html_escape($this->lang->line('calendar')); ?>">
                                <i class="icon-base ti tabler-calendar icon-md"></i>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if ($this->rbac->hasPrivilege('general_setting', 'can_view')): ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-icon rounded-pill" href="<?php echo site_url('schsettings/backendtheme'); ?>" title="<?php echo html_escape($this->lang->line('backend_theme')); ?>">
                                <i class="icon-base ti tabler-palette icon-md"></i>
                            </a>
                        </li>
                        <?php endif; ?>

                        <!-- Quick Links Mega-Dropdown -->
                        <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown">
                            <a class="nav-link dropdown-toggle hide-arrow btn btn-icon rounded-pill" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="<?php echo html_escape($this->lang->line('quick_links')); ?>">
                                <i class="icon-base ti tabler-layout-grid icon-md"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end vex-quick-links-menu">
                                <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                                    <h6 class="mb-0 fw-semibold"><?php echo html_escape($this->lang->line('quick_links')); ?></h6>
                                </div>
                                <div class="vex-quick-grid">
                                    <?php
                                    $quick_list = side_menu_list('-1');
                                    if (!empty($quick_list)):
                                        foreach ($quick_list as $ql_val):
                                            $m_perm = access_permission_sidebar_remove_pipe($ql_val->access_permissions);
                                            $m_acc  = false;
                                            if (!empty($m_perm)) {
                                                foreach ($m_perm as $mpv) {
                                                    $cp = access_permission_remove_comma($mpv);
                                                    if ($this->rbac->hasPrivilege($cp[0], $cp[1])) {
                                                        $m_acc = true;
                                                        break;
                                                    }
                                                }
                                            }
                                            if ($m_acc && $this->module_lib->hasModule($ql_val->short_code) && $this->module_lib->hasActive($ql_val->short_code)):
                                    ?>
                                    <div class="vex-quick-group">
                                        <h6><i class="<?php echo html_escape($ql_val->icon); ?>"></i> <?php echo $this->lang->line($ql_val->lang_key) ?: html_escape($ql_val->menu); ?></h6>
                                        <?php if (!empty($ql_val->submenus)): ?>
                                        <ul>
                                            <?php
                                            foreach ($ql_val->submenus as $sub_val):
                                                $s_perm = access_permission_sidebar_remove_pipe($sub_val->access_permissions);
                                                $s_acc  = false;
                                                if (!empty($s_perm)) {
                                                    foreach ($s_perm as $spv) {
                                                        $scp = access_permission_remove_comma($spv);
                                                        if ($this->rbac->hasPrivilege($scp[0], $scp[1])) {
                                                            $s_acc = true;
                                                            break;
                                                        }
                                                    }
                                                }
                                                if ($s_acc):
                                                    if (!empty($sub_val->permission_group_id) && !$this->module_lib->hasActive($sub_val->short_code)) {
                                                        continue;
                                                    }
                                            ?>
                                            <li><a href="<?php echo site_url($sub_val->url); ?>"><?php echo $this->lang->line($sub_val->lang_key) ?: html_escape($sub_val->menu); ?></a></li>
                                            <?php endif; endforeach; ?>
                                        </ul>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; endforeach; endif; ?>
                                </div>
                            </div>
                        </li>

                        <!-- User Dropdown -->
                        <?php
                        $file = !empty($result['image']) ? "uploads/staff_images/" . $result['image'] : "uploads/staff_images/no_image.png";
                        ?>
                        <li class="nav-item navbar-dropdown dropdown-user dropdown ms-1">
                            <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <div class="avatar avatar-online">
                                    <img src="<?php echo base_url($file . img_time()); ?>" alt="User" class="rounded-circle" style="object-fit:cover;" />
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?php echo base_url('admin/staff/profile/' . $result['id']); ?>">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-online me-3">
                                                <img src="<?php echo base_url($file . img_time()); ?>" alt="User" class="rounded-circle" style="object-fit:cover;" />
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?php echo html_escape($this->customlib->getAdminSessionUserName()); ?></h6>
                                                <small class="text-body-secondary"><?php echo html_escape($result['role'] ?? 'Admin'); ?></small>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <li><div class="dropdown-divider my-1"></div></li>
                                <li><a class="dropdown-item" href="<?php echo base_url('admin/staff/profile/' . $result['id']); ?>"><i class="icon-base ti tabler-user me-2"></i><?php echo $this->lang->line('my_profile'); ?></a></li>
                                <li><a class="dropdown-item" href="<?php echo base_url('admin/admin/changepass'); ?>"><i class="icon-base ti tabler-key me-2"></i><?php echo $this->lang->line('change_password'); ?></a></li>
                                <li><div class="dropdown-divider my-1"></div></li>
                                <li>
                                    <div class="d-grid px-2 pt-1 pb-1">
                                        <a class="btn btn-sm btn-danger d-flex" href="<?php echo base_url('site/logout'); ?>">
                                            <small class="align-middle"><?php echo $this->lang->line('logout'); ?></small>
                                            <i class="icon-base ti tabler-logout ms-2 icon-14px"></i>
                                        </a>
                                    </div>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">
