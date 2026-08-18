<?php
/**
 * DevTech Systems - Attendance: QR Badge (view / print / regenerate)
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['regenerate'])) {
    $new_token = generate_qr_token();
    execute_query("UPDATE attendance_employees SET qr_token = ? WHERE employee_id = ?", [$new_token, $id], "si");
    log_activity("Regenerated QR badge for: {$employee['full_name']}");
    set_flash_message('New QR badge generated. The old badge no longer works.');
    header('Location: ' . SITE_URL . '/attendance-badge.php?id=' . $id);
    exit();
}

require_once __DIR__ . '/header.php';
$page_title = 'Employee Badge';
$scan_url = attendance_badge_url($employee['qr_token']);
?>

<div class="page-header">
    <h1 class="page-title">QR Badge</h1>
    <div class="page-actions">
        <a href="<?php echo SITE_URL; ?>/attendance-employees.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Employees
        </a>
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print Badge</button>
    </div>
</div>

<div class="card" style="max-width: 420px; text-align: center;">
    <h2 style="margin-bottom: 4px;"><?php echo htmlspecialchars($employee['full_name']); ?></h2>
    <p style="color: var(--text-light); margin-bottom: 20px;">
        <?php echo htmlspecialchars($employee['employee_code']); ?>
        <?php if ($employee['position']): ?> &middot; <?php echo htmlspecialchars($employee['position']); ?><?php endif; ?>
    </p>

    <div id="qr-code" style="display: inline-block; padding: 15px; background: #fff; border-radius: 12px;"></div>

    <p style="margin-top: 15px; font-size: 13px; color: var(--text-light);">
        Scan with any phone camera to check in / out.
    </p>
</div>

<div class="card" style="max-width: 420px;">
    <h3 style="margin-bottom: 12px; font-size: 16px;">Badge Actions</h3>
    <form method="POST" onsubmit="return confirm('Generate a new QR code? The current printed badge will stop working.');">
        <input type="hidden" name="regenerate" value="1">
        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-sync"></i> Regenerate QR Code</button>
    </form>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("qr-code"), {
        text: <?php echo json_encode($scan_url); ?>,
        width: 220,
        height: 220
    });
</script>

<style>
@media print {
    body * { visibility: hidden; }
    .card, .card * { visibility: visible; }
    .card:last-of-type { display: none; }
    .card { position: absolute; left: 0; top: 0; width: 100%; border: none; box-shadow: none; }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>
