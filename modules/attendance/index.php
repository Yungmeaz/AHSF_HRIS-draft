<?php
session_start();

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/activity_logger.php';
require_once __DIR__ . '/auto_absent.php';

// Auto-mark absent for past days with no clock-in
autoMarkAbsent(\$conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("Access denied. Administrator access is required.");
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = '';

$today = date('Y-m-d');
$selectedDate = $_GET['date'] ?? $today;

$dateObject = DateTime::createFromFormat('!Y-m-d', $selectedDate);

if (!$dateObject || $dateObject->format('Y-m-d') !== $selectedDate) {
    $selectedDate = $today;
}

/* Process attendance submission */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $attendanceDate = trim($_POST['attendance_date'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $clockIn = trim($_POST['clock_in'] ?? '');
    $clockOut = trim($_POST['clock_out'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $allowedStatuses = ['Present', 'Absent', 'Late', 'On Leave'];

    $dateObject = DateTime::createFromFormat('!Y-m-d', $attendanceDate);

    $validDate = $dateObject &&
                 $dateObject->format('Y-m-d') === $attendanceDate;

    $validClockIn = $clockIn === '' ||
        (bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $clockIn);

    $validClockOut = $clockOut === '' ||
        (bool)preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $clockOut);

    if (
        $employeeId < 1 ||
        !$validDate ||
        !in_array($status, $allowedStatuses, true)
    ) {
        $message = "Please select a valid employee, date and attendance status.";
        $messageType = 'error';

    } elseif (!$validClockIn || !$validClockOut) {

        $message = "Please enter valid clock-in and clock-out times.";
        $messageType = 'error';

    } elseif (strlen($notes) > 255) {

        $message = "Notes cannot exceed 255 characters.";
        $messageType = 'error';

    } elseif (
        $clockIn !== '' &&
        $clockOut !== '' &&
        $clockOut < $clockIn
    ) {

        $message = "Clock-out cannot be earlier than clock-in on the same day.";
        $messageType = 'error';

    } elseif (
        in_array($status, ['Absent', 'On Leave'], true) &&
        ($clockIn !== '' || $clockOut !== '')
    ) {

        $message = "Clock-in and clock-out should be empty for Absent or On Leave status.";
        $messageType = 'error';

    } else {

        /* Confirm employee exists and is active */
        $employeeCheck = $conn->prepare(
            "SELECT id
             FROM employees
             WHERE id = ?
             AND employment_status = 'Active'"
        );

        $employeeCheck->bind_param("i", $employeeId);
        $employeeCheck->execute();

        $employeeExists = $employeeCheck->get_result()->num_rows > 0;

        $employeeCheck->close();

        if (!$employeeExists) {

            $message = "The selected employee does not exist or is not active.";
            $messageType = 'error';

        } else {

            /*
             * Check whether attendance already exists.
             * This allows us to distinguish a new record from an update.
             */
            $existingCheck = $conn->prepare(
                "SELECT id
                 FROM attendance
                 WHERE employee_id = ?
                 AND attendance_date = ?
                 LIMIT 1"
            );

            $existingCheck->bind_param(
                "is",
                $employeeId,
                $attendanceDate
            );

            $existingCheck->execute();

            $attendanceAlreadyExists =
                $existingCheck->get_result()->num_rows > 0;

            $existingCheck->close();

            $clockInValue = $clockIn === '' ? null : $clockIn;
            $clockOutValue = $clockOut === '' ? null : $clockOut;
            $notesValue = $notes === '' ? null : $notes;

            $recordedBy = (int)$_SESSION['user_id'];

            $stmt = $conn->prepare(
                "INSERT INTO attendance
                    (
                        employee_id,
                        attendance_date,
                        status,
                        clock_in,
                        clock_out,
                        notes,
                        recorded_by
                    )
                 VALUES (?, ?, ?, ?, ?, ?, ?)

                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    clock_in = VALUES(clock_in),
                    clock_out = VALUES(clock_out),
                    notes = VALUES(notes),
                    recorded_by = VALUES(recorded_by)"
            );

            $stmt->bind_param(
                "isssssi",
                $employeeId,
                $attendanceDate,
                $status,
                $clockInValue,
                $clockOutValue,
                $notesValue,
                $recordedBy
            );

            if ($stmt->execute()) {

                $message = "Attendance saved successfully.";
                $messageType = 'success';

                $selectedDate = $attendanceDate;

                /*
                 * Activity logging.
                 * Logging happens only after successful attendance saving.
                 */
                $action = $attendanceAlreadyExists
                    ? 'ATTENDANCE_UPDATED'
                    : 'ATTENDANCE_RECORDED';

                $details = sprintf(
                    "Attendance %s for employee ID %d. Date: %s. Status: %s.",
                    $attendanceAlreadyExists ? 'updated' : 'recorded',
                    $employeeId,
                    $attendanceDate,
                    $status
                );

                try {

                    log_activity(
                        $conn,
                        $action,
                        $details,
                        $employeeId
                    );

                } catch (Throwable $logError) {

                    /*
                     * A logging problem must not undo
                     * a successfully saved attendance record.
                     */
                    error_log(
                        "Attendance activity logging failed: " .
                        $logError->getMessage()
                    );
                }

            } else {

                $message = "Unable to save attendance: " . $stmt->error;
                $messageType = 'error';
            }

            $stmt->close();
        }
    }
}

/* Load active employees for attendance form */
$employeeResult = $conn->query(
    "SELECT id, staff_id, full_name
     FROM employees
     WHERE employment_status = 'Active'
     ORDER BY full_name"
);

$employees = $employeeResult
    ? $employeeResult->fetch_all(MYSQLI_ASSOC)
    : [];

/* Selected date and optional filters */
$filterDate = $_GET['date'] ?? $selectedDate;

$dateObject = DateTime::createFromFormat('!Y-m-d', $filterDate);

if (!$dateObject || $dateObject->format('Y-m-d') !== $filterDate) {
    $filterDate = $today;
}

$filterStatus = $_GET['status'] ?? '';

$allowedStatuses = ['Present', 'Absent', 'Late', 'On Leave'];

if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = '';
}

$search = trim($_GET['search'] ?? '');

/* Attendance summary */
$summaryStmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Present'), 0) AS present_count,
        COALESCE(SUM(status = 'Absent'), 0) AS absent_count,
        COALESCE(SUM(status = 'Late'), 0) AS late_count,
        COALESCE(SUM(status = 'On Leave'), 0) AS leave_count
     FROM attendance
     WHERE attendance_date = ?"
);

$summaryStmt->bind_param("s", $filterDate);
$summaryStmt->execute();

$summary = $summaryStmt->get_result()->fetch_assoc();

$summaryStmt->close();

/* Load attendance records */
$sql = "
    SELECT
        a.id,
        a.attendance_date,
        a.status,
        a.clock_in,
        a.clock_out,
        a.notes,
        e.staff_id,
        e.full_name,
        d.department_name
    FROM attendance a
    INNER JOIN employees e ON e.id = a.employee_id
    LEFT JOIN departments d ON d.id = e.department_id
    WHERE a.attendance_date = ?
";

$types = "s";
$params = [$filterDate];

if ($filterStatus !== '') {

    $sql .= " AND a.status = ?";

    $types .= "s";
    $params[] = $filterStatus;
}

if ($search !== '') {

    $sql .= " AND (
        e.staff_id LIKE ?
        OR e.full_name LIKE ?
        OR d.department_name LIKE ?
    )";

    $term = '%' . $search . '%';

    $types .= "sss";

    array_push(
        $params,
        $term,
        $term,
        $term
    );
}

