<?php
/**
 * DevTech Systems - Attendance: Summary Report
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$employees = get_active_employees();
$rows = [];
foreach ($employees as $emp) {
    $summary = get_employee_attendance_summary($emp['employee_id'], $start_date, $end_date);
    $rows[] = array_merge(['employee' => $emp], $summary);
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $csv_rows = [];
    foreach ($rows as $r) {
        $csv_rows[] = [
            $r['employee']['employee_code'],
            $r['employee']['full_name'],
            $r['employee']['department'],
            $r['days_present'],
            $r['days_late'],
            $r['days_absent'],
            $r['regular_hours'],
            $r['overtime_hours'],
            $r['total_hours'],
        ];
    }
    output_csv_download(
        "attendance-report-{$start_date}-to-{$end_date}.csv",
        ['Employee Code', 'Name', 'Department', 'Days Present', 'Days Late', 'Days Absent', 'Regular Hours', 'Overtime Hours', 'Total Hours'],
        $csv_rows
    );
}

require_once __DIR__ . '/header.php';
$page_title = 'Attendance Report';
?>

<div class="page-header">
    <h1 class="page-title">Attendance Report</h1>
    <div class="page-actions">
        <a href="?start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&export=csv" class="btn btn-secondary">
            <i class="fas fa-download"></i> Export CSV
        </a>
    </div>
</div>

<div class="card">
    <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">From</label>
            <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">To</label>
            <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Update</button>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Employee</th><th>Present</th><th>Late</th><th>Absent</th>
                    <th>Regular Hrs</th><th>Overtime Hrs</th><th>Total Hrs</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr><td colspan="7" style="text-align:center; color: var(--text-light);">No active employees to report on.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['employee']['full_name']); ?> <small style="color: var(--text-light);">(<?php echo htmlspecialchars($r['employee']['employee_code']); ?>)</small></td>
                    <td><?php echo $r['days_present']; ?></td>
                    <td><?php echo $r['days_late'] > 0 ? '<span class="badge-status badge-warning">' . $r['days_late'] . '</span>' : '0'; ?></td>
                    <td><?php echo $r['days_absent'] > 0 ? '<span class="badge-status badge-danger">' . $r['days_absent'] . '</span>' : '0'; ?></td>
                    <td><?php echo $r['regular_hours']; ?></td>
                    <td><?php echo $r['overtime_hours']; ?></td>
                    <td><strong><?php echo $r['total_hours']; ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
