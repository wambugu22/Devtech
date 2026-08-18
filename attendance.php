<?php
/**
 * DevTech Systems - Staff Attendance Dashboard
 */
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$page_title = 'Attendance';
$stats = get_attendance_dashboard_stats();
$recent_scans = get_recent_scans(10);
$employees = get_active_employees();

// Build today's status per employee for the board below.
$today_board = [];
foreach ($employees as $emp) {
    $logs = get_today_logs($emp['employee_id']);
    $status = 'Not checked in';
    $badge = 'badge-warning';
    $time = '-';
    if (!empty($logs)) {
        $last = end($logs);
        $time = date('h:i A', strtotime($last['scan_time']));
        if ($last['scan_type'] === 'in') {
            $status = 'Checked in';
            $badge = 'badge-success';
        } else {
            $status = 'Checked out';
            $badge = 'badge-primary';
        }
    }
    $today_board[] = ['emp' => $emp, 'status' => $status, 'badge' => $badge, 'time' => $time];
}
?>

<div class="page-header">
    <h1 class="page-title">Staff Attendance</h1>
    <div class="page-actions">
        <a href="<?php echo SITE_URL; ?>/attendance-kiosk.php" class="btn btn-primary">
            <i class="fas fa-camera"></i> Open Scan Kiosk
        </a>
        <a href="<?php echo SITE_URL; ?>/attendance-employees.php" class="btn btn-secondary">
            <i class="fas fa-id-badge"></i> Manage Employees
        </a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary"><i class="fas fa-users"></i></div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total_employees']); ?></h3>
            <p>Active Employees</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon success"><i class="fas fa-user-check"></i></div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['checked_in_now']); ?></h3>
            <p>Checked In Now</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['late_today']); ?></h3>
            <p>Late Today</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon danger"><i class="fas fa-user-clock"></i></div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['not_checked_in']); ?></h3>
            <p>Not Checked In</p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(500px, 1fr)); gap: 20px;">

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Today's Board</h2>
            <span style="color: var(--text-light);"><?php echo date('M d, Y'); ?></span>
        </div>
        <?php if (empty($today_board)): ?>
            <p style="color: var(--text-light);">No active employees yet. <a href="<?php echo SITE_URL; ?>/attendance-add-employee.php">Add your first employee</a>.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Employee</th><th>Status</th><th>Last Scan</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($today_board as $row): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($row['emp']['full_name']); ?>
                            <br><small style="color: var(--text-light);"><?php echo htmlspecialchars($row['emp']['employee_code']); ?></small>
                        </td>
                        <td><span class="badge-status <?php echo $row['badge']; ?>"><?php echo $row['status']; ?></span></td>
                        <td><?php echo $row['time']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Scans</h2>
            <a href="<?php echo SITE_URL; ?>/attendance-history.php" style="color: var(--primary); text-decoration: none; font-size: 14px;">View All</a>
        </div>
        <?php if (empty($recent_scans)): ?>
            <p style="color: var(--text-light);">No scans recorded yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Employee</th><th>Type</th><th>Time</th><th>Method</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_scans as $scan): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($scan['full_name']); ?></td>
                        <td>
                            <span class="badge-status <?php echo $scan['scan_type'] === 'in' ? 'badge-success' : 'badge-primary'; ?>">
                                <?php echo $scan['scan_type'] === 'in' ? 'Check In' : 'Check Out'; ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, h:i A', strtotime($scan['scan_time'])); ?></td>
                        <td><?php echo ucfirst($scan['scan_method']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
