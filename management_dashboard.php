<?php
session_start();
require_once 'db.php';

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin', 'management'], true)
) {
    header("Location: login.php");
    exit;
}

$total_employees = 0;
$active_employees = 0;
$pending_leave = 0;
$total_qualifications = 0;
$total_contracts = 0;
$expiring_contracts = 0;
$pending_timesheets = 0;

$dashboard_warnings = [];

// Safely retrieve a count.
function getCount($conn, $sql, $label = '')
{
    try {
        $result = $conn->query($sql);

        if ($result) {
            $row = $result->fetch_assoc();
            return (int)($row['total'] ?? 0);
        }
    } catch (mysqli_sql_exception $e) {
        global $dashboard_warnings;
        $dashboard_warnings[] = $label . ': ' . $e->getMessage();
    }

    return 0;
}

// Retrieve actual column names from a table.
function getTableColumns($conn, $table)
{
    $allowed_tables = [
        'leave_applications',
        'timesheet_approvals',
        'employee_contracts'
    ];

    if (!in_array($table, $allowed_tables, true)) {
        return [];
    }

    $columns = [];

    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table`");

        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    } catch (mysqli_sql_exception $e) {
        return [];
    }

    return $columns;
}

// Find the first matching column name.
function findColumn($columns, $candidates)
{
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) {
            return $candidate;
        }
    }

    return null;
}

// Total employees.
$total_employees = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM employees",
    'Employee count'
);

// Active employees.
$active_employees = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM employees
     WHERE employment_status = 'Active'",
    'Active employee count'
);

// Pending leave applications.
$leave_columns = getTableColumns($conn, 'leave_applications');

$leave_status_column = findColumn(
    $leave_columns,
    ['status', 'application_status', 'leave_status', 'approval_status']
);

if ($leave_status_column) {
    $pending_leave = getCount(
        $conn,
        "SELECT COUNT(*) AS total
         FROM leave_applications
         WHERE `$leave_status_column` = 'Pending'",
        'Pending leave count'
    );
} else {
    $dashboard_warnings[] =
        'Could not identify the status column in leave_applications.';
}

// Qualifications.
$total_qualifications = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM employee_qualifications",
    'Qualifications count'
);

// Total contracts.
$total_contracts = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM employee_contracts",
    'Contract count'
);

// Contracts expiring within 30 days.
$contract_columns = getTableColumns($conn, 'employee_contracts');

if (
    in_array('end_date', $contract_columns, true) &&
    in_array('contract_status', $contract_columns, true)
) {
    $expiring_contracts = getCount(
        $conn,
        "SELECT COUNT(*) AS total
         FROM employee_contracts
         WHERE end_date BETWEEN CURDATE()
         AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
         AND contract_status IN ('Active', 'Renewed')",
        'Expiring contracts count'
    );
} else {
    $dashboard_warnings[] =
        'Contract expiry could not be calculated because the expected columns were not found.';
}

// Submitted timesheets awaiting review.
$timesheet_columns = getTableColumns($conn, 'timesheet_approvals');

$timesheet_status_column = findColumn(
    $timesheet_columns,
    ['status', 'approval_status', 'submission_status']
);

if ($timesheet_status_column) {
    $pending_timesheets = getCount(
        $conn,
        "SELECT COUNT(*) AS total
         FROM timesheet_approvals
         WHERE `$timesheet_status_column` = 'Submitted'",
        'Pending timesheets count'
    );
} else {
    $dashboard_warnings[] =
        'Could not identify the status column in timesheet_approvals.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Management Dashboard | AHSF HRIS</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fc;
    color: #172b55;
}

header {
    background: #071d55;
    color: white;
    padding: 25px;
}

header img {
    width: 75px;
    background: white;
    padding: 5px;
    border-radius: 5px;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 25px;
}

.notice {
    background: #fff5d9;
    color: #775500;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    line-height: 1.6;
}

.warning {
    background: #fff0f0;
    color: #922b2b;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 10px;
    font-size: 13px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
    border-top: 4px solid #168ce0;
}

.card h2 {
    color: #123b8f;
    font-size: 30px;
    margin-bottom: 5px;
}

.card p {
    color: #65748c;
}

.links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
    margin-top: 25px;
}

.links a {
    background: white;
    padding: 20px;
    text-decoration: none;
    color: #123b8f;
    border-left: 5px solid #168ce0;
    border-radius: 8px;
    font-weight: bold;
}

.links a:hover {
    background: #edf2fb;
}

.logout {
    color: white;
    float: right;
}

@media(max-width: 600px) {
    header {
        padding: 18px;
    }

    .container {
        padding: 15px;
    }
}
</style>

</head>

<body>

<header>

    <a class="logout" href="logout.php">Logout</a>

    <img src="assets/ahsf-logo.jpg" alt="AHSF Logo">

    <h2>Albarka Health Spring Foundation</h2>

    <h3>Management Monitoring Dashboard</h3>

    <p>
        Welcome,
        <?= htmlspecialchars($_SESSION['username'] ?? 'Management') ?>
    </p>

</header>

<div class="container">

    <div class="notice">
        <strong>Read-only access:</strong>
        This dashboard is for organisational monitoring.
        It does not grant permission to modify employee records,
        approve timesheets or change contracts.
    </div>

    <?php foreach ($dashboard_warnings as $warning): ?>
        <div class="warning">
            <?= htmlspecialchars($warning) ?>
        </div>
    <?php endforeach; ?>

    <h2>Organisation Overview</h2>

    <div class="cards">

        <div class="card">
            <h2><?= $total_employees ?></h2>
            <p>Total Employees</p>
        </div>

        <div class="card">
            <h2><?= $active_employees ?></h2>
            <p>Active Employees</p>
        </div>

        <div class="card">
            <h2><?= $pending_leave ?></h2>
            <p>Pending Leave Applications</p>
        </div>

        <div class="card">
            <h2><?= $total_qualifications ?></h2>
            <p>Qualifications and Certificates</p>
        </div>

        <div class="card">
            <h2><?= $total_contracts ?></h2>
            <p>Total Contract Records</p>
        </div>

        <div class="card">
            <h2><?= $expiring_contracts ?></h2>
            <p>Contracts Expiring Within 30 Days</p>
        </div>

        <div class="card">
            <h2><?= $pending_timesheets ?></h2>
            <p>Submitted Timesheets Awaiting Review</p>
        </div>

    </div>

    <h2>Monitoring and Reports</h2>

    <div class="links">

        <a href="activity_logs.php">
            Employee Activity Monitoring
        </a>

        <a href="employees.php">
            Employee Records
        </a>

        <a href="attendance.php">
            Attendance Monitoring
        </a>

        <a href="qualification_management.php">
            Qualifications and Certificates
        </a>

        <a href="contract_management.php">
            Contract Monitoring
        </a>

        <a href="contract_letter.php">
            Contract Records and Letters
        </a>

        <a href="leave.php">
            Leave Applications
        </a>

      

    </div>

</div>

</body>
</html>
