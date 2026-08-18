<?php
/**
 * DevTech Systems - Public QR Check-In / Check-Out Endpoint
 *
 * Scanned directly from an employee's phone camera (or the kiosk scanner).
 * Deliberately does NOT require a login — the QR token itself is the badge.
 * GET only renders a confirmation screen (so link-preview bots / crawlers
 * can never trigger a scan); the actual check-in/out only happens on POST.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/attendance-functions.php';
ensure_attendance_tables();

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$kiosk = isset($_GET['kiosk']) || isset($_POST['kiosk']);
$employee = $token !== '' ? get_employee_by_token($token) : null;
$message = '';
$error = '';
$done = false;

if ($employee && $employee['status'] !== 'active') {
    $error = 'This badge is no longer active. Please contact your administrator.';
    $employee = null;
}

if ($employee && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pin_ok = true;
    if (!empty($employee['pin_hash'])) {
        $pin = trim($_POST['pin'] ?? '');
        $pin_ok = $pin !== '' && password_verify($pin, $employee['pin_hash']);
        if (!$pin_ok) {
            $error = 'Incorrect PIN. Please try again.';
        }
    }

    if ($pin_ok) {
        // Guard against accidental double-tap: ignore a repeat within 10 seconds.
        $recent = fetch_one(
            "SELECT scan_time FROM attendance_logs WHERE employee_id = ? ORDER BY scan_time DESC LIMIT 1",
            [$employee['employee_id']], "i"
        );
        $is_duplicate = $recent && (time() - strtotime($recent['scan_time'])) < 10;

        $scan_type = get_next_scan_type($employee['employee_id']);
        if (!$is_duplicate) {
            record_scan($employee['employee_id'], $scan_type, 'qr', null, $_SERVER['REMOTE_ADDR'] ?? null);
        }

        $done = true;
        $message = ($scan_type === 'in' ? 'Checked in' : 'Checked out') . ' at ' . date('h:i A');
    }
}

$next_action = $employee ? get_next_scan_type($employee['employee_id']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attendance Check-In - DevTech Systems</title>
<?php if ($done && $kiosk): ?>
<meta http-equiv="refresh" content="3;url=<?php echo htmlspecialchars(SITE_URL . '/attendance-kiosk.php'); ?>">
<?php endif; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
    font-family: 'Segoe UI', Tahoma, sans-serif; background: linear-gradient(135deg, #2563eb, #1d4ed8);
    padding: 20px;
  }
  .scan-card {
    background: #fff; border-radius: 20px; padding: 36px 28px; max-width: 380px; width: 100%;
    text-align: center; box-shadow: 0 20px 50px rgba(0,0,0,0.25);
  }
  .scan-icon { font-size: 48px; color: #2563eb; margin-bottom: 10px; }
  .scan-icon.success { color: #10b981; }
  .scan-icon.error { color: #ef4444; }
  h1 { font-size: 20px; margin: 0 0 6px; color: #1f2937; }
  .sub { color: #6b7280; margin-bottom: 24px; font-size: 14px; }
  .action-btn {
    width: 100%; padding: 16px; border: none; border-radius: 12px; font-size: 18px; font-weight: 600;
    color: #fff; cursor: pointer; margin-top: 10px;
  }
  .action-btn.in { background: linear-gradient(135deg, #10b981, #059669); }
  .action-btn.out { background: linear-gradient(135deg, #f59e0b, #d97706); }
  .pin-input {
    width: 100%; padding: 14px; border-radius: 10px; border: 1px solid #e5e7eb; font-size: 22px;
    text-align: center; letter-spacing: 8px; margin-bottom: 6px;
  }
  .error-box { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 10px; margin-bottom: 16px; font-size: 14px; }
  .time { font-size: 32px; font-weight: 700; color: #1f2937; margin: 10px 0; }
  small.hint { display:block; color:#9ca3af; margin-top: 16px; font-size: 12px; }
</style>
</head>
<body>
<div class="scan-card">

<?php if (!$employee && !$done): ?>
    <div class="scan-icon error"><i class="fas fa-times-circle"></i></div>
    <h1>Invalid QR Badge</h1>
    <p class="sub"><?php echo $error ?: 'This attendance badge is not recognized. Please contact your administrator.'; ?></p>

<?php elseif ($done): ?>
    <div class="scan-icon success"><i class="fas fa-check-circle"></i></div>
    <h1><?php echo htmlspecialchars($employee['full_name']); ?></h1>
    <p class="sub"><?php echo htmlspecialchars($message); ?></p>
    <?php if ($kiosk): ?><small class="hint">Returning to kiosk...</small><?php endif; ?>

<?php else: ?>
    <div class="scan-icon"><i class="fas fa-qrcode"></i></div>
    <h1><?php echo htmlspecialchars($employee['full_name']); ?></h1>
    <p class="sub"><?php echo htmlspecialchars($employee['employee_code']); ?><?php echo $employee['department'] ? ' &middot; ' . htmlspecialchars($employee['department']) : ''; ?></p>
    <div class="time"><?php echo date('h:i A'); ?></div>

    <?php if ($error): ?><div class="error-box"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <form method="POST">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
        <?php if ($kiosk): ?><input type="hidden" name="kiosk" value="1"><?php endif; ?>
        <?php if (!empty($employee['pin_hash'])): ?>
        <input type="password" inputmode="numeric" pattern="\d{4}" maxlength="4" name="pin" class="pin-input" placeholder="&bull;&bull;&bull;&bull;" required autofocus>
        <?php endif; ?>
        <button type="submit" class="action-btn <?php echo $next_action; ?>">
            <?php echo $next_action === 'in' ? 'Check In' : 'Check Out'; ?>
        </button>
    </form>
    <small class="hint">DevTech Systems &middot; Staff Attendance</small>
<?php endif; ?>

</div>
</body>
</html>