$sql .= " ORDER BY e.full_name";

$listStmt = $conn->prepare($sql);

$listStmt->bind_param($types, ...$params);

$listStmt->execute();

$attendanceRows = $listStmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$username = escape($_SESSION['username'] ?? 'Administrator');

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Attendance Management | AHSF HRIS</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    color: #24352c;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 240px;
    flex-shrink: 0;
    padding: 25px 17px;
    background: #124d35;
    color: white;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 7px;
}

.brand-sub {
    color: #c6e2d2;
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 30px;
}

.nav-title {
    color: #b8d9c7;
    font-size: 11px;
    letter-spacing: 1px;
    margin: 23px 10px 10px;
}

.nav-link {
    display: block;
    color: #e8f4ed;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 6px;
    font-size: 14px;
}

.nav-link:hover,
.nav-link.active {
    background: #267653;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

h1 {
    margin: 0 0 8px;
    color: #176b45;
    font-size: 27px;
}

.subtitle {
    margin: 0;
    color: #718076;
}

.card {
    background: white;
    border: 1px solid #e5ebe6;
    border-radius: 11px;
    padding: 22px;
    margin-bottom: 22px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.stat-card {
    background: white;
    border: 1px solid #e5ebe6;
    border-radius: 10px;
    padding: 18px;
}

.stat-label {
    color: #718076;
    font-size: 12px;
    margin-bottom: 10px;
}

.stat-number {
    font-size: 27px;
    color: #176b45;
    font-weight: bold;
}

.section-title {
    margin: 0 0 20px;
    font-size: 19px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.field {
    display: flex;
    flex-direction: column;
}

label {
    font-weight: bold;
    font-size: 13px;
    margin-bottom: 7px;
}

input,
select,
textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccd5ce;
    border-radius: 6px;
    font: inherit;
    background: white;
}

textarea {
    min-height: 75px;
    resize: vertical;
}

.button {
    display: inline-block;
    border: 0;
    border-radius: 6px;
    padding: 11px 14px;
    background: #176b45;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
}

.secondary {
    background: #e6ece8;
    color: #26382d;
}

.message {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.success {
    background: #dcf5e5;
    color: #176b45;
}

.error {
    background: #fde5e5;
    color: #a32121;
}

.filter-form {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    align-items: end;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th,
td {
    padding: 12px;
    border-bottom: 1px solid #e6ece7;
    text-align: left;
    font-size: 13px;
}

th {
    background: #176b45;
    color: white;
}

tbody tr:hover {
    background: #f5faf6;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.present {
    background: #dcf5e5;
    color: #176b45;
}

.absent {
    background: #fde5e5;
    color: #a32121;
}

.late {
    background: #fff0ce;
    color: #805800;
}

.on-leave {
    background: #e8e7ff;
    color: #4d4599;
}

.muted {
    color: #718076;
}

.footer {
    text-align: center;
    color: #849087;
    font-size: 12px;
    margin-top: 25px;
}

@media(max-width: 1100px) {

    .stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .filter-form {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 800px) {

    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .main {
        padding: 18px;
    }

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 520px) {

    .form-grid,
    .filter-form,
    .stats {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 16px;
    }
}

</style>

</head>

<body>

<div class="layout">

<aside class="sidebar">

    <div class="brand">AHSF HRIS</div>

    <div class="brand-sub">
        Albarka Health Spring Foundation<br>
        Human Resource Information System
    </div>

    <div class="nav-title">MAIN MENU</div>

    <a class="nav-link" href="dashboard.php">Dashboard</a>

    <a class="nav-link" href="employees.php">Employee Directory</a>

    <a class="nav-link" href="add_employee.php">Register Employee</a>

    <div class="nav-title">ADMINISTRATION</div>

    <a class="nav-link" href="departments.php">Departments</a>

    <a class="nav-link active" href="attendance.php">Attendance</a>

    <a class="nav-link" href="change_password.php">Change Password</a>

    <div class="nav-title">ACCOUNT</div>

    <a class="nav-link" href="logout.php">Logout</a>

</aside>

<main class="main">

    <header class="header">

        <div>

            <h1>Attendance Management</h1>

            <p class="subtitle">
                Record daily attendance and staff clock-in/clock-out times.
            </p>

        </div>

        <div class="muted">
            Administrator: <strong><?= $username ?></strong>
        </div>

    </header>

    <?php if ($message !== ''): ?>

        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>

    <?php endif; ?>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-label">Records Today / Selected Date</div>
            <div class="stat-number">
                <?= (int)$summary['total'] ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Present</div>
            <div class="stat-number">
                <?= (int)$summary['present_count'] ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Absent</div>
            <div class="stat-number">
                <?= (int)$summary['absent_count'] ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Late</div>
            <div class="stat-number">
                <?= (int)$summary['late_count'] ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">On Leave</div>
            <div class="stat-number">
                <?= (int)$summary['leave_count'] ?>
            </div>
        </div>

    </section>

    <section class="card">

        <h2 class="section-title">Record Attendance</h2>

        <?php if (count($employees) === 0): ?>

            <p class="muted">
                There are no active employees available.
                Add an active employee first.
            </p>

        <?php else: ?>

        <form method="POST">

            <div class="form-grid">

                <div class="field">

                    <label for="employee_id">Employee *</label>

                    <select id="employee_id" name="employee_id" required>

                        <option value="">Select employee</option>

                        <?php foreach ($employees as $employee): ?>

                            <option value="<?= (int)$employee['id'] ?>">

                                <?= escape(
                                    $employee['staff_id'] . ' - ' .
                                    $employee['full_name']
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="field">

                    <label for="attendance_date">Attendance Date *</label>

                    <input
                        type="date"
                        id="attendance_date"
                        name="attendance_date"
                        value="<?= escape($filterDate) ?>"
                        required
                    >

                </div>

                <div class="field">

                    <label for="status">Attendance Status *</label>

                    <select id="status" name="status" required>

                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Late">Late</option>
                        <option value="On Leave">On Leave</option>

                    </select>

                </div>

                <div class="field">

                    <label for="clock_in">Clock-In Time</label>

                    <input
                        type="time"
                        id="clock_in"
                        name="clock_in"
                    >

                </div>

                <div class="field">

                    <label for="clock_out">Clock-Out Time</label>

                    <input
                        type="time"
                        id="clock_out"
                        name="clock_out"
                    >

                </div>

                <div class="field">

                    <label for="notes">Notes</label>

                    <input
                        type="text"
                        id="notes"
                        name="notes"
                        maxlength="255"
                        placeholder="Optional attendance note"
                    >

                </div>

            </div>

            <p class="muted">

                For Absent or On Leave, leave clock-in and clock-out empty.
                Saving an employee's attendance again for the same date
                updates that day's record.

            </p>

            <button class="button" type="submit">
                Save Attendance
            </button>

        </form>

        <?php endif; ?>

    </section>

    <section class="card">

        <h2 class="section-title">Attendance Records</h2>

        <form method="GET" class="filter-form">

            <div class="field">

                <label for="date">Date</label>

                <input
                    type="date"
                    id="date"
                    name="date"
                    value="<?= escape($filterDate) ?>"
                >

            </div>

            <div class="field">

                <label for="status_filter">Status</label>

                <select id="status_filter" name="status">

                    <option value="">All statuses</option>

                    <?php foreach ($allowedStatuses as $option): ?>

                        <option
                            value="<?= escape($option) ?>"
                            <?= $filterStatus === $option ? 'selected' : '' ?>
                        >

                            <?= escape($option) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="field">

                <label for="search">Employee / Department</label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Search name or staff ID"
                    value="<?= escape($search) ?>"
                >

            </div>

            <div style="display:flex;gap:8px;">

                <button class="button" type="submit">
                    Filter
                </button>

                <a class="button secondary" href="attendance.php">
                    Reset
                </a>

            </div>

        </form>

        <div class="table-wrap" style="margin-top:22px;">

            <table>

                <thead>

                    <tr>
                        <th>Date</th>
                        <th>Staff ID</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Clock-In</th>
                        <th>Clock-Out</th>
                        <th>Notes</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($attendanceRows) > 0): ?>

                    <?php foreach ($attendanceRows as $row): ?>

                        <?php

                        $badgeClass = 'present';

                        if ($row['status'] === 'Absent') {
                            $badgeClass = 'absent';
                        } elseif ($row['status'] === 'Late') {
                            $badgeClass = 'late';
                        } elseif ($row['status'] === 'On Leave') {
                            $badgeClass = 'on-leave';
                        }

                        ?>

                        <tr>

                            <td>
                                <?= escape($row['attendance_date']) ?>
                            </td>

                            <td>
                                <?= escape($row['staff_id']) ?>
                            </td>

                            <td>
                                <?= escape($row['full_name']) ?>
                            </td>

                            <td>
                                <?= escape($row['department_name'] ?? 'Unassigned') ?>
                            </td>

                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= escape($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= escape($row['clock_in'] ?? '-') ?>
                            </td>

                            <td>
                                <?= escape($row['clock_out'] ?? '-') ?>
                            </td>

                            <td>
                                <?= escape($row['notes'] ?? '') ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="8"
                            class="muted"
                            style="text-align:center;padding:25px;"
                        >

                            No attendance records found for the selected filters.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <div class="footer">
        AHSF Human Resource Information System
    </div>

</main>

</div>

</body>
</html>

<?php
$listStmt->close();
?>
