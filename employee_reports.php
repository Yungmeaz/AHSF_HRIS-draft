<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["username"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$search = trim($_GET["search"] ?? "");
$department_id = filter_input(INPUT_GET, "department_id", FILTER_VALIDATE_INT);
$status = trim($_GET["status"] ?? "");

$sql = "SELECT
            e.staff_id,
            e.full_name,
            e.department_id,
            e.employment_status,
            d.department_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE 1 = 1";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (e.staff_id LIKE ? OR e.full_name LIKE ?)";
    $search_value = "%" . $search . "%";
    $params[] = $search_value;
    $params[] = $search_value;
    $types .= "ss";
}

if ($department_id && $department_id > 0) {
    $sql .= " AND e.department_id = ?";
    $params[] = $department_id;
    $types .= "i";
}

$allowed_statuses = ["Active", "Inactive", "Suspended", "Terminated"];

if (in_array($status, $allowed_statuses, true)) {
    $sql .= " AND e.employment_status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY e.full_name ASC";

$stmt = $conn->prepare($sql);
$employees = false;

if ($stmt) {
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $employees = $stmt->get_result();
}

$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

$total_employees = 0;
$active_employees = 0;
$inactive_employees = 0;

$summary = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN employment_status = 'Active' THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN employment_status <> 'Active' THEN 1 ELSE 0 END) AS inactive_count
     FROM employees"
);

if ($summary && $row = $summary->fetch_assoc()) {
    $total_employees = (int)$row["total"];
    $active_employees = (int)$row["active_count"];
    $inactive_employees = (int)$row["inactive_count"];
}
?><!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Reports | AHSF HRIS</title>
    <link rel="stylesheet" href="assets/style.css"><style>
    .report-container {
        max-width: 1300px;
        margin: 25px auto;
        padding: 0 18px;
    }

    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .report-header h1 {
        color: #176b43;
        margin: 0;
    }

    .report-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .report-card {
        background: white;
        padding: 18px;
        border-radius: 9px;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        border-left: 4px solid #176b43;
    }

    .report-card span {
        color: #666;
        font-size: 14px;
    }

    .report-card strong {
        display: block;
        color: #176b43;
        font-size: 28px;
        margin-top: 8px;
    }

    .report-panel {
        background: white;
        padding: 20px;
        border-radius: 9px;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }

    .report-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .report-filters input,
    .report-filters select {
        flex: 1;
        min-width: 160px;
        padding: 11px;
        border: 1px solid #ccc;
        border-radius: 5px;
        font: inherit;
    }

    .report-btn {
        padding: 10px 15px;
        border: none;
        border-radius: 5px;
        background: #176b43;
        color: white;
        text-decoration: none;
        cursor: pointer;
        display: inline-block;
        font: inherit;
    }

    .report-table-wrap {
        overflow-x: auto;
    }

    .report-table {
        width: 100%;
        min-width: 650px;
        border-collapse: collapse;
    }

    .report-table th,
    .report-table td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
        text-align: left;
    }

    .report-table th {
        background: #176b43;
        color: white;
    }

    .report-table tr:nth-child(even) {
        background: #f7faf8;
    }

    .report-note {
        color: #666;
        font-size: 13px;
        margin-top: 15px;
    }

    @media print {
        .no-print,
        .report-filters,
        .report-header a {
            display: none !important;
        }

        body {
            background: white !important;
        }

        .report-container {
            max-width: none;
            margin: 0;
            padding: 0;
        }

        .report-panel,
        .report-card {
            box-shadow: none;
        }

        .report-table th {
            background: #ddd !important;
            color: black !important;
            print-color-adjust: exact;
        }
    }
</style>

</head>
<body>
<div class="report-container"><div class="report-header">
    <div>
        <h1>Employee Reports</h1>
        <p>Albarka Health Spring Foundation (AHSF)</p>
    </div>
    <div class="no-print">
        <a href="dashboard.php" class="report-btn">Dashboard</a>
        <button type="button" onclick="window.print()" class="report-btn">
            Print Report
        </button>
    </div>
</div>

<div class="report-cards">
    <div class="report-card">
        <span>Total Employees</span>
        <strong><?= $total_employees ?></strong>
    </div>
    <div class="report-card">
        <span>Active Employees</span>
        <strong><?= $active_employees ?></strong>
    </div>
    <div class="report-card">
        <span>Other Employment Status</span>
        <strong><?= $inactive_employees ?></strong>
    </div>
</div>

<section class="report-panel">
    <h2>Employee Directory Report</h2>

    <form method="GET" action="employee_reports.php" class="report-filters no-print">
        <input type="search" name="search"
               placeholder="Search name or staff ID"
               value="<?= e($search) ?>">

        <select name="department_id">
            <option value="">All Departments</option>
            <?php if ($departments): ?>
                <?php while ($dept = $departments->fetch_assoc()): ?>
                    <option value="<?= (int)$dept["id"] ?>"
                        <?= $department_id == $dept["id"] ? "selected" : "" ?>>
                        <?= e($dept["department_name"]) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <select name="status">
            <option value="">All Employment Statuses</option>
            <?php foreach ($allowed_statuses as $option): ?>
                <option value="<?= e($option) ?>"
                    <?= $status === $option ? "selected" : "" ?>>
                    <?= e($option) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="report-btn">Filter</button>
        <a href="employee_reports.php" class="report-btn">Reset</a>
    </form>

    <div class="report-table-wrap">
        <table class="report-table">
            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Staff ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Employment Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($employees && $employees->num_rows > 0): ?>
                <?php $sn = 1; ?>
                <?php while ($employee = $employees->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= e($employee["staff_id"]) ?></td>
                        <td><?= e($employee["full_name"]) ?></td>
                        <td><?= e($employee["department_name"] ?? "Not assigned") ?></td>
                        <td><?= e($employee["employment_status"]) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No employees found for the selected filters.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="report-note">
        Report generated on <?= date("d M Y, h:i A") ?>.
        Use the Print Report button to print or save this report as a PDF.
    </p>
</section>

</div>
</body>
</html>
