<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Orion Logger
Description: Forwards PHP errors, warnings, and Perfex CRM hook events to the Orion centralized logging platform.
Version: 1.0.0
Module URI: https://github.com/TipiCode/PFX-Orion
Author: tipi(code)
Requires at least: 3.0.0
*/

// ──────────────────────────────────────────────
// Language registration
// ──────────────────────────────────────────────
register_language_files('orion_logger', ['orion_logger']);

// ──────────────────────────────────────────────
// Activation / deactivation hooks
// ──────────────────────────────────────────────
register_activation_hook('orion_logger', 'orion_logger_activation');
register_deactivation_hook('orion_logger', 'orion_logger_deactivation');

function orion_logger_activation(): void
{
    // Seed default option values on first activation
    $defaults = [
        'orion_logger_base_url'       => '',
        'orion_logger_api_key'        => '',
        'orion_logger_environment'    => 'production',
        'orion_logger_capture_errors' => '1',
        'orion_logger_capture_hooks'  => '1',
        'orion_logger_min_level'      => 'Warning',
    ];

    foreach ($defaults as $key => $value) {
        if (get_option($key) === '') {
            add_option($key, $value);
        }
    }
}

function orion_logger_deactivation(): void
{
    // Nothing to tear down — options are kept so re-activation is seamless.
}

// ──────────────────────────────────────────────
// Admin initialisation
// ──────────────────────────────────────────────
hooks()->add_action('admin_init', 'orion_logger_admin_init');

function orion_logger_admin_init(): void
{
    // Register the settings menu item under Admin → Setup
    add_sidebar_menu_item([
        'slug'     => 'orion-logger',
        'name'     => _l('orion_logger'),
        'icon'     => 'fa fa-satellite-dish',
        'position' => 60,
        'href'     => admin_url('orion_logger/settings'),
    ]);

    orion_logger_boot();
}

// ──────────────────────────────────────────────
// Boot: load the library and register handlers
// ──────────────────────────────────────────────
function orion_logger_boot(): void
{
    $CI = &get_instance();
    $CI->load->library('orion_logger/Orion_logger');

    // PHP error / warning capture
    if (get_option('orion_logger_capture_errors') == '1') {
        orion_logger_register_error_handlers();
    }

    // Perfex hook event capture
    if (get_option('orion_logger_capture_hooks') == '1') {
        orion_logger_register_hook_listeners();
    }
}

// ──────────────────────────────────────────────
// Global helper available everywhere in Perfex
// ──────────────────────────────────────────────
if (!function_exists('orion_log')) {
    /**
     * Send a log entry to Orion from anywhere in Perfex or custom modules.
     *
     * @param string      $message       Human-readable description
     * @param string      $level         Debug | Info | Warning | Error | Critical
     * @param string      $sourceContext Dot-notation origin (e.g. "MyModule.Controller")
     * @param string|null $exception     Stack trace or extra context (optional)
     */
    function orion_log(
        string $message,
        string $level = 'Error',
        string $sourceContext = 'Perfex',
        ?string $exception = null
    ): void {
        $CI = &get_instance();
        if (!isset($CI->orion_logger)) {
            $CI->load->library('orion_logger/Orion_logger');
        }
        $CI->orion_logger->log($message, $level, $sourceContext, $exception);
    }
}

// ──────────────────────────────────────────────
// PHP error / exception handlers
// ──────────────────────────────────────────────
function orion_logger_register_error_handlers(): void
{
    set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
        // Respect the current error_reporting mask (e.g. @ operator silences errors)
        if (!(error_reporting() & $errno)) {
            return false;
        }

        $CI = &get_instance();
        $level = Orion_logger::phpErrnoToLevel($errno);
        $CI->orion_logger->log(
            $errstr,
            $level,
            'Perfex.PHP',
            "File: {$errfile}:{$errline}"
        );

        // Return false so PHP's internal handler also runs (keeps native error logging)
        return false;
    });

    set_exception_handler(function (Throwable $e): void {
        $CI = &get_instance();
        $CI->orion_logger->log(
            get_class($e) . ': ' . $e->getMessage(),
            'Critical',
            'Perfex.Exception',
            $e->getTraceAsString()
        );
    });
}

