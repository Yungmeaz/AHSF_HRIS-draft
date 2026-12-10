<?php
/**
 * Automatically mark Absent for past days where an employee
 * has no attendance record, starting from their creation date.
 * Skips days covered by an approved leave.
 * Safe to call on every admin page load.
 */

function autoMarkAbsent($conn)
{
    if (!$conn) {
        return 0;
    }

    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $inserted = 0;

    $employees = $conn->query(
        "SELECT id, DATE(date_created) AS created_date
         FROM employees
         WHERE employment_status IN ('Active', 'On Leave')
           AND DATE(date_created) <= CURDATE()"
    );

    if (!$employees) {
        return 0;
    }

    while ($emp = $employees->fetch_assoc()) {
        $employee_id = (int) $emp['id'];
        $start = $emp['created_date'];

        if (!$start || $start > $yesterday) {
            continue;
        }

        // Build list of dates from creation to yesterday
        $dates = [];
        $current = new DateTime($start);
        $end = new DateTime($yesterday);
        while ($current <= $end) {
            $dates[] = $current->format('Y-m-d');
            $current->modify('+1 day');
        }

        if (empty($dates)) {
            continue;
        }

        // Get existing attendance dates for this employee in the range
        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $types = str_repeat('s', count($dates));
        $sql = "SELECT attendance_date FROM attendance
                WHERE employee_id = ? AND attendance_date IN ($placeholders)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) continue;

        $params = array_merge([$employee_id], $dates);
        $stmt->bind_param('i' . $types, ...$params);
        $stmt->execute();
        $existing = [];
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $existing[$r['attendance_date']] = true;
        }
        $stmt->close();

        // Get approved leave dates in the range
        $leave_sql = "SELECT start_date, end_date FROM leave_applications
                      WHERE employee_id = ? AND status = 'Approved'
                        AND end_date >= ? AND start_date <= ?";
        $leave_stmt = $conn->prepare($leave_sql);
        $leave_dates = [];
        if ($leave_stmt) {
            $leave_stmt->bind_param('iss', $employee_id, $start, $yesterday);
            $leave_stmt->execute();
            $lr = $leave_stmt->get_result();
            while ($l = $lr->fetch_assoc()) {
                $ld = new DateTime($l['start_date']);
                $le = new DateTime($l['end_date']);
                while ($ld <= $le) {
                    $leave_dates[$ld->format('Y-m-d')] = true;
                    $ld->modify('+1 day');
                }
            }
            $leave_stmt->close();
        }

        // Insert Absent for missing dates not covered by leave
        $ins = $conn->prepare(
            "INSERT INTO attendance
             (employee_id, attendance_date, status, notes)
             VALUES (?, ?, 'Absent', 'Auto-marked: no clock-in')"
        );
        if (!$ins) continue;

        foreach ($dates as $date) {
            if (isset($existing[$date]) || isset($leave_dates[$date])) {
                continue;
            }
            $ins->bind_param('is', $employee_id, $date);
            if ($ins->execute()) {
                $inserted++;
            }
        }
        $ins->close();
    }

    return $inserted;
}
