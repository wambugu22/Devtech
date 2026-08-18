<?php
/**
 * DevTech Systems - Payroll: Run Detail & CSV Export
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
    header('Location: ' . SITE_URL . '/payroll.php');
    exit();
}

$items = get_payroll_items($id);
$total_gross = array_sum(array_column($items, 'gross_pay'));

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $csv_rows = [];
    foreach ($items as $item) {
        $csv_rows[] = [
            $item['employee_code'],
            $item['full_name'],
            $item['department'],
            $item['days_present'],
            $item['days_late'],
            $item['regular_hours'],
            $item['overtime_hours'],
            $item['hourly_rate'],
            $item['gross_pay'],
        ];
    }
    output_csv_download(
        "payroll-{$run['period_start']}-to-{$run['period_end']}.csv",
        ['Employee Code', 'Name', 'Department', 'Days Present', 'Days Late', 'Regular Hours', 'Overtime Hours', 'Hourly Rate', 'Gross Pay'],
        $csv_rows
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalize'])) {
    execute_query("UPDATE payroll_runs SET status = 'finalized' WHERE payroll_id = ?", [$id], "i");
    log_activity("Finalized payroll run #{$id}");
    set_flash_message('Payroll run finalized.');
    header('Location: ' . SITE_URL . '/payroll-view.php?id=' . $id);
    exit();
}

require_once __DIR__ . '/header.php';
$page_title = 'Payroll Run';
?>

<div class="page-header">
    <h1 class="page-title">Payroll: <?php echo format_date($run['period_start']); ?> &ndash; <?php echo format_date($run['period_end']); ?></h1>
    <div class="page-actions">
        <a href="?id=<?php echo $id; ?>&export=csv" class="btn btn-secondary"><i class="fas fa-download"></i> Export CSV</a>
        <?php if ($run['status'] !== 'finalized'): ?>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Finalize this payroll run? It will be marked as paid/closed.');">
            <input type="hidden" name="finalize" value="1">
            <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Finalize</button>
        </form>
        <?php endif; ?>
        <a href="<?php echo SITE_URL; ?>/payroll.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Pay Items</h2>
        <span class="badge-status <?php echo $run['status'] === 'finalized' ? 'badge-success' : 'badge-warning'; ?>"><?php echo ucfirst($run['status']); ?></span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Employee</th><th>Present</th><th>Late</th>
                    <th>Regular Hrs</th><th>OT Hrs</th><th>Rate</th><th>Gross Pay</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                <tr><td colspan="7" style="text-align:center; color: var(--text-light);">No active employees at the time this run was generated.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['full_name']); ?> <small style="color: var(--text-light);">(<?php echo htmlspecialchars($item['employee_code']); ?>)</small></td>
                    <td><?php echo $item['days_present']; ?></td>
                    <td><?php echo $item['days_late']; ?></td>
                    <td><?php echo $item['regular_hours']; ?></td>
                    <td><?php echo $item['overtime_hours']; ?></td>
                    <td><?php echo format_currency($item['hourly_rate']); ?></td>
                    <td><strong><?php echo format_currency($item['gross_pay']); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if (!empty($items)): ?>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align:right; font-weight:600;">Total Gross Pay</td>
                    <td style="font-weight:700; color: var(--primary);"><?php echo format_currency($total_gross); ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i>
    <span>Export this run as CSV and import it into QuickBooks, Gusto, Sage, or any payroll provider that accepts CSV timesheets.</span>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