// ──────────────────────────────────────────────
// Perfex hook event listeners
// ──────────────────────────────────────────────
function orion_logger_register_hook_listeners(): void
{
    // Clients
    hooks()->add_action('after_client_saved', 'orion_logger_on_client_saved');

    // Leads
    hooks()->add_action('lead_converted', 'orion_logger_on_lead_converted');

    // Invoices
    hooks()->add_action('after_invoice_added', 'orion_logger_on_invoice_added');
    hooks()->add_action('invoice_paid',         'orion_logger_on_invoice_paid');

    // Estimates
    hooks()->add_action('after_estimate_added',    'orion_logger_on_estimate_added');
    hooks()->add_action('estimate_accepted',        'orion_logger_on_estimate_accepted');
    hooks()->add_action('estimate_declined',        'orion_logger_on_estimate_declined');

    // Payments
    hooks()->add_action('payment_recorded',     'orion_logger_on_payment_recorded');

    // Projects
    hooks()->add_action('project_created',      'orion_logger_on_project_created');

    // Tasks
    hooks()->add_action('task_status_changed',  'orion_logger_on_task_status_changed');

    // Tickets
    hooks()->add_action('ticket_created',       'orion_logger_on_ticket_created');
    hooks()->add_action('ticket_status_changed','orion_logger_on_ticket_status_changed');
}

// ── Client ──────────────────────────────────────
function orion_logger_on_client_saved(int $clientId): void
{
    orion_log("Client saved (ID: {$clientId})", 'Info', 'Perfex.Clients');
}

// ── Lead ────────────────────────────────────────
function orion_logger_on_lead_converted(int $leadId): void
{
    orion_log("Lead converted to client (Lead ID: {$leadId})", 'Info', 'Perfex.Leads');
}

// ── Invoices ────────────────────────────────────
function orion_logger_on_invoice_added(int $invoiceId): void
{
    orion_log("Invoice created (ID: {$invoiceId})", 'Info', 'Perfex.Invoices');
}

function orion_logger_on_invoice_paid(int $invoiceId): void
{
    orion_log("Invoice marked paid (ID: {$invoiceId})", 'Info', 'Perfex.Invoices');
}

// ── Estimates ───────────────────────────────────
function orion_logger_on_estimate_added(int $estimateId): void
{
    orion_log("Estimate created (ID: {$estimateId})", 'Info', 'Perfex.Estimates');
}

function orion_logger_on_estimate_accepted(int $estimateId): void
{
    orion_log("Estimate accepted (ID: {$estimateId})", 'Info', 'Perfex.Estimates');
}

function orion_logger_on_estimate_declined(int $estimateId): void
{
    orion_log("Estimate declined (ID: {$estimateId})", 'Warning', 'Perfex.Estimates');
}

// ── Payments ────────────────────────────────────
function orion_logger_on_payment_recorded(int $paymentId): void
{
    orion_log("Payment recorded (ID: {$paymentId})", 'Info', 'Perfex.Payments');
}

// ── Projects ────────────────────────────────────
function orion_logger_on_project_created(int $projectId): void
{
    orion_log("Project created (ID: {$projectId})", 'Info', 'Perfex.Projects');
}

// ── Tasks ───────────────────────────────────────
function orion_logger_on_task_status_changed(array $data): void
{
    orion_log(
        "Task status changed to {$data['status']} (Task ID: {$data['task_id']})",
        'Info',
        'Perfex.Tasks'
    );
}

// ── Tickets ─────────────────────────────────────
function orion_logger_on_ticket_created(int $ticketId): void
{
    orion_log("Support ticket created (ID: {$ticketId})", 'Info', 'Perfex.Tickets');
}

function orion_logger_on_ticket_status_changed(array $data): void
{
    orion_log(
        "Ticket status changed to {$data['status']} (Ticket ID: {$data['ticketid']})",
        'Info',
        'Perfex.Tickets'
    );
}
