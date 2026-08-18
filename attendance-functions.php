<?php
/**
 * DevTech Systems - Staff Attendance & Payroll Module
 * Shared functions: schema bootstrap, QR tokens, scan logic, reporting, payroll.
 */

/**
 * Create the attendance/payroll tables on first use (idempotent).
 */
function ensure_attendance_tables() {
    global $conn;
    static $ensured = false;
    if ($ensured) return;

    $conn->query("CREATE TABLE IF NOT EXISTS attendance_employees (
        employee_id INT AUTO_INCREMENT PRIMARY KEY,
        employee_code VARCHAR(20) NOT NULL UNIQUE,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        department VARCHAR(50),
        position VARCHAR(50),
        hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
        qr_token VARCHAR(64) NOT NULL UNIQUE,
        pin_hash VARCHAR(255) DEFAULT NULL,
        status ENUM('active','inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS attendance_logs (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        scan_type ENUM('in','out') NOT NULL,
        scan_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        scan_method VARCHAR(20) DEFAULT 'qr',
        ip_address VARCHAR(45),
        recorded_by INT DEFAULT NULL,
        notes VARCHAR(255),
        KEY idx_employee_time (employee_id, scan_time),
        FOREIGN KEY (employee_id) REFERENCES attendance_employees(employee_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS attendance_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value VARCHAR(255)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS payroll_runs (
        payroll_id INT AUTO_INCREMENT PRIMARY KEY,
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        generated_by INT,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('draft','finalized') DEFAULT 'draft'
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS payroll_items (
        item_id INT AUTO_INCREMENT PRIMARY KEY,
        payroll_id INT NOT NULL,
        employee_id INT NOT NULL,
        days_present INT DEFAULT 0,
        days_late INT DEFAULT 0,
        regular_hours DECIMAL(8,2) DEFAULT 0,
        overtime_hours DECIMAL(8,2) DEFAULT 0,
        hourly_rate DECIMAL(10,2) DEFAULT 0,
        gross_pay DECIMAL(10,2) DEFAULT 0,
        FOREIGN KEY (payroll_id) REFERENCES payroll_runs(payroll_id),
        FOREIGN KEY (employee_id) REFERENCES attendance_employees(employee_id)
    )");

    // Seed sensible defaults every business can tweak from Settings.
    $defaults = [
        'work_start_time' => '09:00',
        'late_grace_minutes' => '15',
        'standard_hours_per_day' => '8',
        'overtime_multiplier' => '1.5',
    ];
    foreach ($defaults as $key => $value) {
        $conn->query("INSERT IGNORE INTO attendance_settings (setting_key, setting_value) VALUES ('" . $conn->real_escape_string($key) . "', '" . $conn->real_escape_string($value) . "')");
    }

    $ensured = true;
}

/* ---------------- SETTINGS ---------------- */

function get_attendance_setting($key, $default = null) {
    $row = fetch_one("SELECT setting_value FROM attendance_settings WHERE setting_key = ?", [$key], "s");
    return $row ? $row['setting_value'] : $default;
}

function set_attendance_setting($key, $value) {
    return execute_query(
        "INSERT INTO attendance_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
        [$key, $value], "ss"
    );
}

/* ---------------- EMPLOYEES ---------------- */

function generate_qr_token() {
    do {
        $token = bin2hex(random_bytes(20));
        $exists = fetch_one("SELECT employee_id FROM attendance_employees WHERE qr_token = ?", [$token], "s");
    } while ($exists);
    return $token;
}

function generate_employee_code() {
    $row = fetch_one("SELECT MAX(employee_id) as max_id FROM attendance_employees");
    $next = ($row && $row['max_id']) ? $row['max_id'] + 1 : 1;
    return 'EMP' . str_pad($next, 4, '0', STR_PAD_LEFT);
}

function get_employee_by_token($token) {
    return fetch_one("SELECT * FROM attendance_employees WHERE qr_token = ?", [$token], "s");
}

function get_employee($employee_id) {
    return fetch_one("SELECT * FROM attendance_employees WHERE employee_id = ?", [$employee_id], "i");
}

function get_all_employees($status = null) {
    if ($status) {
        return fetch_all("SELECT * FROM attendance_employees WHERE status = ? ORDER BY full_name", [$status], "s");
    }
    return fetch_all("SELECT * FROM attendance_employees ORDER BY full_name");
}

function get_active_employees() {
    return get_all_employees('active');
}

/* ---------------- SCANNING ---------------- */

/**
 * Determine whether the employee's next scan should be an "in" or an "out",
 * based on whatever their last scan today was.
 */
function get_next_scan_type($employee_id) {
    $today = date('Y-m-d');
    $last = fetch_one(
        "SELECT scan_type FROM attendance_logs WHERE employee_id = ? AND DATE(scan_time) = ? ORDER BY scan_time DESC LIMIT 1",
        [$employee_id, $today], "is"
    );
    if (!$last || $last['scan_type'] === 'out') {
        return 'in';
    }
    return 'out';
}

function record_scan($employee_id, $scan_type, $scan_method = 'qr', $recorded_by = null, $ip = null, $notes = null) {
    execute_query(
        "INSERT INTO attendance_logs (employee_id, scan_type, scan_method, ip_address, recorded_by, notes) VALUES (?, ?, ?, ?, ?, ?)",
        [$employee_id, $scan_type, $scan_method, $ip, $recorded_by, $notes],
        "isssis"
    );
    return true;
}

function get_today_logs($employee_id) {
    $today = date('Y-m-d');
    return fetch_all(
        "SELECT * FROM attendance_logs WHERE employee_id = ? AND DATE(scan_time) = ? ORDER BY scan_time ASC",
        [$employee_id, $today], "is"
    );
}

/* ---------------- DASHBOARD ---------------- */

function get_attendance_dashboard_stats() {
    $stats = [
        'total_employees' => 0,
        'checked_in_now' => 0,
        'late_today' => 0,
        'not_checked_in' => 0,
    ];

    $employees = get_active_employees();
    $stats['total_employees'] = count($employees);

    $work_start = get_attendance_setting('work_start_time', '09:00');
    $grace = (int) get_attendance_setting('late_grace_minutes', 15);
    $late_cutoff = date('H:i:s', strtotime($work_start) + $grace * 60);

    foreach ($employees as $emp) {
        $logs = get_today_logs($emp['employee_id']);
        if (empty($logs)) {
            $stats['not_checked_in']++;
            continue;
        }
        $first_in = null;
        foreach ($logs as $log) {
            if ($log['scan_type'] === 'in') { $first_in = $log; break; }
        }
        if ($first_in && date('H:i:s', strtotime($first_in['scan_time'])) > $late_cutoff) {
            $stats['late_today']++;
        }
        $last = end($logs);
        if ($last['scan_type'] === 'in') {
            $stats['checked_in_now']++;
        }
    }

    return $stats;
}

function get_recent_scans($limit = 10) {
    $sql = "SELECT l.*, e.full_name, e.employee_code
            FROM attendance_logs l
            JOIN attendance_employees e ON l.employee_id = e.employee_id
            ORDER BY l.scan_time DESC LIMIT ?";
    return fetch_all($sql, [$limit], "i");
}

/* ---------------- REPORTING ---------------- */

/**
 * Pair up in/out scans per calendar day for one employee within a date range
 * and return per-day worked hours plus whether that day counts as "late".
 */
function get_employee_day_summaries($employee_id, $start_date, $end_date) {
    $logs = fetch_all(
        "SELECT scan_type, scan_time FROM attendance_logs
         WHERE employee_id = ? AND DATE(scan_time) BETWEEN ? AND ?
         ORDER BY scan_time ASC",
        [$employee_id, $start_date, $end_date], "iss"
    );

    $by_day = [];
    foreach ($logs as $log) {
        $day = date('Y-m-d', strtotime($log['scan_time']));
        $by_day[$day][] = $log;
    }

    $work_start = get_attendance_setting('work_start_time', '09:00');
    $grace = (int) get_attendance_setting('late_grace_minutes', 15);
    $late_cutoff = date('H:i:s', strtotime($work_start) + $grace * 60);

    $days = [];
    foreach ($by_day as $day => $entries) {
        $hours = 0;
        $pending_in = null;
        $first_in_time = null;
        foreach ($entries as $entry) {
            if ($entry['scan_type'] === 'in') {
                if ($first_in_time === null) $first_in_time = $entry['scan_time'];
                $pending_in = strtotime($entry['scan_time']);
            } elseif ($entry['scan_type'] === 'out' && $pending_in !== null) {
                $hours += (strtotime($entry['scan_time']) - $pending_in) / 3600;
                $pending_in = null;
            }
        }
        $is_late = $first_in_time && date('H:i:s', strtotime($first_in_time)) > $late_cutoff;
        $days[$day] = [
            'hours' => round($hours, 2),
            'late' => $is_late,
            'still_clocked_in' => $pending_in !== null,
        ];
    }

    return $days;
}

/**
 * Summarize attendance for one employee over a date range: days present,
 * days late, regular/overtime hours split by the standard workday length.
 */
function get_employee_attendance_summary($employee_id, $start_date, $end_date) {
    $days = get_employee_day_summaries($employee_id, $start_date, $end_date);
    $standard_hours = (float) get_attendance_setting('standard_hours_per_day', 8);

    $summary = [
        'days_present' => count($days),
        'days_late' => 0,
        'regular_hours' => 0,
        'overtime_hours' => 0,
        'total_hours' => 0,
    ];

    foreach ($days as $day) {
        if ($day['late']) $summary['days_late']++;
        $regular = min($day['hours'], $standard_hours);
        $overtime = max(0, $day['hours'] - $standard_hours);
        $summary['regular_hours'] += $regular;
        $summary['overtime_hours'] += $overtime;
        $summary['total_hours'] += $day['hours'];
    }

    // Count working days (Mon-Sat) in range, up to today, with no scan at all.
    $absent = 0;
    $cursor = strtotime($start_date);
    $end = min(strtotime($end_date), strtotime('today'));
    while ($cursor <= $end) {
        $day_str = date('Y-m-d', $cursor);
        $dow = date('N', $cursor); // 1=Mon .. 7=Sun
        if ($dow != 7 && !isset($days[$day_str])) {
            $absent++;
        }
        $cursor = strtotime('+1 day', $cursor);
    }
    $summary['days_absent'] = $absent;

    $summary['regular_hours'] = round($summary['regular_hours'], 2);
    $summary['overtime_hours'] = round($summary['overtime_hours'], 2);
    $summary['total_hours'] = round($summary['total_hours'], 2);

    return $summary;
}

/* ---------------- PAYROLL ---------------- */

function generate_payroll_run($start_date, $end_date, $generated_by) {
    global $conn;

    $conn->begin_transaction();
    try {
        execute_query(
            "INSERT INTO payroll_runs (period_start, period_end, generated_by) VALUES (?, ?, ?)",
            [$start_date, $end_date, $generated_by], "ssi"
        );
        $payroll_id = $conn->insert_id;

        $overtime_multiplier = (float) get_attendance_setting('overtime_multiplier', 1.5);

        foreach (get_active_employees() as $emp) {
            $summary = get_employee_attendance_summary($emp['employee_id'], $start_date, $end_date);
            $rate = (float) $emp['hourly_rate'];
            $gross = ($summary['regular_hours'] * $rate) + ($summary['overtime_hours'] * $rate * $overtime_multiplier);

            execute_query(
                "INSERT INTO payroll_items (payroll_id, employee_id, days_present, days_late, regular_hours, overtime_hours, hourly_rate, gross_pay)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $payroll_id, $emp['employee_id'], $summary['days_present'], $summary['days_late'],
                    $summary['regular_hours'], $summary['overtime_hours'], $rate, round($gross, 2)
                ],
                "iiiidddd"
            );
        }

        $conn->commit();
        return $payroll_id;
    } catch (Exception $e) {
        $conn->rollback();
        error_log("generate_payroll_run failed: " . $e->getMessage());
        return false;
    }
}

function get_payroll_runs() {
    return fetch_all("SELECT * FROM payroll_runs ORDER BY period_start DESC");
}

function get_payroll_run($payroll_id) {
    return fetch_one("SELECT * FROM payroll_runs WHERE payroll_id = ?", [$payroll_id], "i");
}

function get_payroll_items($payroll_id) {
    $sql = "SELECT pi.*, e.full_name, e.employee_code, e.department
            FROM payroll_items pi
            JOIN attendance_employees e ON pi.employee_id = e.employee_id
            WHERE pi.payroll_id = ?
            ORDER BY e.full_name";
    return fetch_all($sql, [$payroll_id], "i");
}

/* ---------------- MISC HELPERS ---------------- */

function attendance_badge_url($token) {
    return SITE_URL . '/attendance-scan.php?token=' . urlencode($token);
}

/**
 * Stream an array of rows to the browser as a downloaded CSV and stop execution.
 */
function output_csv_download($filename, $headers, $rows) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit();
}
