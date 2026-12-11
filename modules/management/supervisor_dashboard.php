<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'supervisor') {
    header($_SESSION['role'] === 'admin'
        ? "Location: dashboard.php"
        : "Location: login.php");
    exit;
}

$supervisor_id = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Supervisor';

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/*
 Individual employee assignment takes priority.
 If an employee has no individual supervisor,
 the department supervisor is used.
*/

$assignment = "
(
    EXISTS (
        SELECT 1
        FROM employee_supervisors es
        WHERE es.employee_id = e.id
        AND es.supervisor_user_id = ?
    )
    OR
    (
        NOT EXISTS (
            SELECT 1
            FROM employee_supervisors es2
            WHERE es2.employee_id = e.id
        )
        AND EXISTS (
            SELECT 1
            FROM department_supervisors ds
            WHERE ds.department_id = e.department_id
            AND ds.supervisor_user_id = ?
        )
    )
)
";

$assigned_employees = [];
$pending_timesheets = [];
$error_message = '';

/* GET ASSIGNED EMPLOYEES */

$sql = "
    SELECT
        e.id,
        e.staff_id,
        e.full_name,
        e.job_title,
        e.employment_status,
        d.department_name
    FROM employees e
    LEFT JOIN departments d
        ON d.id = e.department_id
    WHERE $assignment
    ORDER BY e.full_name
";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param(
        "ii",
        $supervisor_id,
        $supervisor_id
    );

    if ($stmt->execute()) {
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $assigned_employees[] = $row;
        }
    } else {
        $error_message = "Unable to load assigned employees.";
    }

    $stmt->close();
} else {
    $error_message = "Unable to prepare employee list.";
}

/* TIMESHEET COUNTS */

$counts = [
    'Submitted' => 0,
    'Approved' => 0,
    'Returned' => 0
];

foreach (array_keys($counts) as $status) {

    $count_sql = "
        SELECT COUNT(*) AS total
        FROM timesheet_approvals ta
        INNER JOIN employees e
            ON e.id = ta.employee_id
        WHERE ta.submission_status = ?
        AND $assignment
    ";

    $count_stmt = $conn->prepare($count_sql);

    if ($count_stmt) {

        $count_stmt->bind_param(
            "sii",
            $status,
            $supervisor_id,
            $supervisor_id
        );

        if ($count_stmt->execute()) {
            $count_result = $count_stmt->get_result()->fetch_assoc();

            $counts[$status] = (int)($count_result['total'] ?? 0);
        }

        $count_stmt->close();
    }
}

/* GET PENDING TIMESHEETS */

$pending_sql = "
    SELECT
        ta.id AS approval_id,
        ta.employee_id,
        ta.week_start,
        ta.week_end,
        ta.submitted_at,
        e.staff_id,
        e.full_name,
        d.department_name
    FROM timesheet_approvals ta
    INNER JOIN employees e
        ON e.id = ta.employee_id
    LEFT JOIN departments d
        ON d.id = e.department_id
    WHERE ta.submission_status = 'Submitted'
    AND $assignment
    ORDER BY ta.submitted_at ASC
    LIMIT 100
";

$pending_stmt = $conn->prepare($pending_sql);

if ($pending_stmt) {

    $pending_stmt->bind_param(
        "ii",
        $supervisor_id,
        $supervisor_id
    );

    if ($pending_stmt->execute()) {

        $result = $pending_stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $pending_timesheets[] = $row;
        }
    }

    $pending_stmt->close();
}

/* NOTIFICATIONS */

$notice = '';

if (isset($_GET['review']) && $_GET['review'] === 'success') {
    $notice = "The timesheet review was saved successfully.";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Supervisor Dashboard | AHSF HRIS</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f3f6fb;
    color: #263449;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: 245px;
    background: #102b4e;
    color: white;
    padding: 25px 16px;
    overflow-y: auto;
}

.brand {
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 1px solid #ffffff2e;
}

.brand img {
    width: 85px;
    height: 85px;
    object-fit: contain;
    background: white;
    border-radius: 10px;
    padding: 5px;
    margin-bottom: 10px;
}

.brand h2 {
    font-size: 19px;
    margin-bottom: 6px;
}

.brand p {
    font-size: 12px;
    color: #cbd8e8;
}

.menu {
    margin-top: 25px;
}

.menu a {
    display: block;
    color: #e6edf7;
    text-decoration: none;
    padding: 13px 14px;
    margin-bottom: 7px;
    border-radius: 6px;
    font-size: 14px;
}

.menu a:hover,
.menu a.active {
    background: #1d4778;
    color: white;
}

