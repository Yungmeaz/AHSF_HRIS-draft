<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Only logged-in employee accounts can access this page.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['employee', 'supervisor'], true)
) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Find the employee record associated with the logged-in account.
$stmt = $conn->prepare(
    "SELECT employee_id
     FROM users
     WHERE id = ? AND role IN ('employee', 'supervisor')
     LIMIT 1"
);

if (!$stmt) {
    exit('Unable to verify your employee account.');
}

$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($employee_id);
$employee_found = $stmt->fetch();
$stmt->close();

if (!$employee_found || !$employee_id) {
    exit('Your employee record could not be found. Please contact the administrator.');
}

$employee_id = (int) $employee_id;

// Get employee details.
$profile_stmt = $conn->prepare(
    "SELECT e.full_name, e.staff_id, e.job_title, d.department_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE e.id = ?
     LIMIT 1"
);

if (!$profile_stmt) {
    exit('Unable to load your employee details.');
}

$profile_stmt->bind_param('i', $employee_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();
$employee = $profile_result->fetch_assoc();
$profile_stmt->close();

if (!$employee) {
    exit('Your employee profile could not be found.');
}

// Count attendance records by status.
$summary_stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total_days,
        COALESCE(SUM(status = 'Present'), 0) AS present_days,
        COALESCE(SUM(status = 'Absent'), 0) AS absent_days,
        COALESCE(SUM(status = 'Late'), 0) AS late_days,
        COALESCE(SUM(status = 'On Leave'), 0) AS leave_days
     FROM attendance
     WHERE employee_id = ?"
);

if (!$summary_stmt) {
    exit('Unable to prepare your attendance summary.');
}

$summary_stmt->bind_param('i', $employee_id);
$summary_stmt->execute();
$summary_result = $summary_stmt->get_result();
$summary = $summary_result->fetch_assoc();
$summary_stmt->close();

// Get attendance history for this employee only.
$history_stmt = $conn->prepare(
    "SELECT attendance_date, status, clock_in, clock_out, notes
     FROM attendance
     WHERE employee_id = ?
     ORDER BY attendance_date DESC, id DESC"
);

if (!$history_stmt) {
    exit('Unable to load your attendance history.');
}

$history_stmt->bind_param('i', $employee_id);
$history_stmt->execute();
$history = $history_stmt->get_result();

