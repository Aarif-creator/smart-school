<aside id="layout-menu" class="layout-menu menu-vertical menu">
    <div class="app-brand demo">
        <a href="<?php echo base_url('admin/admin/dashboard'); ?>" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="<?php echo $this->customlib->getBaseUrl(); ?>uploads/school_content/admin_small_logo/<?php echo $this->setting_model->getAdminsmalllogo() . img_time(); ?>" alt="<?php echo html_escape($this->customlib->getAppName()); ?>" style="height:28px;width:auto;border-radius:6px;" />
            </span>
            <span class="app-brand-text demo menu-text fw-bold ms-2" style="font-size:1.15rem;">
                <?php echo html_escape($this->customlib->getAppName()); ?>
            </span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="icon-base ti tabler-menu-2 d-block d-xl-none"></i>
            <i class="icon-base ti tabler-circle-dot d-none d-xl-block"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <div class="px-3 pb-2">
        <?php if ($this->rbac->hasPrivilege('quick_session_change', 'can_view')): ?>
        <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#sessionModal" class="d-flex align-items-center justify-content-between rounded px-3 py-2 text-decoration-none" style="background: rgba(115,103,240,0.08); font-size:0.8rem;" title="<?php echo html_escape($this->lang->line('current_session')); ?>">
            <span class="text-muted"><?php echo $this->lang->line('current_session'); ?></span>
            <strong class="text-primary d-flex align-items-center gap-1">
                <?php echo html_escape($this->setting_model->getCurrentSessionName()); ?>
                <i class="icon-base ti tabler-pencil" style="font-size:0.85rem;"></i>
            </strong>
        </a>
        <?php else: ?>
        <div class="d-flex align-items-center justify-content-between rounded px-3 py-2" style="background: rgba(115,103,240,0.08); font-size:0.8rem;">
            <span class="text-muted"><?php echo $this->lang->line('current_session'); ?></span>
            <strong class="text-primary"><?php echo html_escape($this->setting_model->getCurrentSessionName()); ?></strong>
        </div>
        <?php endif; ?>
    </div>

    <ul class="menu-inner py-1">
        <li class="menu-item <?php echo ($this->uri->segment(3) === 'dashboard') ? 'active' : ''; ?>">
            <a href="<?php echo base_url('admin/admin/dashboard'); ?>" class="menu-link">
                <i class="menu-icon icon-base ti tabler-smart-home"></i>
                <div><?php echo $this->lang->line('dashboard'); ?></div>
            </a>
        </li>

        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Modules</span>
        </li>

        <?php
        $side_list = side_menu_list(1);
        if (!empty($side_list)) {
            foreach ($side_list as $side_list_value) {
                $module_permission = access_permission_sidebar_remove_pipe($side_list_value->access_permissions);
                $module_access     = false;
                if (!empty($module_permission)) {
                    foreach ($module_permission as $m_permission_value) {
                        $cat_permission = access_permission_remove_comma($m_permission_value);
                        if ($this->rbac->hasPrivilege($cat_permission[0], $cat_permission[1])) {
                            $module_access = true;
                            break;
                        }
                    }
                }
                if ($module_access && $this->module_lib->hasModule($side_list_value->short_code) && $this->module_lib->hasActive($side_list_value->short_code)) {
                    $is_active_main = activate_main_menu($side_list_value->activate_menu);
                    $has_sub        = !empty($side_list_value->submenus);
                    ?>
                    <li class="menu-item <?php echo $is_active_main ? 'active open' : ''; ?>">
                        <a href="javascript:void(0);" class="menu-link <?php echo $has_sub ? 'menu-toggle' : ''; ?>">
                            <i class="menu-icon <?php echo html_escape($side_list_value->icon); ?>" style="font-size:1.05rem;"></i>
                            <div><?php echo $this->lang->line($side_list_value->lang_key) ?: html_escape($side_list_value->menu); ?></div>
                        </a>
                        <?php if ($has_sub): ?>
                            <ul class="menu-sub">
                                <?php
                                foreach ($side_list_value->submenus as $submenu_value) {
                                    $sidebar_permission = access_permission_sidebar_remove_pipe($submenu_value->access_permissions);
                                    $sidebar_access     = false;
                                    if (!empty($sidebar_permission)) {
                                        foreach ($sidebar_permission as $sidebar_permission_value) {
                                            $cat_permission = access_permission_remove_comma($sidebar_permission_value);
                                            if ($this->rbac->hasPrivilege($cat_permission[0], $cat_permission[1])) {
                                                $sidebar_access = true;
                                                break;
                                            }
                                        }
                                    }
                                    if ($sidebar_access && ($submenu_value->addon_permission == "" || $this->module_lib->hasActive($submenu_value->addon_permission))) {
                                        $is_sub_active = set_Submenu($submenu_value->activate_controller, $submenu_value->activate_methods);
                                        ?>
                                        <li class="menu-item <?php echo $is_sub_active ? 'active' : ''; ?>">
                                            <a href="<?php echo site_url($submenu_value->url); ?>" class="menu-link">
                                                <div><?php echo $this->lang->line($submenu_value->lang_key) ?: html_escape($submenu_value->menu); ?></div>
                                            </a>
                                        </li>
                                        <?php
                                    }
                                }
                                ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                    <?php
                }
            }
        }
        ?>
    </ul>
</aside>
