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

// Read report filters.
$search = trim($_GET["search"] ?? "");
$department_id = filter_input(INPUT_GET, "department_id", FILTER_VALIDATE_INT);
$start_date = trim($_GET["start_date"] ?? "");
$end_date = trim($_GET["end_date"] ?? "");
$status = trim($_GET["status"] ?? "");

$allowed_statuses = ["Present", "Absent", "Late", "On Leave"];
$valid_date = function ($date) {
    if ($date === "") {
        return true;
    }

    $parsed = DateTime::createFromFormat("!Y-m-d", $date);
    return $parsed && $parsed->format("Y-m-d") === $date;
};

$filter_error = "";

if (!$valid_date($start_date) || !$valid_date($end_date)) {
    $filter_error = "Please enter valid dates.";
    $start_date = "";
    $end_date = "";
} elseif ($start_date !== "" && $end_date !== "" && $start_date > $end_date) {
    $filter_error = "The start date cannot be later than the end date.";
    $start_date = "";
    $end_date = "";
}

// Build the report query.
$sql = "SELECT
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
        INNER JOIN employees e ON a.employee_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE 1 = 1";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (e.full_name LIKE ? OR e.staff_id LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term;
    $params[] = $term;
    $types .= "ss";
}

if ($department_id && $department_id > 0) {
    $sql .= " AND e.department_id = ?";
    $params[] = $department_id;
    $types .= "i";
}

