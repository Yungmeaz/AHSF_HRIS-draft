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

$stmt = $conn->prepare(
    "SELECT id, staff_id, full_name, project_name
     FROM Employees
     WHERE id = (
         SELECT employee_id FROM Users WHERE id = ?
     )
     LIMIT 1"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    exit("Your account is not linked to an employee record. Please contact HR.");
}

$employeeId = (int) $employee['id'];
$message = '';
$error = '';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $workDate = $_POST['work_date'] ?? '';
    $projectName = trim($_POST['project_name'] ?? '');
    $description = trim($_POST['work_description'] ?? '');
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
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
    $action = $_POST['action'] ?? 'draft';

    $validDate = DateTime::createFromFormat('!Y-m-d', $workDate);
    $today = date('Y-m-d');

    if (
        !$validDate ||
        $validDate->format('Y-m-d') !== $workDate ||
        $workDate > $today
    ) {
        $error = "Please select a valid work date that is not in the future.";
    } elseif ($projectName === '') {
        $error = "Please enter the project or assignment.";
    } elseif ($description === '') {
        $error = "Please describe the work completed.";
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
        $error = "Work days must be greater than 0 and no more than 1 for a daily record.";
    } elseif (
        !in_array($action, ['draft', 'submit'], true)
    ) {
        $error = "Invalid form action.";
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

                $status = $action === 'submit' ? 'Submitted' : 'Draft';
                $submittedAt = $action === 'submit' ? date('Y-m-d H:i:s') : null;

                $check = $conn->prepare(
                    "SELECT id, timesheet_status
                     FROM Timesheets
                     WHERE employee_id = ? AND work_date = ?
                     LIMIT 1"
                );
                $check->bind_param("is", $employeeId, $workDate);
                $check->execute();
                $existing = $check->get_result()->fetch_assoc();
                $check->close();

                if (
                    $existing &&
                    in_array(
                        $existing['timesheet_status'],
                        ['Submitted', 'Approved'],
                        true
                    )
                ) {
                    $error = "A submitted or approved record already exists for this date. Contact your supervisor if it needs correction.";
                } elseif ($existing) {
                    $update = $conn->prepare(
                        "UPDATE Timesheets
                         SET project_name = ?,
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
                         WHERE id = ? AND employee_id = ?
                           AND timesheet_status IN ('Draft','Returned')"
                    );

                    $update->bind_param(
                        "ssssidddsissii",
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
                        $existing['id'],
                        $employeeId
                    );

                    if ($update->execute() && $update->affected_rows >= 0) {
                        $message = $action === 'submit'
                            ? "Your timesheet has been submitted."
                            : "Your timesheet draft has been saved.";
                    } else {
                        $error = "Unable to save the timesheet. Please try again.";
                    }
                    $update->close();
                } else {
                    $insert = $conn->prepare(
                        "INSERT INTO Timesheets
                         (employee_id, work_date, project_name,
                          work_description, start_time, end_time,
                          break_minutes, regular_hours, overtime_hours,
                          work_days, timesheet_status, entered_by,
                          submitted_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $insert->bind_param(
                        "isssssidddsis",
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
                        $message = $action === 'submit'
                            ? "Your timesheet has been submitted."
                            : "Your timesheet draft has been saved.";
                    } else {
                        $error = "Unable to save the timesheet. Please try again.";
                    }
                    $insert->close();
                }
            }
        }
    }
}

