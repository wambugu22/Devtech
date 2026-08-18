<?php
/**
 * DevTech Systems - Attendance: Deactivate/Reactivate Employee
 * Soft-delete only: attendance history and payroll records must stay intact.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$id = (int) ($_GET['id'] ?? 0);
$employee = get_employee($id);

if ($employee) {
    $new_status = $employee['status'] === 'active' ? 'inactive' : 'active';
    execute_query("UPDATE attendance_employees SET status = ? WHERE employee_id = ?", [$new_status, $id], "si");
    log_activity(($new_status === 'inactive' ? 'Deactivated' : 'Reactivated') . " attendance employee: {$employee['full_name']}");
    set_flash_message('Employee ' . ($new_status === 'inactive' ? 'deactivated' : 'reactivated') . '.');
} else {
    set_flash_message('Employee not found.', 'danger');
}

header('Location: ' . SITE_URL . '/attendance-employees.php');
exit();
