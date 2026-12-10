<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

if ($role !== 'employee') {
    http_response_code(403);
    exit("Access denied. This page is for employee accounts.");
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectToPage(string $message = '', string $type = 'success'): void {
    if ($message !== '') {
        $_SESSION['timesheet_message'] = $message;
        $_SESSION['timesheet_message_type'] = $type;
    }

    header("Location: timesheet.php");
    exit;
}

// CSRF token
if (empty($_SESSION['timesheet_csrf'])) {
    $_SESSION['timesheet_csrf'] = bin2hex(random_bytes(32));
}

// Resolve the logged-in employee
$stmt = $conn->prepare(
    "SELECT e.id, e.staff_id, e.full_name, e.project_name
     FROM Employees e
     INNER JOIN Users u ON u.employee_id = e.id
     WHERE u.id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    exit("Your account is not linked to an employee record. Please contact HR.");
}

$employeeId = (int)$employee['id'];

$message = $_SESSION['timesheet_message'] ?? '';
$messageType = $_SESSION['timesheet_message_type'] ?? 'success';

unset(
    $_SESSION['timesheet_message'],
    $_SESSION['timesheet_message_type']
);

$error = '';
$editing = null;

// Load a specific Draft/Returned entry for editing
if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if (!$editId || $editId < 1) {
        $error = "Invalid timesheet record.";
    } else {
        $editStmt = $conn->prepare(
            "SELECT *
             FROM Timesheets
             WHERE id = ?
               AND employee_id = ?
               AND timesheet_status IN ('Draft', 'Returned')
             LIMIT 1"
        );

        $editStmt->bind_param("ii", $editId, $employeeId);
        $editStmt->execute();

        $editing = $editStmt->get_result()->fetch_assoc();
        $editStmt->close();

        if (!$editing) {
            $error = "That record cannot be edited. Only your own Draft or Returned records can be edited.";
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['timesheet_csrf'], $token)
    ) {
        http_response_code(403);
        exit("Security check failed. Refresh the page and try again.");
    }

    $recordId = filter_var(
        $_POST['timesheet_id'] ?? 0,
        FILTER_VALIDATE_INT
    );

    $recordId = $recordId ?: 0;

    $workDate = trim($_POST['work_date'] ?? '');
    $projectName = trim($_POST['project_name'] ?? '');
    $description = trim($_POST['work_description'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');

    $breakMinutes = filter_var(
        $_POST['break_minutes'] ?? 0,
        FILTER_VALIDATE_INT
    );

    $overtimeHours = filter_var(
        $_POST['overtime_hours'] ?? 0,
        FILTER_VALIDATE_FLOAT
    );

    $workDays = filter_var(
        $_POST['work_days'] ?? 1,
        FILTER_VALIDATE_FLOAT
    );

    $action = $_POST['action'] ?? '';

    $validDate = DateTime::createFromFormat('!Y-m-d', $workDate);
    $today = date('Y-m-d');

    // Only Draft saving is permitted on this page.
    if ($action !== 'draft') {
        $error = "Daily entries must be saved as drafts. Use Weekly Timesheet Submission to submit your week for approval.";

    } elseif (
        !$validDate ||
        $validDate->format('Y-m-d') !== $workDate ||
        $workDate > $today
    ) {
        $error = "Please select a valid work date that is not in the future.";

    } elseif ($projectName === '' || mb_strlen($projectName) > 150) {
        $error = "Please enter a project or assignment (maximum 150 characters).";

    } elseif ($description === '' || mb_strlen($description) > 5000) {
        $error = "Please describe the work completed (maximum 5,000 characters).";

    } elseif (
        !is_int($breakMinutes) ||
        $breakMinutes < 0 ||
        $breakMinutes > 720
    ) {
        $error = "Break time must be between 0 and 720 minutes.";

    } elseif (
        $overtimeHours === false ||
        $overtimeHours < 0 ||
        $overtimeHours > 24
    ) {
        $error = "Overtime must be between 0 and 24 hours.";

    } elseif (
        $workDays === false ||
        $workDays <= 0 ||
        $workDays > 1
    ) {
        $error = "Workday fraction must be greater than 0 and no more than 1.";

    } elseif (
        !preg_match('/^\d{2}:\d{2}$/', $startTime) ||
        !preg_match('/^\d{2}:\d{2}$/', $endTime)
    ) {
        $error = "Please enter valid clock-in and clock-out times.";

    } else {
        $start = DateTime::createFromFormat('!H:i', $startTime);
        $end = DateTime::createFromFormat('!H:i', $endTime);

        if (
            !$start || !$end ||
            $start->format('H:i') !== $startTime ||
            $end->format('H:i') !== $endTime
        ) {
            $error = "Please enter valid working times.";

        } elseif ($end <= $start) {
            $error = "Clock-out must be later than clock-in. Overnight shifts must be handled separately.";

        } else {
            $elapsedMinutes = (int)(
                ($end->getTimestamp() - $start->getTimestamp()) / 60
            );

            if ($breakMinutes > $elapsedMinutes) {
                $error = "Break time cannot exceed the time between clock-in and clock-out.";

            } else {
                $regularHours = round(
                    ($elapsedMinutes - $breakMinutes) / 60,
                    2
                );

                // Daily entries are ALWAYS saved as Draft.
                // Weekly submission is handled separately.
                $status = 'Draft';
                $submittedAt = null;

                if ($recordId > 0) {

                    // Update only this employee's Draft/Returned record.
                    $update = $conn->prepare(
                        "UPDATE Timesheets
                         SET work_date = ?,
                             project_name = ?,
                             work_description = ?,
                             start_time = ?,
                             end_time = ?,
                             break_minutes = ?,
                             regular_hours = ?,
                             overtime_hours = ?,
                             work_days = ?,
                             timesheet_status = ?,
                             entered_by = ?,
                             submitted_at = ?,
                             supervisor_id = NULL,
                             supervisor_notes = NULL,
                             reviewed_at = NULL
                         WHERE id = ?
                           AND employee_id = ?
                           AND timesheet_status IN ('Draft', 'Returned')"
                    );

                    $updateTypes =
                        'sssss' . 'i' . 'ddd' . 's' . 'i' . 's' . 'ii';

                    $update->bind_param(
                        $updateTypes,
                        $workDate,
                        $projectName,
                        $description,
                        $startTime,
                        $endTime,
                        $breakMinutes,
                        $regularHours,
                        $overtimeHours,
                        $workDays,
                        $status,
                        $userId,
                        $submittedAt,
                        $recordId,
                        $employeeId
                    );

                    if ($update->execute()) {
                        $update->close();

                        redirectToPage(
                            "Your daily timesheet entry has been saved as a Draft."
                        );

                    } else {
                        $update->close();
                        $error = "Unable to update this timesheet. Please try again.";
                    }

                } else {

                    // Insert a new daily entry as Draft.
                    // Multiple entries on the same date are permitted.
                    $insert = $conn->prepare(
                        "INSERT INTO Timesheets
                         (
                             employee_id,
                             work_date,
                             project_name,
                             work_description,
                             start_time,
                             end_time,
                             break_minutes,
                             regular_hours,
                             overtime_hours,
                             work_days,
                             timesheet_status,
                             entered_by,
                             submitted_at
                         )
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $insertTypes =
                        'i' . 'sssss' . 'i' . 'ddd' . 's' . 'i' . 's';

                    $insert->bind_param(
                        $insertTypes,
                        $employeeId,
                        $workDate,
                        $projectName,
                        $description,
                        $startTime,
                        $endTime,
                        $breakMinutes,
                        $regularHours,
                        $overtimeHours,
                        $workDays,
                        $status,
                        $userId,
                        $submittedAt
                    );

                    if ($insert->execute()) {
                        $insert->close();

                        redirectToPage(
                            "Your daily timesheet entry has been saved as a Draft."
                        );

                    } else {
                        $insert->close();
                        $error = "Unable to save the timesheet. Please try again.";
                    }
                }
            }
        }
    }

    // Preserve entered values if validation fails.
    if ($error !== '') {
        $editing = [
            'id' => $recordId,
            'work_date' => $workDate,
            'project_name' => $projectName,
            'work_description' => $description,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'break_minutes' => $breakMinutes,
            'overtime_hours' => $overtimeHours,
            'work_days' => $workDays
        ];
    }
}

// Fetch recent records
$list = $conn->prepare(
    "SELECT
        id,
        work_date,
        project_name,
        regular_hours,
        overtime_hours,
        work_days,
        timesheet_status,
        supervisor_notes
     FROM Timesheets
     WHERE employee_id = ?
     ORDER BY work_date DESC, id DESC
     LIMIT 30"
);

$list->bind_param("i", $employeeId);
$list->execute();
$records = $list->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>My Timesheets | AHSF HRIS</title>

<style>
:root {
    --navy: #102b4e;
    --blue: #174a7e;
    --background: #f3f6fa;
    --white: #ffffff;
    --text: #263445;
    --muted: #687789;
    --border: #dce4ed;
    --green: #147d52;
    --red: #b42318;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: var(--background);
    color: var(--text);
}

header {
    background: var(--navy);
    color: var(--white);
    padding: 20px 5%;
}

.header-inner {
    max-width: 1200px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

header h1 {
    font-size: 21px;
    margin: 0 0 5px;
}

header p {
    margin: 0;
    font-size: 13px;
    color: #d8e4f2;
}

header a {
    color: white;
    text-decoration: none;
}

main {
    max-width: 1200px;
    margin: 28px auto;
    padding: 0 18px;
}

.card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 4px 14px rgba(16,43,78,.04);
}

h2 {
    margin-top: 0;
    color: var(--navy);
    font-size: 19px;
}

.intro {
    color: var(--muted);
    line-height: 1.6;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

label {
    display: block;
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 7px;
}

input,
textarea {
    width: 100%;
    border: 1px solid #cbd6e2;
    border-radius: 7px;
    padding: 11px;
    font: inherit;
    background: white;
}

textarea {
    min-height: 100px;
    resize: vertical;
}

.full {
    grid-column: 1 / -1;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

button,
.button {
    display: inline-block;
    border: 0;
    border-radius: 7px;
    padding: 11px 15px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}

.primary {
    background: var(--navy);
    color: white;
}

.secondary {
    background: #e8eef5;
    color: var(--navy);
}

.notice {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.success {
    background: #e7f7ef;
    color: var(--green);
}

.error {
    background: #fff0ef;
    color: var(--red);
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th,
td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
    text-align: left;
    font-size: 13px;
}

th {
    background: #f4f7fb;
    color: var(--navy);
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #edf1f6;
    font-size: 12px;
    font-weight: 700;
}

.badge.approved {
    color: #147d52;
    background: #e7f7ef;
}

.badge.submitted {
    color: #174a7e;
    background: #e8f1fb;
}

.badge.returned {
    color: #9a5b00;
    background: #fff3d8;
}

.badge.draft {
    color: #526173;
    background: #edf1f6;
}

small {
    color: var(--muted);
}

.workflow {
    background: #edf4fa;
    border-left: 4px solid var(--blue);
    padding: 14px 16px;
    margin-top: 18px;
    border-radius: 6px;
    font-size: 13px;
    line-height: 1.7;
}

@media (max-width: 650px) {
    .grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }

    .card {
        padding: 17px;
    }
}
</style>
</head>

<body>

<header>
    <div class="header-inner">
        <div>
            <h1>AHSF | HR Information System</h1>
            <p>Employee Timesheet Management</p>
        </div>

        <div>
            <?= h($employee['full_name']) ?> |
            <a href="employee_dashboard.php">Dashboard</a>
        </div>
    </div>
</header>

<main>

    <section class="card">

        <h2>
            <?= !empty($editing['id'])
                ? 'Edit Timesheet Entry'
                : 'Record Daily Work' ?>
        </h2>

        <p class="intro">
            Each entry represents a project or work period. You may create
            multiple entries on the same date. Save your daily entries as
            drafts. When all entries for the week are complete, use Weekly
            Timesheet Submission to send the entire week to your supervisor
            for review.
        </p>

        <?php if ($message): ?>
            <div class="notice <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="notice error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form
            method="post"
            action="timesheet.php<?= !empty($editing['id'])
                ? '?edit=' . (int)$editing['id']
                : '' ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['timesheet_csrf']) ?>"
            >

            <input
                type="hidden"
                name="timesheet_id"
                value="<?= (int)($editing['id'] ?? 0) ?>"
            >

            <div class="grid">

                <div>
                    <label for="work_date">Work Date</label>

                    <input
                        type="date"
                        id="work_date"
                        name="work_date"
                        max="<?= h(date('Y-m-d')) ?>"
                        value="<?= h($editing['work_date'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label for="project_name">Project / Assignment</label>

                    <input
                        type="text"
                        id="project_name"
                        name="project_name"
                        maxlength="150"
                        value="<?= h(
                            $editing['project_name']
                            ?? $employee['project_name']
                            ?? ''
                        ) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="start_time">Clock-in Time</label>

                    <input
                        type="time"
                        id="start_time"
                        name="start_time"
                        value="<?= h(
                            isset($editing['start_time'])
                            ? substr((string)$editing['start_time'], 0, 5)
                            : ''
                        ) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="end_time">Clock-out Time</label>

                    <input
                        type="time"
                        id="end_time"
                        name="end_time"
                        value="<?= h(
                            isset($editing['end_time'])
                            ? substr((string)$editing['end_time'], 0, 5)
                            : ''
                        ) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="break_minutes">Break (minutes)</label>

                    <input
                        type="number"
                        id="break_minutes"
                        name="break_minutes"
                        min="0"
                        max="720"
                        value="<?= h($editing['break_minutes'] ?? 0) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="overtime_hours">Overtime (hours)</label>

                    <input
                        type="number"
                        id="overtime_hours"
                        name="overtime_hours"
                        min="0"
                        max="24"
                        step="0.25"
                        value="<?= h($editing['overtime_hours'] ?? 0) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="work_days">Workday fraction (0–1)</label>

                    <input
                        type="number"
                        id="work_days"
                        name="work_days"
                        min="0.01"
                        max="1"
                        step="0.01"
                        value="<?= h($editing['work_days'] ?? 1) ?>"
                        required
                    >

                    <small>
                        Coordinate workday fractions with your supervisor
                        when recording multiple projects on the same day.
                    </small>
                </div>

                <div class="full">
                    <label for="work_description">Work Completed</label>

                    <textarea
                        id="work_description"
                        name="work_description"
                        maxlength="5000"
                        required
                    ><?= h($editing['work_description'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="actions">

                <button
                    class="primary"
                    type="submit"
                    name="action"
                    value="draft"
                >
                    Save Daily Entry
                </button>

                <?php if (!empty($editing['id'])): ?>

                    <a
                        class="button secondary"
                        href="timesheet.php"
                    >
                        Cancel Editing
                    </a>

                <?php endif; ?>

            </div>

        </form>

        <div class="workflow">
            <strong>Weekly submission process</strong><br>
            1. Record and save your daily work entries.<br>
            2. Confirm that all entries for the week are correct.<br>
            3. Open Weekly Timesheet Submission from your employee dashboard.<br>
            4. Submit the entire week for supervisor approval.
        </div>

    </section>

    <section class="card">

        <h2>My Recent Timesheets</h2>

        <p class="intro">
            Your 30 most recent entries, including their record IDs.
        </p>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Record ID</th>
                        <th>Date</th>
                        <th>Project</th>
                        <th>Regular Hours</th>
                        <th>Overtime</th>
                        <th>Workdays</th>
                        <th>Status</th>
                        <th>Supervisor Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($records->num_rows === 0): ?>

                    <tr>
                        <td colspan="9">
                            No timesheets recorded yet.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php while ($row = $records->fetch_assoc()): ?>

                        <?php
                        $badge = strtolower($row['timesheet_status']);
                        ?>

                        <tr>

                            <td><?= (int)$row['id'] ?></td>

                            <td><?= h($row['work_date']) ?></td>

                            <td><?= h($row['project_name']) ?></td>

                            <td><?= h($row['regular_hours']) ?></td>

                            <td><?= h($row['overtime_hours']) ?></td>

                            <td><?= h($row['work_days']) ?></td>

                            <td>
                                <span class="badge <?= h($badge) ?>">
                                    <?= h($row['timesheet_status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($row['supervisor_notes'] ?? '') ?>
                            </td>

                            <td>

                                <?php if (
                                    in_array(
                                        $row['timesheet_status'],
                                        ['Draft', 'Returned'],
                                        true
                                    )
                                ): ?>

                                    <a
                                        class="button secondary"
                                        href="timesheet.php?edit=<?= (int)$row['id'] ?>"
                                    >
                                        Edit
                                    </a>

                                <?php else: ?>

                                    <small>Locked</small>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>

<?php
$list->close();
$conn->close();
?>