if ($start_date !== "") {
    $sql .= " AND a.attendance_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}

if ($end_date !== "") {
    $sql .= " AND a.attendance_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}

if (in_array($status, $allowed_statuses, true)) {
    $sql .= " AND a.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY a.attendance_date DESC, e.full_name ASC";

$stmt = $conn->prepare($sql);
$records = false;

if ($stmt) {
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $records = $stmt->get_result();
}

// Summary totals follow the same filters as the displayed report.
$summary_sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                    SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
                    SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_count,
                    SUM(CASE WHEN a.status = 'On Leave' THEN 1 ELSE 0 END) AS leave_count
                FROM attendance a
                INNER JOIN employees e ON a.employee_id = e.id
                WHERE 1 = 1";

$summary_params = [];
$summary_types = "";

if ($search !== "") {
    $summary_sql .= " AND (e.full_name LIKE ? OR e.staff_id LIKE ?)";
    $summary_params[] = $term;
    $summary_params[] = $term;
    $summary_types .= "ss";
}

if ($department_id && $department_id > 0) {
    $summary_sql .= " AND e.department_id = ?";
    $summary_params[] = $department_id;
    $summary_types .= "i";
}

if ($start_date !== "") {
    $summary_sql .= " AND a.attendance_date >= ?";
    $summary_params[] = $start_date;
    $summary_types .= "s";
}

if ($end_date !== "") {
    $summary_sql .= " AND a.attendance_date <= ?";
    $summary_params[] = $end_date;
    $summary_types .= "s";
}

if (in_array($status, $allowed_statuses, true)) {
    $summary_sql .= " AND a.status = ?";
    $summary_params[] = $status;
    $summary_types .= "s";
}

$summary_stmt = $conn->prepare($summary_sql);
$summary = [
    "total" => 0,
    "present_count" => 0,
    "absent_count" => 0,
    "late_count" => 0,
    "leave_count" => 0
];

if ($summary_stmt) {
    if ($summary_types !== "") {
        $summary_stmt->bind_param($summary_types, ...$summary_params);
    }

    $summary_stmt->execute();
    $summary_result = $summary_stmt->get_result();

    if ($summary_row = $summary_result->fetch_assoc()) {
        foreach ($summary as $key => $value) {
            $summary[$key] = (int)($summary_row[$key] ?? 0);
        }
    }
}

$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);
?><!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports | AHSF HRIS</title>
    <link rel="stylesheet" href="assets/style.css"><style>
    .report-container {
        max-width: 1400px;
        margin: 25px auto;
        padding: 0 18px;
    }

    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    .report-header h1 {
        margin: 0;
        color: #176b43;
    }

    .report-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
        gap: 14px;
        margin-bottom: 25px;
    }

    .report-card {
        background: white;
        padding: 18px;
        border-radius: 9px;
        border-left: 4px solid #176b43;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }

    .report-card span {
        color: #666;
        font-size: 13px;
    }

    .report-card strong {
        display: block;
        margin-top: 8px;
        color: #176b43;
        font-size: 27px;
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
        min-width: 140px;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        font: inherit;
    }

    .report-btn {
        padding: 10px 14px;
        background: #176b43;
        color: white;
        border: none;
        border-radius: 5px;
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
        min-width: 850px;
        border-collapse: collapse;
    }

    .report-table th,
    .report-table td {
        padding: 11px;
        border-bottom: 1px solid #ddd;
        text-align: left;
        vertical-align: top;
    }

    .report-table th {
        background: #176b43;
        color: white;
    }

    .report-table tr:nth-child(even) {
        background: #f7faf8;
    }

    .report-message {
        background: #fff0c2;
        color: #795800;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 15px;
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
        <h1>Attendance Reports</h1>
        <p>Albarka Health Spring Foundation (AHSF)</p>
    </div>

    <div class="no-print">
        <a href="dashboard.php" class="report-btn">Dashboard</a>
        <button onclick="window.print()" class="report-btn" type="button">
            Print Report
        </button>
    </div>
</div>

<?php if ($filter_error !== ""): ?>
    <div class="report-message"><?= e($filter_error) ?></div>
<?php endif; ?>

<div class="report-cards">
    <div class="report-card">
        <span>Total Records</span>
        <strong><?= $summary["total"] ?></strong>
    </div>
    <div class="report-card">
        <span>Present</span>
        <strong><?= $summary["present_count"] ?></strong>
    </div>
    <div class="report-card">
        <span>Absent</span>
        <strong><?= $summary["absent_count"] ?></strong>
    </div>
    <div class="report-card">
        <span>Late</span>
        <strong><?= $summary["late_count"] ?></strong>
    </div>
    <div class="report-card">
        <span>On Leave</span>
        <strong><?= $summary["leave_count"] ?></strong>
    </div>
</div>

<section class="report-panel">
    <h2>Staff Attendance Record</h2>

    <form method="GET" action="attendance_reports.php"
          class="report-filters no-print">

        <input type="search" name="search"
               placeholder="Search staff name or ID"
               value="<?= e($search) ?>">

        <select name="department_id">
            <option value="">All Departments</option>
            <?php if ($departments): ?>
                <?php while ($department = $departments->fetch_assoc()): ?>
                    <option value="<?= (int)$department["id"] ?>"
                        <?= $department_id == $department["id"] ? "selected" : "" ?>>
                        <?= e($department["department_name"]) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <label>
            <span class="report-note">From date</span><br>
            <input type="date" name="start_date" value="<?= e($start_date) ?>">
        </label>

        <label>
            <span class="report-note">To date</span><br>
            <input type="date" name="end_date" value="<?= e($end_date) ?>">
        </label>

        <select name="status">
            <option value="">All Attendance Statuses</option>
            <?php foreach ($allowed_statuses as $option): ?>
                <option value="<?= e($option) ?>"
                    <?= $status === $option ? "selected" : "" ?>>
                    <?= e($option) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="report-btn">Filter</button>
        <a href="attendance_reports.php" class="report-btn">Reset</a>
    </form>

    <div class="report-table-wrap">
        <table class="report-table">
            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Date</th>
                    <th>Staff ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th>Clock In</th>
                    <th>Clock Out</th>
                    <th>Notes</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($records && $records->num_rows > 0): ?>
                <?php $sn = 1; ?>
                <?php while ($record = $records->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sn++ ?></td>
                        <td><?= e($record["attendance_date"]) ?></td>
                        <td><?= e($record["staff_id"]) ?></td>
                        <td><?= e($record["full_name"]) ?></td>
                        <td><?= e($record["department_name"] ?? "Not assigned") ?></td>
                        <td><?= e($record["status"]) ?></td>
                        <td><?= e($record["clock_in"] ?? "") ?></td>
                        <td><?= e($record["clock_out"] ?? "") ?></td>
                        <td><?= e($record["notes"] ?? "") ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9">No attendance records found for the selected filters.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="report-note">
        Report generated on <?= date("d M Y, h:i A") ?>.
        Use Print Report to print or save this report as a PDF.
    </p>
</section>

</div>
</body>
</html>
