<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Orion_logger extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('orion_logger/Orion_logger', [], 'orion_logger_lib');
    }

    /**
     * Settings page — GET renders the form, POST saves options.
     */
    public function settings(): void
    {
        if (!is_admin()) {
            access_denied('Orion Logger Settings');
        }

        if ($this->input->post()) {
            $fields = [
                'orion_logger_base_url',
                'orion_logger_api_key',
                'orion_logger_environment',
                'orion_logger_capture_errors',
                'orion_logger_capture_hooks',
                'orion_logger_min_level',
            ];

            foreach ($fields as $field) {
                $value = $this->input->post($field);
                // Checkboxes arrive as null when unchecked
                if ($value === null && in_array($field, ['orion_logger_capture_errors', 'orion_logger_capture_hooks'], true)) {
                    $value = '0';
                }
                update_option($field, $value);
            }

            set_alert('success', _l('orion_logger_settings_saved'));
            redirect(admin_url('orion_logger/settings'));
        }

        $data['title'] = _l('orion_logger_settings');
        $this->load->view('orion_logger/settings', $data);
    }

    /**
     * AJAX endpoint — sends a test Info log and returns JSON status.
     */
    public function test(): void
    {
        if (!is_admin()) {
            show_404();
        }

        $ok = $this->orion_logger_lib->log(
            'Orion Logger test — connection successful',
            'Info',
            'Perfex.OrionLogger'
        );

        echo json_encode(['success' => $ok]);
    }
}
