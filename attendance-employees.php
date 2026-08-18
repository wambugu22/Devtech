<?php
/**
 * DevTech Systems - Attendance: Employee Directory
 */
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/attendance-functions.php';
require_login();
ensure_attendance_tables();

$page_title = 'Attendance Employees';
$employees = get_all_employees();
?>

<div class="page-header">
    <h1 class="page-title">Employees</h1>
    <div class="page-actions">
        <a href="<?php echo SITE_URL; ?>/attendance-add-employee.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Employee
        </a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Position</th>
                    <th>Hourly Rate</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employees)): ?>
                <tr><td colspan="7" style="text-align:center; color: var(--text-light);">No employees yet. Add your first one to start scanning attendance.</td></tr>
                <?php endif; ?>
                <?php foreach ($employees as $emp): ?>
                <tr>
                    <td><?php echo htmlspecialchars($emp['employee_code']); ?></td>
                    <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($emp['department'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($emp['position'] ?: '-'); ?></td>
                    <td><?php echo format_currency($emp['hourly_rate']); ?></td>
                    <td>
                        <span class="badge-status <?php echo $emp['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo ucfirst($emp['status']); ?>
                        </span>
                    </td>
                    <td style="white-space: nowrap;">
                        <a href="attendance-badge.php?id=<?php echo $emp['employee_id']; ?>" class="btn btn-secondary btn-sm" title="QR Badge">
                            <i class="fas fa-qrcode"></i>
                        </a>
                        <a href="attendance-edit-employee.php?id=<?php echo $emp['employee_id']; ?>" class="btn btn-secondary btn-sm" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="attendance-delete-employee.php?id=<?php echo $emp['employee_id']; ?>"
                           class="btn btn-danger btn-sm" title="<?php echo $emp['status'] === 'active' ? 'Deactivate' : 'Reactivate'; ?>"
                           onclick="return confirm('<?php echo $emp['status'] === 'active' ? 'Deactivate this employee? Their attendance history is kept.' : 'Reactivate this employee?'; ?>');">
                            <i class="fas fa-<?php echo $emp['status'] === 'active' ? 'user-slash' : 'user-check'; ?>"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
