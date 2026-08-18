<?php
/**
 * DevTech Systems - Payroll: Delete a Draft Run
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$id = (int) ($_GET['id'] ?? 0);
$run = get_payroll_run($id);

if (!$run) {
    set_flash_message('Payroll run not found.', 'danger');
} elseif ($run['status'] === 'finalized') {
    set_flash_message('Finalized payroll runs cannot be deleted.', 'danger');
} else {
    execute_query("DELETE FROM payroll_items WHERE payroll_id = ?", [$id], "i");
    execute_query("DELETE FROM payroll_runs WHERE payroll_id = ?", [$id], "i");
    log_activity("Deleted payroll run #{$id}");
    set_flash_message('Payroll run deleted.');
}

header('Location: ' . SITE_URL . '/payroll.php');
exit();
