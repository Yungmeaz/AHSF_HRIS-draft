<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . "/auto_absent.php";

// Auto-mark absent for past days with no clock-in
autoMarkAbsent($conn);

// Admin access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Administrator';

// Count records safely
function getCount($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_row()) {
        return (int)$row[0];
    }

    return 0;
}

// Dashboard statistics
$totalEmployees = getCount(
    $conn,
    "SELECT COUNT(*) FROM employees"
);

$activeEmployees = getCount(
    $conn,
    "SELECT COUNT(*) FROM employees WHERE employment_status = 'Active'"
);

$employeesOnLeave = getCount(
    $conn,
    "SELECT COUNT(DISTINCT e.id)
     FROM employees e
     INNER JOIN leave_applications la ON la.employee_id = e.id
     WHERE la.status = 'Approved'
       AND CURDATE() BETWEEN la.start_date AND la.end_date"
);

$totalDepartments = getCount(
    $conn,
    "SELECT COUNT(*) FROM departments"
);

$totalContracts = getCount(
    $conn,
    "SELECT COUNT(*) FROM employee_contracts"
);

$activeContracts = getCount(
    $conn,
    "SELECT COUNT(*) FROM employee_contracts WHERE contract_status = 'Active'"
);

$professionalCertificates = getCount(
    $conn,
    "SELECT COUNT(*) FROM employee_qualifications WHERE record_type = 'Professional'"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | AHSF HRIS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #172b55;
        }

        .sidebar {
            width: 260px;
            height: 100vh;
            background: #071d55;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            padding-bottom: 25px;
        }

        .brand {
            text-align: center;
            padding: 22px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }

        .brand img {
            width: 85px;
            height: 85px;
            object-fit: contain;
            background: white;
            border-radius: 8px;
            padding: 5px;
        }

        .brand h2 {
            font-size: 17px;
            margin-top: 10px;
            letter-spacing: 1px;
        }

        .brand p {
            font-size: 11px;
            margin-top: 5px;
            color: #c8d7f5;
        }

        .menu-title {
            padding: 20px 20px 8px;
            color: #91b5f4;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: #e8efff;
            text-decoration: none;
            padding: 12px 20px;
            font-size: 13px;
            border-left: 4px solid transparent;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #123b8f;
            border-left-color: #168ce0;
            color: white;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
        }

        .topbar {
            background: white;
            padding: 18px 22px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .topbar h1 {
            font-size: 22px;
            color: #071d55;
        }

        .admin-info {
            font-size: 13px;
            color: #52627f;
        }

        .welcome {
            background: linear-gradient(135deg, #0a2a6b 0%, #1a4fd8 55%, #2d7cff 100%);
            color: white;
            padding: 28px 32px;
            border-radius: 14px;
            margin-bottom: 28px;
            box-shadow: 0 8px 24px rgba(10, 42, 107, 0.25);
        }

        .welcome .badge {
            display: inline-block;
            background: rgba(255,255,255,0.18);
            color: white;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.4px;
            padding: 6px 14px;
            border-radius: 20px;
            margin-bottom: 14px;
        }

        .welcome h2 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
            color: white;
        }

        .welcome p {
            font-size: 15px;
            line-height: 1.55;
            max-width: 780px;
            color: rgba(255,255,255,0.92);
        }

        .overview-note {
            text-align: right;
            color: #8491a8;
            font-size: 13px;
            margin-top: -8px;
            margin-bottom: 12px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 22px 20px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border-top: 4px solid #168ce0;
        }

        .stat-card h3 {
            font-size: 13px;
            color: #687895;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: 700;
            color: #0a2a6b;
            margin-bottom: 6px;
        }

        .stat-card p {
            font-size: 12px;
            color: #8491a8;
            line-height: 1.4;
        }

        .section-heading {
            font-size: 18px;
            color: #071d55;
            margin-bottom: 15px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 15px;
        }

        .action-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-decoration: none;
            color: #172b55;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #e5ebf5;
            transition: 0.2s;
        }

        .action-card:hover {
            transform: translateY(-3px);
            border-color: #168ce0;
        }

        .action-card h3 {
            color: #123b8f;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .action-card p {
            color: #687895;
            font-size: 12px;
            line-height: 1.5;
        }

        .footer {
            margin-top: 35px;
            text-align: center;
            color: #8491a8;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 220px;
            }

            .main-content {
                margin-left: 220px;
                padding: 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }
        }

        @media (max-width: 550px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .brand img {
                width: 65px;
                height: 65px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="brand">
        <img src="assets/ahsf-logo.jpg" alt="AHSF Logo">
        <h2>AHSF HRIS</h2>
        <p>Human Resource Information System</p>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="employees.php">Employee Directory</a>
    <a href="add_employee.php">Register Employee</a>
    <a href="leave.php">Leave Management</a>
    <a href="admin_review_timesheet.php">Supervisor Timesheet Review</a>

    <a href="employee_reports.php">Employee Reports</a>
    <a href="attendance_reports.php">Attendance Reports</a>
    <a href="leave_reports.php">Leave Reports</a>

    <a href="qualification_management.php">Academic and Professional Records</a>
    <a href="contract_management.php">Employment Contract Management</a>
    <a href="contract_letter.php">Generate / View Contract Letters</a>

    <div class="menu-title">ADMINISTRATION</div>

    <a href="departments.php">Departments</a>
    <a href="supervisor_management.php">Supervisor Management</a>
    <a href="reset_employee_password.php">Reset Employee Password</a>
    <a href="change_password.php">Change Password</a>

    <div class="menu-title">MANAGEMENT & MONITORING</div>

    <a href="management_users.php">Management Account Administration</a>
    <a href="activity_logs.php">Activity Logs</a>
    <a href="management_dashboard.php">Management Monitoring Dashboard</a>

    <div class="menu-title">ACCOUNT</div>

    
    <a href="logout.php">Logout</a>

</aside>


<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="topbar">
        <h1>Administrator Dashboard</h1>

        <div class="admin-info">
            Logged in as:
            <strong><?php echo htmlspecialchars($username); ?></strong>
        </div>
    </div>

    <div class="welcome">
        <span class="badge">Administration Portal</span>
        <h2>Welcome to AHSF HRIS</h2>
        <p>
            Manage employee records, departments, employment contracts, academic qualifications and
            professional certificates from one central human resource information system.
        </p>
    </div>

    <!-- WORKFORCE OVERVIEW -->
    <h2 class="section-heading">Workforce Overview</h2>
    <div class="overview-note">Current database totals</div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Employees</h3>
            <div class="number"><?php echo $totalEmployees; ?></div>
            <p>Employees recorded in the system</p>
        </div>

        <div class="stat-card">
            <h3>Active Employees</h3>
            <div class="number"><?php echo $activeEmployees; ?></div>
            <p>Employees currently Active (excludes On Leave)</p>
        </div>

        <div class="stat-card">
            <h3>Employees on Leave</h3>
            <div class="number"><?php echo $employeesOnLeave; ?></div>
            <p>Employees currently marked on leave</p>
        </div>

        <div class="stat-card">
            <h3>Departments</h3>
            <div class="number"><?php echo $totalDepartments; ?></div>
            <p>Departments registered</p>
        </div>

        <div class="stat-card">
            <h3>Total Employment Contracts</h3>
            <div class="number"><?php echo $totalContracts; ?></div>
            <p>Contracts recorded in the HRIS</p>
        </div>

        <div class="stat-card">
            <h3>Active Contracts</h3>
            <div class="number"><?php echo $activeContracts; ?></div>
            <p>Contracts currently marked Active</p>
        </div>

    

    </div>


    <!-- QUICK ACTIONS -->
    <h2 class="section-heading">Quick Actions</h2>

    <div class="quick-actions">

        <a href="add_employee.php" class="action-card">
            <h3>Register Employee</h3>
            <p>Register a new employee and create their login account.</p>
        </a>

        <a href="employees.php" class="action-card">
            <h3>Employee Directory</h3>
            <p>View and manage employee information.</p>
        </a>

        <a href="attendance.php" class="action-card">
            <h3>Attendance Management</h3>
            <p>View and manage employee attendance records.</p>
        </a>

        <a href="leave.php" class="action-card">
            <h3>Leave Management</h3>
            <p>Manage employee leave applications and records.</p>
        </a>

        <a href="admin_review_timesheet.php" class="action-card">
            <h3>Supervisor Timesheet Review</h3>
            <p>Approve or return timesheets submitted by supervisors.</p>
        </a>

        <a href="qualification_management.php" class="action-card">
            <h3>Qualifications and Certificates</h3>
            <p>View and manage academic and professional qualifications.</p>
        </a>

        <a href="contract_management.php" class="action-card">
            <h3>Employment Contracts</h3>
            <p>Manage employee contracts and renewal information.</p>
        </a>

        <a href="management_users.php" class="action-card">
            <h3>Management Accounts</h3>
            <p>Create and administer read-only management accounts.</p>
        </a>

        <a href="activity_logs.php" class="action-card">
            <h3>Activity Monitoring</h3>
            <p>Review recorded activities performed by system users.</p>
        </a>

    </div>


    <div class="footer">
        &copy; <?php echo date("Y"); ?> AHSF HRIS.
        All Rights Reserved.
    </div>

</main>

</body>
</html>
