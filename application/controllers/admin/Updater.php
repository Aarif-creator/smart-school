<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Updater extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('string');
        $this->load->library('system_updater');
    }

    public function index($chk = null)
    {
        if (!$this->rbac->hasPrivilege('superadmin', 'can_view')) {
            access_denied();
        }

        $data = array();
        $this->session->set_userdata('top_menu', 'System Settings');
        $this->session->set_userdata('sub_menu', 'System Settings/updater');

        $data['preflight'] = $this->system_updater->preflight_check();
        $data['backups']   = $this->system_updater->list_backups();
        $data['verified']  = $this->session->userdata('updater_verified');

        $this->load->view('layout/header', $data);
        $this->load->view('admin/updater/index', $data);
        $this->load->view('layout/footer', $data);
    }

    public function preflight()
    {
        $this->require_superadmin_ajax();
        $this->json_response($this->system_updater->preflight_check());
    }

    public function verify()
    {
        $this->require_superadmin_ajax();
        $code = $this->input->post('purchase_code', true);
        $res  = $this->system_updater->verify_license($code);
        $this->json_response($res);
    }

    public function backup()
    {
        $this->require_superadmin_ajax();
        $preflight = $this->system_updater->preflight_check();
        if (empty($preflight['ready'])) {
            $this->json_response(array('ok' => false, 'message' => 'Pre-flight checks failed. Fix server readiness issues first.'));
            return;
        }
        $res            = $this->system_updater->create_backup();
        $res['backups'] = $this->system_updater->list_backups();
        $this->json_response($res);
    }

    public function upload_package()
    {
        $this->require_superadmin_ajax();
        $res = $this->system_updater->stage_uploaded_zip('update_zip');
        $this->json_response($res);
    }

    public function fetch_package()
    {
        $this->require_superadmin_ajax();
        $url = $this->input->post('package_url', true);
        $res = $this->system_updater->stage_remote_zip($url);
        $this->json_response($res);
    }

    public function apply()
    {
        $this->require_superadmin_ajax();
        $res = $this->system_updater->apply_update();
        $this->json_response($res);
    }

    public function migrate()
    {
        $this->require_superadmin_ajax();
        $res = $this->system_updater->run_migrations();
        $this->json_response($res);
    }

    public function finalize()
    {
        $this->require_superadmin_ajax();
        $res            = $this->system_updater->finalize();
        $res['backups'] = $this->system_updater->list_backups();
        $this->json_response($res);
    }

    public function rollback()
    {
        $this->require_superadmin_ajax();
        $backup_id = $this->input->post('backup_id', true);
        $res       = $this->system_updater->rollback($backup_id);
        $this->json_response($res);
    }

    protected function require_superadmin_ajax()
    {
        if (!$this->rbac->hasPrivilege('superadmin', 'can_view')) {
            $this->output->set_status_header(403);
            $this->json_response(array('ok' => false, 'message' => 'Access denied. Superadmin privilege required.'));
            exit;
        }
        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
            $this->output->set_status_header(405);
            $this->json_response(array('ok' => false, 'message' => 'POST method required.'));
            exit;
        }
    }

    protected function json_response($payload)
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }
}