function attendanceEscape($value) {
    if ($value === null || trim((string) $value) === '') {
        return '—';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function attendanceStatusClass($status) {
    switch ($status) {
        case 'Present':
            return 'present';
        case 'Absent':
            return 'absent';
        case 'Late':
            return 'late';
        case 'On Leave':
            return 'on-leave';
        default:
            return 'unknown';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Attendance | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f6f3;
            color: #26352b;
        }

        header {
            background: #176b3a;
            color: white;
            padding: 22px 6%;
        }

        header h1 {
            margin: 0 0 7px;
            font-size: 25px;
        }

        header p {
            margin: 0;
            font-size: 14px;
        }

        .container {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
        }

        h2 {
            margin-top: 0;
            color: #176b3a;
            font-size: 21px;
        }

        .description {
            color: #68756c;
            font-size: 14px;
            line-height: 1.6;
        }

        .employee-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .detail-box {
            background: #f7faf8;
            border: 1px solid #e3ebe5;
            border-radius: 8px;
            padding: 15px;
            overflow-wrap: anywhere;
        }

        .detail-label {
            display: block;
            color: #68756c;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .detail-value {
            font-size: 15px;
            font-weight: bold;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            margin-top: 20px;
        }

        .summary-box {
            background: #f7faf8;
            border: 1px solid #e3ebe5;
            border-radius: 9px;
            padding: 18px 12px;
            text-align: center;
        }

        .summary-number {
            display: block;
            color: #176b3a;
            font-size: 27px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .summary-label {
            font-size: 12px;
            color: #68756c;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px 12px;
            border-bottom: 1px solid #e4ebe6;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #f4f8f5;
            color: #176b3a;
            white-space: nowrap;
        }

        .status {
            display: inline-block;
            border-radius: 20px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .present {
            background: #dff4e5;
            color: #176b3a;
        }

        .absent {
            background: #ffe1e1;
            color: #9d2424;
        }

        .late {
            background: #fff1cc;
            color: #815600;
        }

        .on-leave {
            background: #e4e8ff;
            color: #3949ab;
        }

        .unknown {
            background: #eeeeee;
            color: #444444;
        }

        .empty {
            text-align: center;
            color: #68756c;
            padding: 28px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .btn {
            display: inline-block;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-primary {
            background: #176b3a;
            color: white;
        }

        .btn-secondary {
            background: #e8eee9;
            color: #26352b;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #78837b;
            font-size: 12px;
        }

        @media (max-width: 850px) {
            .summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 550px) {
            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .employee-details {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 18px;
            }

            header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>AHSF Human Resource Information System</h1>
    <p>Employee Self-Service Portal</p>
</header>

<main class="container">

    <section class="card">
        <h2>My Attendance Overview</h2>

        <p class="description">
            Review your attendance records and attendance status.
            This page is read-only; attendance changes must be handled by authorized staff.
        </p>

        <div class="employee-details">
            <div class="detail-box">
                <span class="detail-label">Full Name</span>
                <div class="detail-value">
                    <?= attendanceEscape($employee['full_name']) ?>
                </div>
            </div>

            <div class="detail-box">
                <span class="detail-label">Staff ID</span>
                <div class="detail-value">
                    <?= attendanceEscape($employee['staff_id']) ?>
                </div>
            </div>

            <div class="detail-box">
                <span class="detail-label">Department</span>
                <div class="detail-value">
                    <?= attendanceEscape($employee['department_name']) ?>
                </div>
            </div>

            <div class="detail-box">
                <span class="detail-label">Job Title</span>
                <div class="detail-value">
                    <?= attendanceEscape($employee['job_title']) ?>
                </div>
            </div>
        </div>

        <div class="summary-grid">

            <div class="summary-box">
                <span class="summary-number">
                    <?= (int) $summary['total_days'] ?>
                </span>
                <span class="summary-label">Total Records</span>
            </div>

            <div class="summary-box">
                <span class="summary-number">
                    <?= (int) $summary['present_days'] ?>
                </span>
                <span class="summary-label">Present</span>
            </div>

            <div class="summary-box">
                <span class="summary-number">
                    <?= (int) $summary['absent_days'] ?>
                </span>
                <span class="summary-label">Absent</span>
            </div>

            <div class="summary-box">
                <span class="summary-number">
                    <?= (int) $summary['late_days'] ?>
                </span>
                <span class="summary-label">Late</span>
            </div>

            <div class="summary-box">
                <span class="summary-number">
                    <?= (int) $summary['leave_days'] ?>
                </span>
                <span class="summary-label">On Leave</span>
            </div>

        </div>

        <div class="actions">
            <a href="employee_dashboard.php" class="btn btn-primary">
                Back to Dashboard
            </a>

            <a href="employee_profile.php" class="btn btn-secondary">
                My Profile
            </a>

            <a href="employee_leave.php" class="btn btn-secondary">
                My Leave Applications
            </a>
        </div>
    </section>

    <section class="card">
        <h2>Attendance History</h2>

        <p class="description">
            Your most recent attendance records appear first.
        </p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Attendance Date</th>
                        <th>Status</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>Notes</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($history->num_rows > 0): ?>
                    <?php $sn = 1; ?>

                    <?php while ($row = $history->fetch_assoc()): ?>
                        <tr>
                            <td><?= $sn++ ?></td>

                            <td>
                                <?= attendanceEscape($row['attendance_date']) ?>
                            </td>

                            <td>
                                <span class="status <?= attendanceStatusClass($row['status']) ?>">
                                    <?= attendanceEscape($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= attendanceEscape($row['clock_in']) ?>
                            </td>

                            <td>
                                <?= attendanceEscape($row['clock_out']) ?>
                            </td>

                            <td>
                                <?= nl2br(attendanceEscape($row['notes'])) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty">
                            No attendance records have been entered for your account yet.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<footer>
    &copy; <?= date('Y') ?> Albarka Health Spring Foundation (AHSF).
    All rights reserved.
</footer>

</body>
</html>

<?php
$history_stmt->close();
?>
