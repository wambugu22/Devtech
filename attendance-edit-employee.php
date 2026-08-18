<?php
/**
 * DevTech Systems - Attendance: Edit Employee
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$id = (int) ($_GET['id'] ?? 0);
$employee = get_employee($id);
if (!$employee) {
    set_flash_message('Employee not found.', 'danger');
    header('Location: ' . SITE_URL . '/attendance-employees.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $department = sanitize_input($_POST['department'] ?? '');
    $position = sanitize_input($_POST['position'] ?? '');
    $hourly_rate = (float) ($_POST['hourly_rate'] ?? 0);
    $pin = trim($_POST['pin'] ?? '');

    if (empty($full_name)) {
        $error = 'Full name is required.';
    } elseif ($pin !== '' && !preg_match('/^\d{4}$/', $pin)) {
        $error = 'PIN must be exactly 4 digits.';
    } else {
        if ($pin !== '') {
            $pin_hash = password_hash($pin, PASSWORD_DEFAULT);
            execute_query(
                "UPDATE attendance_employees SET full_name=?, email=?, phone=?, department=?, position=?, hourly_rate=?, pin_hash=? WHERE employee_id=?",
                [$full_name, $email, $phone, $department, $position, $hourly_rate, $pin_hash, $id],
                "sssssdsi"
            );
        } else {
            execute_query(
                "UPDATE attendance_employees SET full_name=?, email=?, phone=?, department=?, position=?, hourly_rate=? WHERE employee_id=?",
                [$full_name, $email, $phone, $department, $position, $hourly_rate, $id],
                "sssssdi"
            );
        }
        log_activity("Updated attendance employee: {$full_name}");
        set_flash_message('Employee updated.');
        header('Location: ' . SITE_URL . '/attendance-employees.php');
        exit();
    }
}

require_once __DIR__ . '/header.php';
$page_title = 'Edit Employee';
?>

<div class="page-header">
    <h1 class="page-title">Edit Employee</h1>
    <div class="page-actions">
        <a href="<?php echo SITE_URL; ?>/attendance-employees.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Employees
        </a>
    </div>
</div>

<div class="card" style="max-width: 600px;">
    <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i><span><?php echo htmlspecialchars($error); ?></span></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label class="form-label">Employee Code</label>
            <input type="text" class="form-control" disabled value="<?php echo htmlspecialchars($employee['employee_code']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? $employee['full_name']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? $employee['email']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? $employee['phone']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Department</label>
            <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($_POST['department'] ?? $employee['department']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Position</label>
            <input type="text" name="position" class="form-control" value="<?php echo htmlspecialchars($_POST['position'] ?? $employee['position']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Hourly Rate (for payroll) *</label>
            <input type="number" step="0.01" min="0" name="hourly_rate" class="form-control" required value="<?php echo htmlspecialchars($_POST['hourly_rate'] ?? $employee['hourly_rate']); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">4-Digit Scan PIN</label>
            <input type="text" name="pin" maxlength="4" pattern="\d{4}" class="form-control" placeholder="<?php echo $employee['pin_hash'] ? 'Leave blank to keep current PIN' : 'Not set'; ?>">
            <small style="color: var(--text-light);">Leave blank to keep the existing PIN unchanged.</small>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
    </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
