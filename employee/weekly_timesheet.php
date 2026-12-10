<?php
session_start();
require_once 'db.php';

date_default_timezone_set('Africa/Lagos');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'employee') {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($message, $type = 'success', $week = '') {
    $params = [
        'message' => $message,
        'type' => $type
    ];

    if ($week !== '') {
        $params['week'] = $week;
    }

    header('Location: weekly_timesheet.php?' . http_build_query($params));
    exit;
}

/* Find the employee linked to this login. */
$stmt = $conn->prepare(
    "SELECT employee_id FROM Users WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();
$stmt->close();

$employeeId = (int)($user['employee_id'] ?? 0);

if ($employeeId <= 0) {
    exit('Your login account is not linked to an employee record. Please contact HR.');
}

/* Calculate the Monday-Sunday reporting week. */
$today = new DateTimeImmutable('today');

$requestedWeek = $_GET['week'] ?? $_POST['week'] ?? $today->format('Y-m-d');

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $requestedWeek);
$dateErrors = DateTimeImmutable::getLastErrors();

if (
    !$date ||
    ($dateErrors !== false &&
        ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
    $date->format('Y-m-d') !== $requestedWeek
) {
    $date = $today;
}

$weekStart = $date->modify('monday this week');
$weekEnd = $weekStart->modify('+6 days');

$weekStartString = $weekStart->format('Y-m-d');
$weekEndString = $weekEnd->format('Y-m-d');

$csrfToken = $_SESSION['weekly_timesheet_csrf']
    ??= bin2hex(random_bytes(32));

/* Process weekly submission. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)) {
        redirectWithMessage(
            'Security verification failed. Please try again.',
            'error',
            $weekStartString
        );
    }

    if ($weekEnd > $today) {
        redirectWithMessage(
            'You can only submit a week that has ended.',
            'error',
            $weekStartString
        );
    }

    try {
        $conn->begin_transaction();

        /*
         * Lock the employee's weekly approval record, if one exists.
         * The unique employee/week index also prevents duplicate weekly records.
         */
        $stmt = $conn->prepare(
            "SELECT id, submission_status
             FROM Timesheet_Approvals
             WHERE employee_id = ?
               AND week_start = ?
             FOR UPDATE"
        );
        $stmt->bind_param("is", $employeeId, $weekStartString);
        $stmt->execute();
        $approvalResult = $stmt->get_result();
        $existingApproval = $approvalResult->fetch_assoc();
        $stmt->close();

        if (
            $existingApproval &&
            in_array(
                $existingApproval['submission_status'],
                ['Submitted', 'Approved'],
                true
            )
        ) {
            throw new RuntimeException(
                'This week has already been submitted or approved.'
            );
        }

        /*
         * Only Draft or Returned entries may be submitted.
         * Any other entry in the week blocks submission so that
         * the employee cannot submit an incomplete mixture of statuses.
         */
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total_entries,
                    SUM(CASE
                        WHEN timesheet_status IN ('Draft', 'Returned')
                        THEN 1 ELSE 0
                    END) AS eligible_entries
             FROM Timesheets
             WHERE employee_id = ?
               AND work_date BETWEEN ? AND ?"
        );
        $stmt->bind_param(
            "iss",
            $employeeId,
            $weekStartString,
            $weekEndString
        );
        $stmt->execute();
        $counts = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $totalEntries = (int)($counts['total_entries'] ?? 0);
        $eligibleEntries = (int)($counts['eligible_entries'] ?? 0);

        if ($totalEntries === 0) {
            throw new RuntimeException(
                'There are no timesheet entries for this week.'
            );
        }

        if ($eligibleEntries !== $totalEntries) {
            throw new RuntimeException(
                'This week contains entries that cannot be submitted together. Please contact your supervisor or HR.'
            );
        }

        /*
         * Update all eligible daily entries.
         * Only this employee's entries within the selected week are affected.
         */
        $stmt = $conn->prepare(
            "UPDATE Timesheets
             SET timesheet_status = 'Submitted',
                 submitted_at = NOW()
             WHERE employee_id = ?
               AND work_date BETWEEN ? AND ?
               AND timesheet_status IN ('Draft', 'Returned')"
        );
        $stmt->bind_param(
            "iss",
            $employeeId,
            $weekStartString,
            $weekEndString
        );
        $stmt->execute();
        $updatedEntries = $stmt->affected_rows;
        $stmt->close();

        if ($updatedEntries !== $totalEntries) {
            throw new RuntimeException(
                'Not all entries could be submitted. Please try again.'
            );
        }

        /*
         * Create the weekly approval row, or reuse an existing Returned row.
         */
        if ($existingApproval) {
            $approvalId = (int)$existingApproval['id'];

            $stmt = $conn->prepare(
                "UPDATE Timesheet_Approvals
                 SET submission_status = 'Submitted',
                     submitted_by = ?,
                     reviewed_by = NULL,
                     reviewer_notes = NULL,
                     submitted_at = NOW(),
                     reviewed_at = NULL,
                     week_end = ?
                 WHERE id = ? AND employee_id = ?"
            );
            $stmt->bind_param(
                "isii",
                $userId,
                $weekEndString,
                $approvalId,
                $employeeId
            );
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO Timesheet_Approvals
                    (employee_id, week_start, week_end,
                     submission_status, submitted_by, submitted_at)
                 VALUES (?, ?, ?, 'Submitted', ?, NOW())"
            );
            $stmt->bind_param(
                "issi",
                $employeeId,
                $weekStartString,
                $weekEndString,
                $userId
            );
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();

        redirectWithMessage(
            'Your weekly timesheet has been submitted successfully.',
            'success',
            $weekStartString
        );

    } catch (Throwable $e) {
        $conn->rollback();

        $message = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'The submission could not be completed. Please try again.';

        redirectWithMessage(
            $message,
            'error',
            $weekStartString
        );
    }
}