.main {
    margin-left: 245px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 22px 25px;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    box-shadow: 0 2px 10px #102b4e0d;
    margin-bottom: 25px;
}

.topbar h1 {
    font-size: 23px;
    color: #102b4e;
    margin-bottom: 7px;
}

.topbar p {
    font-size: 13px;
    color: #718096;
}

.user-info {
    text-align: right;
    font-size: 13px;
    color: #4a5b70;
}

.user-info strong {
    display: block;
    color: #102b4e;
    margin-bottom: 5px;
}

.welcome {
    background: linear-gradient(135deg, #102b4e, #24558b);
    color: white;
    padding: 28px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-size: 23px;
    margin-bottom: 10px;
}

.welcome p {
    font-size: 14px;
    line-height: 1.7;
    color: #e0eaf6;
}

.note {
    background: #edf5ff;
    color: #214d7b;
    border-left: 4px solid #24558b;
    padding: 15px;
    border-radius: 6px;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 25px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.card,
.section {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px #102b4e0d;
}

.card {
    padding: 23px;
    border-left: 4px solid #24558b;
}

.card .label {
    font-size: 13px;
    color: #718096;
    margin-bottom: 14px;
}

.card .number {
    font-size: 30px;
    font-weight: bold;
    color: #102b4e;
}

.section {
    padding: 23px;
    margin-bottom: 25px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.section h2 {
    color: #102b4e;
    font-size: 18px;
}

.section-description {
    margin-top: 7px;
    font-size: 13px;
    color: #718096;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 780px;
}

th {
    background: #f0f4f9;
    color: #344861;
    font-size: 12px;
    text-align: left;
    padding: 14px;
    white-space: nowrap;
}

td {
    padding: 14px;
    border-bottom: 1px solid #edf1f6;
    font-size: 13px;
    color: #45566c;
    vertical-align: middle;
}

tr:hover td {
    background: #fafcff;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    background: #fff1d6;
    color: #8a5a00;
}

.badge-active {
    background: #d9f5e5;
    color: #17663a;
}

.empty {
    text-align: center;
    padding: 30px 15px;
    color: #718096;
    font-size: 14px;
}

.alert {
    padding: 14px 16px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
    background: #e2f5e9;
    color: #17663a;
}

.alert.error {
    background: #fde8e8;
    color: #9b2226;
}

.btn {
    display: inline-block;
    background: #24558b;
    color: white;
    text-decoration: none;
    padding: 9px 13px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.btn:hover {
    background: #102b4e;
}

.footer {
    text-align: center;
    color: #8995a5;
    font-size: 12px;
    padding: 15px;
}

@media(max-width:1100px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width:768px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .brand {
        padding-bottom: 15px;
    }

    .menu {
        margin-top: 15px;
    }

    .menu a {
        display: inline-block;
        margin: 3px;
        padding: 10px;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .topbar {
        padding: 18px;
    }

    .topbar h1 {
        font-size: 20px;
    }

    .cards {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .welcome {
        padding: 22px;
    }

    .section {
        padding: 16px;
    }
}

</style>

</head>

<body>

<aside class="sidebar">

    <div class="brand">

        <img src="assets/ahsf-logo.jpg"
             alt="AHSF Logo"
             onerror="this.style.display='none';">

        <h2>AHSF HRIS</h2>

        <p>Supervisor Portal</p>

    </div>

    <nav class="menu">

        <a href="supervisor_dashboard.php" class="active">
            Dashboard
        </a>

        <a href="#pending-timesheets">
            Pending Timesheets
        </a>

        <a href="#assigned-employees">
            My Employees
        </a>

        <a href="employee_dashboard.php">
            Clock In / Clock Out
        </a>

        <a href="qualification_management.php">
            My Qualifications
        </a>

        <a href="contract_letter.php">
            My Contracts
        </a>

        <a href="employee_attendance.php">
            My Attendance
        </a>

        <a href="employee_leave.php">
            Apply for Leave
        </a>

        <a href="employee_dashboard.php#timesheets">
            Download My Timesheet
        </a>

        <a href="change_password.php">
            Change Password
        </a>

        <a href="logout.php">
            Logout
        </a>

    </nav>

</aside>

<main class="main">

<header class="topbar">

    <div>
        <h1>Supervisor Dashboard</h1>
        <p>AHSF Human Resource Information System</p>
    </div>

    <div class="user-info">

        <strong><?php echo h($username); ?></strong>

        <span>Supervisor Account</span>

    </div>

</header>

<?php if ($notice !== ''): ?>

    <div class="alert">
        <?php echo h($notice); ?>
    </div>

<?php endif; ?>

<?php if ($error_message !== ''): ?>

    <div class="alert error">
        <?php echo h($error_message); ?>
    </div>

<?php endif; ?>

<section class="welcome">

    <h2>Welcome, <?php echo h($username); ?>!</h2>

    <p>
        Manage your assigned employees and review their weekly
        timesheet submissions. Open each pending submission to
        inspect the daily work records before approving or
        returning it.
    </p>

    <form method="GET" action="download_timesheet.php" style="margin-top:14px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <label style="font-weight:600; font-size:14px;">Download my monthly timesheet:</label>
        <input type="month" name="month" value="<?= date('Y-m') ?>" required
               style="padding:6px 10px; border:1px solid #ccc; border-radius:6px;">
        <button type="submit"
                style="background:#0a2a6b; color:white; border:none; padding:7px 14px; border-radius:6px; cursor:pointer;">
            Download Excel
        </button>
    </form>

</section>

<div class="note">

    <strong>Important:</strong>

    This dashboard does not provide access to employee salaries
    or payroll information. You can only review employees assigned
    to you individually or through your department.

</div>

<section class="cards">

    <div class="card">
        <div class="label">Assigned Employees</div>
        <div class="number">
            <?php echo number_format(count($assigned_employees)); ?>
        </div>
    </div>

    <div class="card">
        <div class="label">Pending Submissions</div>
        <div class="number">
            <?php echo number_format($counts['Submitted']); ?>
        </div>
    </div>

    <div class="card">
        <div class="label">Approved Submissions</div>
        <div class="number">
            <?php echo number_format($counts['Approved']); ?>
        </div>
    </div>

    <div class="card">
        <div class="label">Returned Submissions</div>
        <div class="number">
            <?php echo number_format($counts['Returned']); ?>
        </div>
    </div>

</section>

<!-- PENDING TIMESHEETS -->

<section class="section" id="pending-timesheets">

    <div class="section-header">

        <div>

            <h2>Pending Weekly Timesheets</h2>

            <p class="section-description">
                Open a submission to inspect its entries and record your decision.
            </p>

        </div>

    </div>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>Staff ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Week Start</th>
                    <th>Week End</th>
                    <th>Date Submitted</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

            <?php if (!$pending_timesheets): ?>

                <tr>
                    <td colspan="8" class="empty">
                        There are currently no pending weekly timesheet submissions.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($pending_timesheets as $item): ?>

                    <tr>

                        <td><?php echo h($item['staff_id']); ?></td>

                        <td><?php echo h($item['full_name']); ?></td>

                        <td>
                            <?php echo h($item['department_name'] ?: 'Not assigned'); ?>
                        </td>

                        <td>
                            <?php echo h(date('d M Y', strtotime($item['week_start']))); ?>
                        </td>

                        <td>
                            <?php echo h(date('d M Y', strtotime($item['week_end']))); ?>
                        </td>

                        <td>
                            <?php
                            echo !empty($item['submitted_at'])
                                ? h(date('d M Y, g:i A', strtotime($item['submitted_at'])))
                                : 'Not recorded';
                            ?>
                        </td>

                        <td>
                            <span class="badge">Awaiting Review</span>
                        </td>

                        <td>

                            <a class="btn"
                               href="review_timesheet.php?id=<?php echo (int)$item['approval_id']; ?>">

                                Review Timesheet

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<!-- ASSIGNED EMPLOYEES -->

<section class="section" id="assigned-employees">

    <div class="section-header">

        <div>

            <h2>My Assigned Employees</h2>

            <p class="section-description">
                Employees assigned to you for supervision.
            </p>

        </div>

    </div>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>Staff ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Job Title</th>
                    <th>Employment Status</th>
                </tr>

            </thead>

            <tbody>

            <?php if (!$assigned_employees): ?>

                <tr>
                    <td colspan="5" class="empty">
                        No employees are currently assigned to you.
                        Contact your administrator if this is unexpected.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($assigned_employees as $employee): ?>

                    <tr>

                        <td><?php echo h($employee['staff_id']); ?></td>

                        <td><?php echo h($employee['full_name']); ?></td>

                        <td>
                            <?php echo h($employee['department_name'] ?: 'Not assigned'); ?>
                        </td>

                        <td>
                            <?php echo h($employee['job_title'] ?: 'Not specified'); ?>
                        </td>

                        <td>

                            <?php if ($employee['employment_status'] === 'Active'): ?>

                                <span class="badge badge-active">Active</span>

                            <?php else: ?>

                                <span class="badge">
                                    <?php echo h($employee['employment_status']); ?>
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<footer class="footer">

    &copy; <?php echo date('Y'); ?> AHSF HRIS. All rights reserved.

</footer>

</main>

</body>
</html>
