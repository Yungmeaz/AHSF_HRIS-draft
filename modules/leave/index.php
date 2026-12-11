<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Only logged-in administrators can manage leave applications.
if (!isset($_SESSION["username"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit;
}

$message = "";
$message_type = "success";

// Safely display text in HTML.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Register a leave application or process an approval/rejection.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    // Register a new leave application on behalf of an employee.
    if ($action === "add") {
        $employee_id = filter_input(INPUT_POST, "employee_id", FILTER_VALIDATE_INT);
        $leave_type = trim($_POST["leave_type"] ?? "");
        $start_date = $_POST["start_date"] ?? "";
        $end_date = $_POST["end_date"] ?? "";
        $reason = trim($_POST["reason"] ?? "");

        $allowed_types = [
            "Annual", "Sick", "Maternity", "Paternity",
            "Casual", "Compassionate", "Other"
        ];

        $valid_dates = false;

        if ($start_date !== "" && $end_date !== "") {
            $start = DateTime::createFromFormat("!Y-m-d", $start_date);
            $end = DateTime::createFromFormat("!Y-m-d", $end_date);

            $valid_dates =
                $start &&
                $end &&
                $start->format("Y-m-d") === $start_date &&
                $end->format("Y-m-d") === $end_date &&
                $end >= $start;
        }

        if (!$employee_id || !in_array($leave_type, $allowed_types, true)
            || !$valid_dates || $reason === "") {
            $message = "Please complete all fields correctly. The end date cannot be before the start date.";
            $message_type = "error";
        } else {
            // Confirm that the employee exists and is active.
            $check = $conn->prepare(
                "SELECT id FROM employees WHERE id = ? AND employment_status = 'Active'"
            );

            if (!$check) {
                $message = "Could not validate the employee. Check your database structure.";
                $message_type = "error";
            } else {
                $check->bind_param("i", $employee_id);
                $check->execute();
                $employee_result = $check->get_result();

                if ($employee_result->num_rows === 0) {
                    $message = "Employee not found or the employee is not active.";
                    $message_type = "error";
                } else {
                    $admin_id = null;

                    // Store the admin's user ID when available.
                    $user_check = $conn->prepare(
                        "SELECT id FROM users WHERE username = ? LIMIT 1"
                    );

                    if ($user_check) {
                        $username = $_SESSION["username"];
                        $user_check->bind_param("s", $username);
                        $user_check->execute();
                        $user_result = $user_check->get_result();

                        if ($user_row = $user_result->fetch_assoc()) {
                            $admin_id = (int)$user_row["id"];
                        }
                        $user_check->close();
                    }

                    $insert = $conn->prepare(
                        "INSERT INTO leave_applications
                        (employee_id, leave_type, start_date, end_date, reason, applied_by)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    if (!$insert) {
                        $message = "Unable to prepare the application. Check that the leave_applications table exists.";
                        $message_type = "error";
                    } else {
                        $insert->bind_param(
                            "issssi",
                            $employee_id,
                            $leave_type,
                            $start_date,
                            $end_date,
                            $reason,
                            $admin_id
                        );

                        if ($insert->execute()) {
                            $message = "Leave application registered successfully.";
                        } else {
                            $message = "Could not register the leave application: " . $insert->error;
                            $message_type = "error";
                        }

                        $insert->close();
                    }
                }

                $check->close();
            }
        }
    }

    // Approve or reject a pending application.
    elseif ($action === "review") {
        $leave_id = filter_input(INPUT_POST, "leave_id", FILTER_VALIDATE_INT);
        $decision = $_POST["decision"] ?? "";
        $decision_reason = trim($_POST["decision_reason"] ?? "");

        if (!$leave_id || !in_array($decision, ["Approved", "Rejected"], true)) {
            $message = "Invalid leave application or decision.";
            $message_type = "error";
        } else {
            $admin_id = null;
            $username = $_SESSION["username"];

            $user_check = $conn->prepare(
                "SELECT id FROM users WHERE username = ? LIMIT 1"
            );

            if ($user_check) {
                $user_check->bind_param("s", $username);
                $user_check->execute();
                $user_result = $user_check->get_result();

                if ($user_row = $user_result->fetch_assoc()) {
                    $admin_id = (int)$user_row["id"];
                }

                $user_check->close();
            }

            $review = $conn->prepare(
                "UPDATE leave_applications
                 SET status = ?, decision_reason = ?, reviewed_by = ?,
                     reviewed_at = NOW()
                 WHERE id = ? AND status = 'Pending'"
            );

            if (!$review) {
                $message = "Could not process the decision. Check your database table.";
                $message_type = "error";
            } else {
                $review->bind_param(
                    "ssii",
                    $decision,
                    $decision_reason,
                    $admin_id,
                    $leave_id
                );

                if ($review->execute() && $review->affected_rows > 0) {
                    // Get the leave details to update employee status if currently active
                    $leave_info = $conn->prepare(
                        "SELECT employee_id, start_date, end_date
                         FROM leave_applications
                         WHERE id = ?"
                    );
                    if ($leave_info) {
                        $leave_info->bind_param("i", $leave_id);
                        $leave_info->execute();
                        $info = $leave_info->get_result()->fetch_assoc();
                        $leave_info->close();

                        if ($info && $decision === "Approved") {
                            $today = date("Y-m-d");
                            if ($today >= $info["start_date"] && $today <= $info["end_date"]) {
                                $upd = $conn->prepare(
                                    "UPDATE employees SET employment_status = 'On Leave' WHERE id = ?"
                                );
                                if ($upd) {
                                    $upd->bind_param("i", $info["employee_id"]);
                                    $upd->execute();
                                    $upd->close();
                                }
                            }
                        } elseif ($info && $decision === "Rejected") {
                            // Only set back to Active if no other currently active approved leave
                            $check_active = $conn->prepare(
                                "SELECT COUNT(*) AS cnt
                                 FROM leave_applications
                                 WHERE employee_id = ?
                                   AND status = 'Approved'
                                   AND CURDATE() BETWEEN start_date AND end_date"
                            );
                            if ($check_active) {
                                $check_active->bind_param("i", $info["employee_id"]);
                                $check_active->execute();
                                $cnt = (int)($check_active->get_result()->fetch_assoc()["cnt"] ?? 0);
                                $check_active->close();
                                if ($cnt === 0) {
                                    $upd = $conn->prepare(
                                        "UPDATE employees SET employment_status = 'Active' WHERE id = ?"
                                    );
                                    if ($upd) {
                                        $upd->bind_param("i", $info["employee_id"]);
                                        $upd->execute();
                                        $upd->close();
                                    }
                                }
                            }
                        }
                    }
                    $message = "Leave application " . strtolower($decision) . " successfully.";
                } else {
                    $message = "No pending application was updated. It may have already been reviewed.";
                    $message_type = "error";
                }

                $review->close();
            }
        }
    }

    // Mark an approved application as completed.
    elseif ($action === "complete") {
        $leave_id = filter_input(INPUT_POST, "leave_id", FILTER_VALIDATE_INT);

        if (!$leave_id) {
            $message = "Invalid leave application.";
            $message_type = "error";
        } else {
            $complete = $conn->prepare(
                "UPDATE leave_applications
                 SET status = 'Completed'
                 WHERE id = ? AND status = 'Approved'"
            );

            if ($complete) {
                $complete->bind_param("i", $leave_id);

                if ($complete->execute() && $complete->affected_rows > 0) {
                    // Set employee back to Active if no other active approved leave
                    $emp = $conn->prepare(
                        "SELECT employee_id FROM leave_applications WHERE id = ?"
                    );
                    if ($emp) {
                        $emp->bind_param("i", $leave_id);
                        $emp->execute();
                        $er = $emp->get_result()->fetch_assoc();
                        $emp->close();
                        if ($er) {
                            $eid = (int)$er["employee_id"];
                            $check_active = $conn->prepare(
                                "SELECT COUNT(*) AS cnt
                                 FROM leave_applications
                                 WHERE employee_id = ?
                                   AND status = 'Approved'
                                   AND CURDATE() BETWEEN start_date AND end_date"
                            );
                            if ($check_active) {
                                $check_active->bind_param("i", $eid);
                                $check_active->execute();
                                $cnt = (int)($check_active->get_result()->fetch_assoc()["cnt"] ?? 0);
                                $check_active->close();
                                if ($cnt === 0) {
                                    $upd = $conn->prepare(
                                        "UPDATE employees SET employment_status = 'Active' WHERE id = ?"
                                    );
                                    if ($upd) {
                                        $upd->bind_param("i", $eid);
                                        $upd->execute();
                                        $upd->close();
                                    }
                                }
                            }
                        }
                    }
                    $message = "Leave application marked as completed.";
                } else {
                    $message = "Only approved leave applications can be marked as completed.";
                    $message_type = "error";
                }

                $complete->close();
            } else {
                $message = "Could not update the leave application.";
                $message_type = "error";
            }
        }
    }
}

// Get active employees for the registration form.
$employees = $conn->query(
    "SELECT id, staff_id, full_name
     FROM employees
     WHERE employment_status = 'Active'
     ORDER BY full_name ASC"
);

// Search and filter leave applications.
$search = trim($_GET["search"] ?? "");
$status_filter = $_GET["status"] ?? "";

$allowed_statuses = ["Pending", "Approved", "Rejected", "Completed"];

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
        WHERE 1 = ?";

$active_condition = 1;
$params = [$active_condition];
$types = "i";

if ($search !== "") {
    $sql .= " AND (e.full_name LIKE ? OR e.staff_id LIKE ? OR l.leave_type LIKE ?)";
    $search_value = "%" . $search . "%";
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $types .= "sss";
}

if (in_array($status_filter, $allowed_statuses, true)) {
    $sql .= " AND l.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY l.application_date DESC";

$statement = $conn->prepare($sql);
$leave_result = false;

if ($statement) {
    $statement->bind_param($types, ...$params);
    $statement->execute();
    $leave_result = $statement->get_result();
}

// Dashboard totals.
$totals = [
    "total" => 0,
    "Pending" => 0,
    "Approved" => 0,
    "Rejected" => 0,
    "Completed" => 0
];

$total_result = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM leave_applications
     GROUP BY status"
);

if ($total_result) {
    while ($row = $total_result->fetch_assoc()) {
        $totals[$row["status"]] = (int)$row["total"];
        $totals["total"] += (int)$row["total"];
    }
}
?><!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Management | AHSF HRIS</title>
    <link rel="stylesheet" href="assets/style.css"><style>
    .leave-container {
        max-width: 1400px;
        margin: 25px auto;
        padding: 0 18px;
    }

    .leave-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    .leave-heading h1 {
        margin: 0;
        color: #176b43;
    }

    .leave-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
        gap: 14px;
        margin-bottom: 25px;
    }

    .leave-stat {
        background: #fff;
        border-radius: 10px;
        padding: 18px;
        box-shadow: 0 2px 9px rgba(0,0,0,.08);
        border-left: 4px solid #176b43;
    }

    .leave-stat span {
        display: block;
        color: #666;
        font-size: 13px;
    }

    .leave-stat strong {
        display: block;
        margin-top: 8px;
        font-size: 27px;
        color: #176b43;
    }

    .leave-card {
        background: #fff;
        padding: 22px;
        margin-bottom: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 9px rgba(0,0,0,.08);
    }

    .leave-card h2 {
        margin-top: 0;
        color: #176b43;
    }

    .leave-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .leave-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .leave-field.full {
        grid-column: 1 / -1;
    }

    .leave-field label {
        font-weight: 600;
    }

    .leave-field input,
    .leave-field select,
    .leave-field textarea,
    .leave-filter input,
    .leave-filter select {
        width: 100%;
        box-sizing: border-box;
        padding: 11px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font: inherit;
    }

    .leave-field textarea {
        min-height: 85px;
        resize: vertical;
    }

    .leave-button {
        border: none;
        border-radius: 6px;
        padding: 10px 15px;
        background: #176b43;
        color: white;
        cursor: pointer;
        font: inherit;
        text-decoration: none;
        display: inline-block;
    }

    .leave-button:hover {
        opacity: .9;
    }

    .leave-button.reject {
        background: #b42318;
    }

    .leave-button.complete {
        background: #345c9c;
    }

    .leave-message {
        padding: 13px 15px;
        border-radius: 6px;
        margin-bottom: 20px;
    }

    .leave-message.success {
        background: #e5f7eb;
        color: #176b43;
    }

    .leave-message.error {
        background: #fde8e7;
        color: #a32018;
    }

    .leave-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }

    .leave-filter input {
        flex: 1;
        min-width: 180px;
    }

    .leave-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .leave-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }

    .leave-table th,
    .leave-table td {
        text-align: left;
        padding: 12px 10px;
        border-bottom: 1px solid #e5e5e5;
        vertical-align: top;
    }

    .leave-table th {
        background: #176b43;
        color: #fff;
    }

    .leave-table textarea {
        min-width: 150px;
        min-height: 55px;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    .leave-table select {
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 5px;
        margin-bottom: 7px;
    }

    .leave-status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
        white-space: nowrap;
    }

    .status-pending { background: #fff0c2; color: #795800; }
    .status-approved { background: #d9f5e3; color: #176b43; }
    .status-rejected { background: #fde0df; color: #a32018; }
    .status-completed { background: #dce9ff; color: #244c88; }

    .leave-small {
        color: #666;
        font-size: 12px;
    }

    @media (max-width: 650px) {
        .leave-form-grid {
            grid-template-columns: 1fr;
        }

        .leave-field.full {
            grid-column: auto;
        }

        .leave-card {
            padding: 15px;
        }
    }
</style>

</head>
<body><div class="leave-container"><div class="leave-heading">
    <div>
        <h1>Leave Management</h1>
        <p>Albarka Health Spring Foundation (AHSF)</p>
    </div>
    <a href="dashboard.php" class="leave-button">Back to Dashboard</a>
</div>

<?php if ($message !== ""): ?>
    <div class="leave-message <?= e($message_type) ?>">
        <?= e($message) ?>
    </div>
<?php endif; ?>

<div class="leave-grid">
    <div class="leave-stat">
        <span>Total Applications</span>
        <strong><?= $totals["total"] ?></strong>
    </div>
    <div class="leave-stat">
        <span>Pending</span>
        <strong><?= $totals["Pending"] ?></strong>
    </div>
    <div class="leave-stat">
        <span>Approved</span>
        <strong><?= $totals["Approved"] ?></strong>
    </div>
    <div class="leave-stat">
        <span>Rejected</span>
        <strong><?= $totals["Rejected"] ?></strong>
    </div>
    <div class="leave-stat">
        <span>Completed</span>
        <strong><?= $totals["Completed"] ?></strong>
    </div>
</div>

<section class="leave-card">
    <h2>Register Leave Application</h2>
    <p class="leave-small">
        Use this form to record an application submitted by an employee.
    </p>

    <form method="POST" action="leave.php">
        <input type="hidden" name="action" value="add">

        <div class="leave-form-grid">
            <div class="leave-field full">
                <label for="employee_id">Select Employee *</label>
                <select id="employee_id" name="employee_id" required>
                    <option value="">-- Select an active employee --</option>
                    <?php if ($employees): ?>
                        <?php while ($employee = $employees->fetch_assoc()): ?>
                            <option value="<?= (int)$employee["id"] ?>">
                                <?= e($employee["staff_id"]) ?> —
                                <?= e($employee["full_name"]) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="leave-field">
                <label for="leave_type">Leave Type *</label>
                <select id="leave_type" name="leave_type" required>
                    <option value="">-- Select leave type --</option>
                    <option value="Annual">Annual Leave</option>
                    <option value="Sick">Sick Leave</option>
                    <option value="Maternity">Maternity Leave</option>
                    <option value="Paternity">Paternity Leave</option>
                    <option value="Casual">Casual Leave</option>
                    <option value="Compassionate">Compassionate Leave</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="leave-field">
                <label for="start_date">Start Date *</label>
                <input type="date" id="start_date" name="start_date" required>
            </div>

            <div class="leave-field">
                <label for="end_date">End Date *</label>
                <input type="date" id="end_date" name="end_date" required>
            </div>

            <div class="leave-field full">
                <label for="reason">Reason for Leave *</label>
                <textarea id="reason" name="reason"
                          placeholder="Enter the employee's reason for requesting leave..."
                          required></textarea>
            </div>

            <div class="leave-field full">
                <button type="submit" class="leave-button">
                    Register Application
                </button>
            </div>
        </div>
    </form>
</section>

<section class="leave-card">
    <h2>Leave Applications</h2>

    <form method="GET" action="leave.php" class="leave-filter">
        <input type="search" name="search"
               placeholder="Search employee, staff ID"
               value="<?= e($search) ?>">

        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach ($allowed_statuses as $status): ?>
                <option value="<?= e($status) ?>"
                    <?= $status_filter === $status ? "selected" : "" ?>>
                    <?= e($status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="leave-button">Search</button>
        <a href="leave.php" class="leave-button">Reset</a>
    </form>

    <div class="leave-table-wrap">
        <table class="leave-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Leave Details</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Decision / Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($leave_result && $leave_result->num_rows > 0): ?>
                <?php while ($leave = $leave_result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?= e($leave["full_name"]) ?></strong><br>
                            <span class="leave-small">
                                <?= e($leave["staff_id"]) ?>
                            </span>
                        </td>

                        <td><?= e($leave["department_name"] ?? "Not assigned") ?></td>

                        <td>
                            <strong><?= e($leave["leave_type"]) ?> Leave</strong><br>
                            <span class="leave-small">
                                From: <?= e($leave["start_date"]) ?><br>
                                To: <?= e($leave["end_date"]) ?>
                            </span>
                        </td>

                        <td><?= nl2br(e($leave["reason"])) ?></td>

                        <td>
                            <span class="leave-status status-<?= strtolower(e($leave["status"])) ?>">
                                <?= e($leave["status"]) ?>
                            </span>
                            <?php if (!empty($leave["reviewed_at"])): ?>
                                <br>
                                <span class="leave-small">
                                    Reviewed: <?= e($leave["reviewed_at"]) ?>
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($leave["status"] === "Pending"): ?>
                                <form method="POST" action="leave.php">
                                    <input type="hidden" name="action" value="review">
                                    <input type="hidden" name="leave_id"
                                           value="<?= (int)$leave["id"] ?>">

                                    <label class="leave-small" for="decision_reason_<?= (int)$leave["id"] ?>">
                                        Decision note (optional)
                                    </label><br>

                                    <textarea
                                        id="decision_reason_<?= (int)$leave["id"] ?>"
                                        name="decision_reason"
                                        placeholder="Enter decision note..."></textarea><br>

                                    <button type="submit" name="decision"
                                            value="Approved" class="leave-button">
                                        Approve
                                    </button>

                                    <button type="submit" name="decision"
                                            value="Rejected"
                                            class="leave-button reject"
                                            onclick="return confirm('Are you sure you want to reject this application?');">
                                        Reject
                                    </button>
                                </form>

                            <?php elseif ($leave["status"] === "Approved"): ?>
                                <p>
                                    <?= $leave["decision_reason"] !== ""
                                        ? nl2br(e($leave["decision_reason"]))
                                        : '<span class="leave-small">No decision note.</span>' ?>
                                </p>

                                <form method="POST" action="leave.php"
                                      onsubmit="return confirm('Mark this leave as completed?');">
                                    <input type="hidden" name="action" value="complete">
                                    <input type="hidden" name="leave_id"
                                           value="<?= (int)$leave["id"] ?>">
                                    <button type="submit" class="leave-button complete">
                                        Mark Completed
                                    </button>
                                </form>

                            <?php else: ?>
                                <?= $leave["decision_reason"] !== ""
                                    ? nl2br(e($leave["decision_reason"]))
                                    : '<span class="leave-small">No decision note.</span>' ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="6">No leave applications found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

</div></body>
</html>
