<?php
/**
 * DevTech Systems - Payroll: Runs List & Generate
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['period_start'] ?? '';
    $end_date = $_POST['period_end'] ?? '';

    if (empty($start_date) || empty($end_date) || $start_date > $end_date) {
        $error = 'Please choose a valid date range.';
    } else {
        $payroll_id = generate_payroll_run($start_date, $end_date, $_SESSION['user_id']);
        if ($payroll_id) {
            log_activity("Generated payroll run for {$start_date} to {$end_date}");
            set_flash_message('Payroll run generated.');
            header('Location: ' . SITE_URL . '/payroll-view.php?id=' . $payroll_id);
            exit();
        } else {
            $error = 'Could not generate payroll run. Please try again.';
        }
    }
}

require_once __DIR__ . '/header.php';
$page_title = 'Payroll';
$runs = get_payroll_runs();
?>

<div class="page-header">
    <h1 class="page-title">Payroll</h1>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-header"><h2 class="card-title">Generate Payroll Run</h2></div>
    <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i><span><?php echo htmlspecialchars($error); ?></span></div><?php endif; ?>
    <form method="POST" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Period Start</label>
            <input type="date" name="period_start" class="form-control" required value="<?php echo date('Y-m-01'); ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Period End</label>
            <input type="date" name="period_end" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-calculator"></i> Generate</button>
    </form>
    <p style="color: var(--text-light); font-size: 13px; margin-top: 12px;">
        Pay is computed from attendance scans: regular + overtime hours &times; each employee's hourly rate.
    </p>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Payroll Runs</h2></div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Period</th><th>Status</th><th>Generated</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($runs)): ?>
                <tr><td colspan="4" style="text-align:center; color: var(--text-light);">No payroll runs yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($runs as $run): ?>
                <tr>
                    <td><?php echo format_date($run['period_start']); ?> &ndash; <?php echo format_date($run['period_end']); ?></td>
                    <td><span class="badge-status <?php echo $run['status'] === 'finalized' ? 'badge-success' : 'badge-warning'; ?>"><?php echo ucfirst($run['status']); ?></span></td>
                    <td><?php echo format_datetime($run['generated_at']); ?></td>
                    <td>
                        <a href="payroll-view.php?id=<?php echo $run['payroll_id']; ?>" class="btn btn-secondary btn-sm"><i class="fas fa-eye"></i> View</a>
                        <a href="payroll-delete.php?id=<?php echo $run['payroll_id']; ?>" class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this payroll run?');"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
