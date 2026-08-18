<?php
/**
 * DevTech Systems - Attendance: Scan History
 */
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$page_title = 'Attendance History';

$employee_id = (int) ($_GET['employee_id'] ?? 0);
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$sql = "SELECT l.*, e.full_name, e.employee_code
        FROM attendance_logs l
        JOIN attendance_employees e ON l.employee_id = e.employee_id
        WHERE DATE(l.scan_time) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
$types = "ss";

if ($employee_id > 0) {
    $sql .= " AND l.employee_id = ?";
    $params[] = $employee_id;
    $types .= "i";
}

$sql .= " ORDER BY l.scan_time DESC LIMIT 500";
$logs = fetch_all($sql, $params, $types);
$employees = get_all_employees();
?>

<div class="page-header">
    <h1 class="page-title">Attendance History</h1>
</div>

<div class="card">
    <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px;">
        <div class="form-group" style="margin-bottom: 0; min-width: 200px;">
            <label class="form-label">Employee</label>
            <select name="employee_id" class="form-control">
                <option value="0">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                <option value="<?php echo $emp['employee_id']; ?>" <?php echo $employee_id == $emp['employee_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($emp['full_name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">From</label>
            <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">To</label>
            <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Employee</th><th>Type</th><th>Date &amp; Time</th><th>Method</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" style="text-align:center; color: var(--text-light);">No scans found for this filter.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['full_name']); ?> <small style="color: var(--text-light);">(<?php echo htmlspecialchars($log['employee_code']); ?>)</small></td>
                    <td>
                        <span class="badge-status <?php echo $log['scan_type'] === 'in' ? 'badge-success' : 'badge-primary'; ?>">
                            <?php echo $log['scan_type'] === 'in' ? 'Check In' : 'Check Out'; ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y h:i A', strtotime($log['scan_time'])); ?></td>
                    <td><?php echo ucfirst($log['scan_method']); ?></td>
                    <td><?php echo htmlspecialchars($log['ip_address'] ?: '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
