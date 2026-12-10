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
$status = trim($_GET["status"] ?? "");
$leave_type = trim($_GET["leave_type"] ?? "");
$start_date = trim($_GET["start_date"] ?? "");
$end_date = trim($_GET["end_date"] ?? "");

$allowed_statuses = ["Pending", "Approved", "Rejected", "Completed"];
$allowed_leave_types = [
    "Annual", "Sick", "Maternity", "Paternity",
    "Casual", "Compassionate", "Other"
];

function validDate($date) {
    if ($date === "") {
        return true;
    }

    $parsed = DateTime::createFromFormat("!Y-m-d", $date);

    return $parsed && $parsed->format("Y-m-d") === $date;
}

$filter_error = "";

if (!validDate($start_date) || !validDate($end_date)) {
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
            l.id,
            l.leave_type,
            l.start_date,
            l.end_date,
            l.reason,
            l.status,
            l.decision_reason,
            l.application_date,
            l.reviewed_at,
            e.staff_id,
            e.full_name,
            d.department_name
        FROM leave_applications l
        INNER JOIN employees e ON l.employee_id = e.id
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

if (in_array($status, $allowed_statuses, true)) {
    $sql .= " AND l.status = ?";
    $params[] = $status;
    $types .= "s";
}

if (in_array($leave_type, $allowed_leave_types, true)) {
    $sql .= " AND l.leave_type = ?";
    $params[] = $leave_type;
    $types .= "s";
}

if ($start_date !== "") {
    $sql .= " AND l.start_date >= ?";
    $params[] = $start_date;
    $types .= "s";
}

if ($end_date !== "") {
    $sql .= " AND l.end_date <= ?";
    $params[] = $end_date;
    $types .= "s";
}

$sql .= " ORDER BY l.application_date DESC";

$stmt = $conn->prepare($sql);
$records = false;

if ($stmt) {
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $records = $stmt->get_result();
}

// Summary totals reflect all applications, regardless of filters.
$summary = [
    "total" => 0,
    "Pending" => 0,
    "Approved" => 0,
    "Rejected" => 0,
    "Completed" => 0
];

$summary_result = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM leave_applications
     GROUP BY status"
);

if ($summary_result) {
    while ($row = $summary_result->fetch_assoc()) {
        $summary[$row["status"]] = (int)$row["total"];
        $summary["total"] += (int)$row["total"];
    }
}
?><!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Leave Reports | AHSF HRIS</title>

<link rel="stylesheet" href="assets/style.css">

<style>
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
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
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
        min-width: 1000px;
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
<body><div class="report-container"><div class="report-header">
    <div>
        <h1>Leave Reports</h1>
        <p>Albarka Health Spring Foundation (AHSF)</p>
    </div>

    <div class="no-print">
        <a href="dashboard.php" class="report-btn">Dashboard</a>

        <button type="button" onclick="window.print()" class="report-btn">
            Print Report
        </button>
    </div>
</div>

<?php if ($filter_error !== ""): ?>
    <div class="report-message"><?= e($filter_error) ?></div>
<?php endif; ?>

<div class="report-cards">
    <div class="report-card">
        <span>Total Applications</span>
        <strong><?= $summary["total"] ?></strong>
    </div>

    <div class="report-card">
        <span>Pending</span>
        <strong><?= $summary["Pending"] ?></strong>
    </div>

    <div class="report-card">
        <span>Approved</span>
        <strong><?= $summary["Approved"] ?></strong>
    </div>

    <div class="report-card">
        <span>Rejected</span>
        <strong><?= $summary["Rejected"] ?></strong>
    </div>

    <div class="report-card">
        <span>Completed</span>
        <strong><?= $summary["Completed"] ?></strong>
    </div>
</div>

<section class="report-panel">

    <h2>Employee Leave Application Report</h2>

    <form method="GET" action="leave_reports.php"
          class="report-filters no-print">

        <input type="search" name="search"
               placeholder="Search employee name or staff ID"
               value="<?= e($search) ?>">

        <select name="status">
            <option value="">All Statuses</option>

            <?php foreach ($allowed_statuses as $option): ?>
                <option value="<?= e($option) ?>"
                    <?= $status === $option ? "selected" : "" ?>>
                    <?= e($option) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="leave_type">
            <option value="">All Leave Types</option>

            <?php foreach ($allowed_leave_types as $option): ?>
                <option value="<?= e($option) ?>"
                    <?= $leave_type === $option ? "selected" : "" ?>>
                    <?= e($option) ?> Leave
                </option>
            <?php endforeach; ?>
        </select>

        <label>
            <span class="report-note">From date</span><br>
            <input type="date" name="start_date"
                   value="<?= e($start_date) ?>">
        </label>

        <label>
            <span class="report-note">To date</span><br>
            <input type="date" name="end_date"
                   value="<?= e($end_date) ?>">
        </label>

        <button type="submit" class="report-btn">Filter</button>

        <a href="leave_reports.php" class="report-btn">Reset</a>

    </form>

    <div class="report-table-wrap">
        <table class="report-table">

            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Staff ID</th>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Leave Type</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Decision Note</th>
                    <th>Application Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($records && $records->num_rows > 0): ?>

                <?php $sn = 1; ?>

                <?php while ($record = $records->fetch_assoc()): ?>

                    <tr>
                        <td><?= $sn++ ?></td>

                        <td><?= e($record["staff_id"]) ?></td>

                        <td><?= e($record["full_name"]) ?></td>

                        <td>
                            <?= e($record["department_name"] ?? "Not assigned") ?>
                        </td>

                        <td><?= e($record["leave_type"]) ?></td>

                        <td><?= e($record["start_date"]) ?></td>

                        <td><?= e($record["end_date"]) ?></td>

                        <td><?= nl2br(e($record["reason"])) ?></td>

                        <td><?= e($record["status"]) ?></td>

                        <td>
                            <?= nl2br(e($record["decision_reason"] ?? "")) ?>
                        </td>

                        <td><?= e($record["application_date"]) ?></td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="11">
                        No leave applications found for the selected filters.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>

    <p class="report-note">
        Report generated on <?= date("d M Y, h:i A") ?>.
        Use Print Report to print or save the report as a PDF.
    </p>

</section>

</div></body>
</html>