/* Load the weekly approval status. */
$stmt = $conn->prepare(
    "SELECT submission_status, reviewer_notes, submitted_at, reviewed_at
     FROM Timesheet_Approvals
     WHERE employee_id = ? AND week_start = ?
     LIMIT 1"
);
$stmt->bind_param("is", $employeeId, $weekStartString);
$stmt->execute();
$approval = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* Load daily entries for the selected week. */
$stmt = $conn->prepare(
    "SELECT id, work_date, project_name, work_description,
            start_time, end_time, break_minutes,
            regular_hours, overtime_hours, work_days,
            timesheet_status
     FROM Timesheets
     WHERE employee_id = ?
       AND work_date BETWEEN ? AND ?
     ORDER BY work_date ASC, id ASC"
);
$stmt->bind_param(
    "iss",
    $employeeId,
    $weekStartString,
    $weekEndString
);
$stmt->execute();
$entriesResult = $stmt->get_result();

$entries = [];
$totalRegularHours = 0;
$totalOvertimeHours = 0;
$allEligible = true;

while ($row = $entriesResult->fetch_assoc()) {
    $entries[] = $row;
    $totalRegularHours += (float)$row['regular_hours'];
    $totalOvertimeHours += (float)$row['overtime_hours'];

    if (!in_array($row['timesheet_status'], ['Draft', 'Returned'], true)) {
        $allEligible = false;
    }
}
$stmt->close();

$canSubmit =
    count($entries) > 0 &&
    $allEligible &&
    $weekEnd <= $today &&
    (
        !$approval ||
        !in_array(
            $approval['submission_status'],
            ['Submitted', 'Approved'],
            true
        )
    );

$message = $_GET['message'] ?? '';
$messageType = $_GET['type'] ?? 'success';

function formatTimeValue($value) {
    if (!$value) {
        return '—';
    }

    return date('g:i A', strtotime($value));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Weekly Timesheet | AHSF HRIS</title>

<style>
:root {
    --navy: #102c54;
    --navy-dark: #0a1d39;
    --blue: #1c5d99;
    --background: #f3f6fb;
    --border: #dfe6ef;
    --text: #243247;
    --muted: #65758b;
    --white: #ffffff;
}
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: var(--background);
    color: var(--text);
}
.topbar {
    background: var(--navy);
    color: white;
    padding: 22px 5%;
}
.topbar h1 { margin: 0 0 6px; font-size: 24px; }
.topbar p { margin: 0; color: #dce7f5; font-size: 14px; }
.container {
    max-width: 1200px;
    margin: 28px auto;
    padding: 0 18px 35px;
}
.card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(16,44,84,.04);
}
.card h2 { margin-top: 0; color: var(--navy); font-size: 19px; }
.week-form {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 12px;
}
label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 7px;
}
input[type="date"] {
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    min-width: 200px;
}
button, .button {
    border: none;
    border-radius: 7px;
    background: var(--blue);
    color: white;
    padding: 11px 17px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}
