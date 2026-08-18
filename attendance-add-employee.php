<?php
/**
 * DevTech Systems - Attendance: Add Employee
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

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
        $employee_code = generate_employee_code();
        $qr_token = generate_qr_token();
        $pin_hash = $pin !== '' ? password_hash($pin, PASSWORD_DEFAULT) : null;

        execute_query(
            "INSERT INTO attendance_employees (employee_code, full_name, email, phone, department, position, hourly_rate, qr_token, pin_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$employee_code, $full_name, $email, $phone, $department, $position, $hourly_rate, $qr_token, $pin_hash],
            "sssssdsss"
        );

        $new_id = $conn->insert_id;
        log_activity("Added attendance employee: {$full_name}");
        set_flash_message("Employee {$full_name} added. Print their QR badge to get started.");
        header('Location: ' . SITE_URL . '/attendance-badge.php?id=' . $new_id);
        exit();
    }
}

require_once __DIR__ . '/header.php';
$page_title = 'Add Employee';
?>

<div class="page-header">
    <h1 class="page-title">Add Employee</h1>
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
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Department</label>
            <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Position</label>
            <input type="text" name="position" class="form-control" value="<?php echo htmlspecialchars($_POST['position'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Hourly Rate (for payroll) *</label>
            <input type="number" step="0.01" min="0" name="hourly_rate" class="form-control" required value="<?php echo htmlspecialchars($_POST['hourly_rate'] ?? '0'); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">4-Digit Scan PIN (optional)</label>
            <input type="text" name="pin" maxlength="4" pattern="\d{4}" class="form-control" placeholder="e.g. 1234" value="<?php echo htmlspecialchars($_POST['pin'] ?? ''); ?>">
            <small style="color: var(--text-light);">If set, the employee must enter this PIN when scanning their badge — protects against someone else using a photo of their QR code.</small>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Employee</button>
    </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