$list = $conn->prepare(
    "SELECT id, work_date, project_name, regular_hours,
            overtime_hours, work_days, timesheet_status,
            supervisor_notes
     FROM Timesheets
     WHERE employee_id = ?
     ORDER BY work_date DESC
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
* { box-sizing: border-box; }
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
header h1 { font-size: 21px; margin: 0 0 5px; }
header p { margin: 0; font-size: 13px; color: #d8e4f2; }
header a { color: white; text-decoration: none; }
main { max-width: 1200px; margin: 28px auto; padding: 0 18px; }
.card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 4px 14px rgba(16,43,78,.04);
}
h2 { margin-top: 0; color: var(--navy); font-size: 19px; }
.intro { color: var(--muted); line-height: 1.6; }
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
input, textarea {
    width: 100%;
    border: 1px solid #cbd6e2;
    border-radius: 7px;
    padding: 11px;
    font: inherit;
    background: white;
}
textarea { min-height: 100px; resize: vertical; }
.full { grid-column: 1 / -1; }
.actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
button {
    border: 0;
    border-radius: 7px;
    padding: 12px 18px;
    font-weight: 700;
    cursor: pointer;
}
.primary { background: var(--navy); color: white; }
.secondary { background: #e8eef5; color: var(--navy); }
.notice {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
}
.success { background: #e7f7ef; color: var(--green); }
.error { background: #fff0ef; color: var(--red); }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 720px; }
th, td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
    text-align: left;
    font-size: 13px;
}
th { background: #f4f7fb; color: var(--navy); }
.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #edf1f6;
    font-size: 12px;
    font-weight: 700;
}
.badge.approved { color: #147d52; background: #e7f7ef; }
.badge.submitted { color: #174a7e; background: #e8f1fb; }
.badge.returned { color: #9a5b00; background: #fff3d8; }
small { color: var(--muted); }
@media (max-width: 650px) {
    .grid { grid-template-columns: 1fr; }
    .full { grid-column: auto; }
    .card { padding: 17px; }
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
        <h2>Record Daily Work</h2>
        <p class="intro">
            Enter your working hours and project details accurately.
            Submitted records may require supervisor review.
        </p>

        <?php if ($message): ?>
            <div class="notice success"><?= h($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="notice error"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="grid">
                <div>
                    <label for="work_date">Work Date</label>
                    <input type="date" id="work_date" name="work_date"
                           max="<?= h(date('Y-m-d')) ?>" required>
                </div>

                <div>
                    <label for="project_name">Project / Assignment</label>
                    <input type="text" id="project_name" name="project_name"
                           maxlength="150"
                           value="<?= h($employee['project_name'] ?? '') ?>"
                           required>
                </div>

                <div>
                    <label for="start_time">Clock-in Time</label>
                    <input type="time" id="start_time" name="start_time" required>
                </div>

                <div>
                    <label for="end_time">Clock-out Time</label>
                    <input type="time" id="end_time" name="end_time" required>
                </div>

                <div>
                    <label for="break_minutes">Break (minutes)</label>
                    <input type="number" id="break_minutes" name="break_minutes"
                           min="0" max="720" value="0" required>
                </div>

                <div>
                    <label for="overtime_hours">Overtime (hours)</label>
                    <input type="number" id="overtime_hours" name="overtime_hours"
                           min="0" max="24" step="0.25" value="0" required>
                </div>

                <div>
                    <label for="work_days">Workday fraction (0–1)</label>
                    <input type="number" id="work_days" name="work_days"
                           min="0.01" max="1" step="0.01" value="1" required>
                    <small>For example, 0.5 represents half a workday.</small>
                </div>

                <div class="full">
                    <label for="work_description">Work Completed</label>
                    <textarea id="work_description" name="work_description"
                              maxlength="5000" required></textarea>
                </div>
            </div>

            <div class="actions">
                <button class="secondary" type="submit" name="action"
                        value="draft">Save Draft</button>
                <button class="primary" type="submit" name="action"
                        value="submit">Submit Timesheet</button>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>My Recent Timesheets</h2>
        <p class="intro">Your 30 most recent daily records.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Project</th>
                        <th>Regular Hours</th>
                        <th>Overtime</th>
                        <th>Workdays</th>
                        <th>Status</th>
                        <th>Supervisor Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($records->num_rows === 0): ?>
                    <tr>
                        <td colspan="7">No timesheets recorded yet.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $records->fetch_assoc()): ?>
                        <?php
                        $badge = strtolower($row['timesheet_status']);
                        ?>
                        <tr>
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
                            <td><?= h($row['supervisor_notes'] ?? '') ?></td>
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