button:disabled {
    background: #9aa8ba;
    cursor: not-allowed;
}
.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}
.stat {
    background: #f7f9fc;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 17px;
}
.stat span { color: var(--muted); font-size: 13px; }
.stat strong {
    display: block;
    font-size: 25px;
    color: var(--navy);
    margin-top: 8px;
}
.alert {
    border-radius: 8px;
    padding: 13px 15px;
    margin-bottom: 18px;
}
.success { background: #e8f7ee; color: #17633a; }
.error { background: #fff0f0; color: #982b2b; }
.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #edf2f7;
    font-size: 12px;
    font-weight: bold;
}
.status-submitted { background: #fff1cc; color: #805b00; }
.status-approved { background: #d9f5e4; color: #17633a; }
.status-returned { background: #ffe2e2; color: #982b2b; }
.table-wrap { overflow-x: auto; }
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}
th, td {
    text-align: left;
    padding: 12px 10px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: top;
}
th {
    background: #f5f8fc;
    color: var(--navy);
}
td.description { min-width: 190px; max-width: 300px; }
.muted { color: var(--muted); font-size: 13px; }
.actions { margin-top: 18px; }
@media (max-width: 650px) {
    .stats { grid-template-columns: 1fr; }
    .card { padding: 16px; }
}
</style>
</head>

<body>
<header class="topbar">
    <h1>AHSF | Weekly Timesheet</h1>
    <p>Albarka Health Spring Foundation — Monday to Sunday reporting</p>
</header>

<main class="container">

<?php if ($message !== ''): ?>
    <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>">
        <?= h($message) ?>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Select Reporting Week</h2>

    <form method="GET" class="week-form">
        <div>
            <label for="week">Choose any date in the week</label>
            <input type="date" id="week" name="week"
                   value="<?= h($weekStartString) ?>" required>
        </div>
        <button type="submit">View Week</button>
    </form>

    <p class="muted">
        Reporting period:
        <strong><?= h($weekStart->format('d M Y')) ?></strong>
        to
        <strong><?= h($weekEnd->format('d M Y')) ?></strong>
    </p>
</section>

<section class="card">
    <h2>Weekly Summary</h2>

    <div class="stats">
        <div class="stat">
            <span>Total Entries</span>
            <strong><?= count($entries) ?></strong>
        </div>
        <div class="stat">
            <span>Total Regular Hours</span>
            <strong><?= number_format($totalRegularHours, 2) ?></strong>
        </div>
        <div class="stat">
            <span>Total Overtime Hours</span>
            <strong><?= number_format($totalOvertimeHours, 2) ?></strong>
        </div>
    </div>

    <p style="margin-bottom:0">
        Weekly Submission Status:
        <?php if ($approval): ?>
            <span class="status status-<?= strtolower(h($approval['submission_status'])) ?>">
                <?= h($approval['submission_status']) ?>
            </span>
        <?php else: ?>
            <span class="status">Not Submitted</span>
        <?php endif; ?>
    </p>

    <?php if (!empty($approval['reviewer_notes'])): ?>
        <p><strong>Supervisor's notes:</strong>
            <?= nl2br(h($approval['reviewer_notes'])) ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($approval['submitted_at'])): ?>
        <p class="muted">
            Submitted: <?= h($approval['submitted_at']) ?>
        </p>
    <?php endif; ?>

    <?php if (!empty($approval['reviewed_at'])): ?>
        <p class="muted">
            Last reviewed: <?= h($approval['reviewed_at']) ?>
        </p>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Daily Timesheet Entries</h2>

    <?php if (!$entries): ?>
        <p>No timesheet entries were found for this week.</p>
        <p class="muted">
            Add your daily entries from the Timesheet page first.
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Project</th>
                        <th>Work Description</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Regular Hours</th>
                        <th>Overtime</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= h(date('D, d M', strtotime($entry['work_date']))) ?></td>
                        <td><?= h($entry['project_name'] ?: '—') ?></td>
                        <td class="description">
                            <?= nl2br(h($entry['work_description'] ?: '—')) ?>
                        </td>
                        <td><?= h(formatTimeValue($entry['start_time'])) ?></td>
                        <td><?= h(formatTimeValue($entry['end_time'])) ?></td>
                        <td><?= number_format((float)$entry['regular_hours'], 2) ?></td>
                        <td><?= number_format((float)$entry['overtime_hours'], 2) ?></td>
                        <td><?= h($entry['timesheet_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="actions">
            <?php if ($canSubmit): ?>
                <form method="POST"
                      onsubmit="return confirm('Submit all eligible timesheet entries for this Monday–Sunday week? You will not be able to edit them while the submission is under review.');">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="week" value="<?= h($weekStartString) ?>">
                    <button type="submit">Submit Weekly Timesheet</button>
                </form>
            <?php elseif ($weekEnd > $today): ?>
                <p class="muted">
                    This week has not ended. You can submit it after Sunday.
                </p>
            <?php elseif ($approval && $approval['submission_status'] === 'Submitted'): ?>
                <p class="muted">
                    Your submission is awaiting supervisor review.
                </p>
            <?php elseif ($approval && $approval['submission_status'] === 'Approved'): ?>
                <p class="muted">
                    This week's timesheet has been approved.
                </p>
            <?php elseif (!$allEligible): ?>
                <p class="muted">
                    Some entries are not eligible for submission. Check their statuses or contact HR.
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<p>
    <a class="button" href="timesheet.php">Back to Daily Timesheet</a>
    &nbsp;
    <a class="button" href="employee_dashboard.php">Employee Dashboard</a>
</p>

</main>
</body>
</html>
