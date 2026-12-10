<?php
session_start();

require_once __DIR__ . '/db.php';

/*
|--------------------------------------------------------------------------
| AHSF HRIS - WEEKLY TIMESHEET SUBMISSION
|--------------------------------------------------------------------------
| Weekly period: Monday to Sunday
| Employees submit daily entries for supervisor review.
|--------------------------------------------------------------------------
*/

// Allow employees only.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'employee'
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectWithMessage($message, $type = 'success')
{
    $_SESSION['weekly_message'] = $message;
    $_SESSION['weekly_message_type'] = $type;

    $week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');

    header(
        'Location: submit_timesheet_week.php?week=' .
        urlencode($week)
    );
    exit;
}

// Create CSRF token.
if (empty($_SESSION['weekly_timesheet_csrf'])) {
    $_SESSION['weekly_timesheet_csrf'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['weekly_timesheet_csrf'];

// Find the employee linked to the logged-in account.
$stmt = $conn->prepare(
    "SELECT employee_id
     FROM Users
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$stmt->close();

if (!$user_data || empty($user_data['employee_id'])) {
    die(
        "Your login account is not linked to an employee record. " .
        "Please contact the HR administrator."
    );
}

$employee_id = (int)$user_data['employee_id'];

// Validate selected date.
$selected_date = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d');

$date_object = DateTime::createFromFormat('!Y-m-d', $selected_date);

if (
    !$date_object ||
    $date_object->format('Y-m-d') !== $selected_date
) {
    $date_object = new DateTime('today');
    $selected_date = $date_object->format('Y-m-d');
}

// Calculate Monday to Sunday.
$week_start_object = clone $date_object;
$week_start_object->modify('monday this week');

$week_end_object = clone $week_start_object;
$week_end_object->modify('+6 days');

$week_start = $week_start_object->format('Y-m-d');
$week_end = $week_end_object->format('Y-m-d');

// Prevent selecting a week that has not started.
$today = new DateTime('today');

if ($week_start_object > $today) {
    $week_start_object = new DateTime('today');
    $week_start_object->modify('monday this week');

    $week_end_object = clone $week_start_object;
    $week_end_object->modify('+6 days');

    $week_start = $week_start_object->format('Y-m-d');
    $week_end = $week_end_object->format('Y-m-d');
}

// Process weekly submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($posted_token) ||
        !hash_equals($csrf_token, $posted_token)
    ) {
        redirectWithMessage(
            "Security validation failed. Please try again.",
            "error"
        );
    }

    $posted_week_start = $_POST['week_start'] ?? '';

    // Ensure the submitted week matches the selected week.
    if ($posted_week_start !== $week_start) {
        redirectWithMessage(
            "Invalid week selected. Please try again.",
            "error"
        );
    }

    try {
        $conn->begin_transaction();

        // Lock and check the weekly approval record.
        $stmt = $conn->prepare(
            "SELECT id, submission_status
             FROM Timesheet_Approvals
             WHERE employee_id = ?
               AND week_start = ?
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->bind_param("is", $employee_id, $week_start);
        $stmt->execute();

        $approval_result = $stmt->get_result();
        $approval = $approval_result->fetch_assoc();
        $stmt->close();

        if (
            $approval &&
            in_array(
                $approval['submission_status'],
                ['Submitted', 'Approved'],
                true
            )
        ) {
            throw new Exception(
                "This week has already been submitted or approved."
            );
        }

        // Count editable entries and detect unexpected statuses.
        $stmt = $conn->prepare(
            "SELECT
                COUNT(*) AS total_entries,
                SUM(
                    CASE
                        WHEN timesheet_status IN ('Draft', 'Returned')
                        THEN 1 ELSE 0
                    END
                ) AS editable_entries,
                SUM(
                    CASE
                        WHEN timesheet_status NOT IN
                            ('Draft', 'Returned', 'Submitted')
                        THEN 1 ELSE 0
                    END
                ) AS unexpected_entries
             FROM Timesheets
             WHERE employee_id = ?
               AND work_date BETWEEN ? AND ?"
        );

        $stmt->bind_param(
            "iss",
            $employee_id,
            $week_start,
            $week_end
        );

        $stmt->execute();
        $count_result = $stmt->get_result();
        $counts = $count_result->fetch_assoc();
        $stmt->close();

        $total_entries = (int)($counts['total_entries'] ?? 0);
        $editable_entries = (int)($counts['editable_entries'] ?? 0);
        $unexpected_entries = (int)($counts['unexpected_entries'] ?? 0);

        if ($total_entries === 0) {
            throw new Exception(
                "You cannot submit an empty week. Record your daily work first."
            );
        }

        if ($unexpected_entries > 0) {
            throw new Exception(
                "Some entries are not editable or have unexpected statuses. " .
                "Please contact your administrator."
            );
        }

        if ($editable_entries === 0) {
            throw new Exception(
                "There are no draft or returned entries to submit."
            );
        }

        // Resolve assigned supervisor:
        // Individual assignment takes priority over department assignment.
        $stmt = $conn->prepare(
            "SELECT COALESCE(
                (
                    SELECT es.supervisor_user_id
                    FROM Employee_Supervisors es
                    WHERE es.employee_id = e.id
                    LIMIT 1
                ),
                (
                    SELECT ds.supervisor_user_id
                    FROM Department_Supervisors ds
                    WHERE ds.department_id = e.department_id
                    LIMIT 1
                )
            ) AS supervisor_user_id
             FROM Employees e
             WHERE e.id = ?
             LIMIT 1"
        );

        $stmt->bind_param("i", $employee_id);
        $stmt->execute();

        $supervisor_result = $stmt->get_result();
        $supervisor_data = $supervisor_result->fetch_assoc();
        $stmt->close();

        $supervisor_id = (
            $supervisor_data &&
            $supervisor_data['supervisor_user_id'] !== null
        )
            ? (int)$supervisor_data['supervisor_user_id']
            : null;

        // Save the weekly submission.
        if ($approval) {
            $approval_id = (int)$approval['id'];

            $stmt = $conn->prepare(
                "UPDATE Timesheet_Approvals
                 SET week_end = ?,
                     submission_status = 'Submitted',
                     submitted_by = ?,
                     reviewed_by = NULL,
                     reviewer_notes = NULL,
                     submitted_at = NOW(),
                     reviewed_at = NULL
                 WHERE id = ?
                   AND employee_id = ?"
            );

            $stmt->bind_param(
                "siii",
                $week_end,
                $user_id,
                $approval_id,
                $employee_id
            );

            $stmt->execute();
            $stmt->close();

        } else {
            $stmt = $conn->prepare(
                "INSERT INTO Timesheet_Approvals
                    (
                        employee_id,
                        week_start,
                        week_end,
                        submission_status,
                        submitted_by,
                        submitted_at
                    )
                 VALUES (?, ?, ?, 'Submitted', ?, NOW())"
            );

            $stmt->bind_param(
                "issi",
                $employee_id,
                $week_start,
                $week_end,
                $user_id
            );

            $stmt->execute();
            $stmt->close();
        }

        // Mark all entries in the week as submitted.
        if ($supervisor_id !== null) {
            $stmt = $conn->prepare(
                "UPDATE Timesheets
                 SET timesheet_status = 'Submitted',
                     submitted_at = NOW(),
                     supervisor_id = ?
                 WHERE employee_id = ?
                   AND work_date BETWEEN ? AND ?
                   AND timesheet_status IN ('Draft', 'Returned', 'Submitted')"
            );

            $stmt->bind_param(
                "iiss",
                $supervisor_id,
                $employee_id,
                $week_start,
                $week_end
            );

        } else {
            $stmt = $conn->prepare(
                "UPDATE Timesheets
                 SET timesheet_status = 'Submitted',
                     submitted_at = NOW(),
                     supervisor_id = NULL
                 WHERE employee_id = ?
                   AND work_date BETWEEN ? AND ?
                   AND timesheet_status IN ('Draft', 'Returned')"
            );

            $stmt->bind_param(
                "iss",
                $employee_id,
                $week_start,
                $week_end
            );
        }

        $stmt->execute();
        $stmt->close();

        $conn->commit();

        $_SESSION['weekly_message'] =
            "Your weekly timesheet has been submitted successfully.";

        $_SESSION['weekly_message_type'] = "success";

        header(
            "Location: submit_timesheet_week.php?week=" .
            urlencode($week_start)
        );

        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        $_SESSION['weekly_message'] = $e instanceof Exception
            ? $e->getMessage()
            : "An error occurred while submitting your timesheet.";

        $_SESSION['weekly_message_type'] = "error";

        header(
            "Location: submit_timesheet_week.php?week=" .
            urlencode($week_start)
        );

        exit;
    }
}

// Retrieve flash message.
$message = $_SESSION['weekly_message'] ?? '';
$message_type = $_SESSION['weekly_message_type'] ?? 'success';

unset(
    $_SESSION['weekly_message'],
    $_SESSION['weekly_message_type']
);

// Retrieve weekly submission status.
$stmt = $conn->prepare(
    "SELECT submission_status, submitted_at, reviewed_at,
            reviewer_notes
     FROM Timesheet_Approvals
     WHERE employee_id = ?
       AND week_start = ?
     LIMIT 1"
);

$stmt->bind_param("is", $employee_id, $week_start);
$stmt->execute();

$approval_result = $stmt->get_result();
$approval_data = $approval_result->fetch_assoc();
$stmt->close();

$weekly_status = $approval_data['submission_status'] ?? 'Draft';

// Retrieve timesheet entries for the selected week.
$stmt = $conn->prepare(
    "SELECT
        id,
        work_date,
        project_name,
        work_description,
        start_time,
        end_time,
        break_minutes,
        regular_hours,
        overtime_hours,
        work_days,
        timesheet_status
     FROM Timesheets
     WHERE employee_id = ?
       AND work_date BETWEEN ? AND ?
     ORDER BY work_date ASC, id ASC"
);

$stmt->bind_param(
    "iss",
    $employee_id,
    $week_start,
    $week_end
);

$stmt->execute();
$entries_result = $stmt->get_result();

$entries = [];
$total_regular_hours = 0;
$total_overtime_hours = 0;
$total_work_days = 0;

while ($row = $entries_result->fetch_assoc()) {
    $entries[] = $row;

    $total_regular_hours += (float)$row['regular_hours'];
    $total_overtime_hours += (float)$row['overtime_hours'];
    $total_work_days += (float)$row['work_days'];
}

$stmt->close();

$can_submit = (
    count($entries) > 0 &&
    in_array($weekly_status, ['Draft', 'Returned'], true)
);

$previous_week = clone $week_start_object;
$previous_week->modify('-7 days');

$next_week = clone $week_start_object;
$next_week->modify('+7 days');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Weekly Timesheet Submission | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6fb;
            font-family: Arial, sans-serif;
            color: #243247;
        }

        .topbar {
            background: #102a43;
            color: white;
            padding: 20px 25px;
        }

        .topbar h1 {
            margin: 0 0 6px;
            font-size: 24px;
        }

        .topbar p {
            margin: 0;
            color: #d9e6f2;
            font-size: 14px;
        }

        .container {
            width: 95%;
            max-width: 1250px;
            margin: 25px auto;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .button,
        button {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 11px 16px;
            background: #174a73;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .button.secondary {
            background: #64748b;
        }

        .button:hover,
        button:hover {
            opacity: 0.9;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(15, 35, 55, 0.06);
        }

        .card h2 {
            margin-top: 0;
            color: #102a43;
            font-size: 19px;
        }

        .week-selector {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 12px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input[type="date"] {
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            min-width: 190px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .summary-box {
            background: #edf4fa;
            padding: 18px;
            border-radius: 8px;
            border-left: 4px solid #174a73;
        }

        .summary-box span {
            display: block;
            color: #526477;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .summary-box strong {
            color: #102a43;
            font-size: 24px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            background: #e2e8f0;
            color: #334155;
        }

        .status.Submitted {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status.Approved {
            background: #dcfce7;
            color: #166534;
        }

        .status.Returned {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .alert.success {
            background: #dcfce7;
            color: #166534;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th,
        td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        th {
            background: #102a43;
            color: white;
            white-space: nowrap;
        }

        tr:hover td {
            background: #f8fafc;
        }

        .submit-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .submit-button {
            background: #087443;
            padding: 13px 22px;
            font-weight: bold;
        }

        .notice {
            font-size: 13px;
            line-height: 1.6;
            color: #64748b;
        }

        .empty {
            padding: 25px;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 700px) {
            .summary {
                grid-template-columns: 1fr;
            }

            .topbar h1 {
                font-size: 20px;
            }

            .card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <h1>AHSF HRIS</h1>
    <p>Weekly Timesheet Submission</p>
</header>

<main class="container">

    <div class="navigation">
        <a class="button secondary" href="employee_dashboard.php">
            Employee Dashboard
        </a>

        <a class="button" href="timesheet.php">
            Record Daily Timesheet
        </a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert <?= h($message_type) ?>">
            <?= h($message) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Select Timesheet Week</h2>

        <form method="GET" class="week-selector">
            <div>
                <label for="week">Choose any date in the week</label>

                <input
                    type="date"
                    id="week"
                    name="week"
                    value="<?= h($selected_date) ?>"
                    max="<?= h(date('Y-m-d')) ?>"
                    required
                >
            </div>

            <button type="submit">View Week</button>

            <a
                class="button secondary"
                href="submit_timesheet_week.php?week=<?= h($previous_week->format('Y-m-d')) ?>"
            >
                Previous Week
            </a>

            <?php if ($next_week <= $today): ?>
                <a
                    class="button secondary"
                    href="submit_timesheet_week.php?week=<?= h($next_week->format('Y-m-d')) ?>"
                >
                    Next Week
                </a>
            <?php endif; ?>
        </form>

        <p class="notice">
            Weekly period:
            <strong><?= h($week_start) ?></strong>
            to
            <strong><?= h($week_end) ?></strong>
            (Monday–Sunday).
        </p>
    </section>

    <section class="card">
        <h2>Weekly Summary</h2>

        <div class="summary">
            <div class="summary-box">
                <span>Total Entries</span>
                <strong><?= count($entries) ?></strong>
            </div>

            <div class="summary-box">
                <span>Regular Hours</span>
                <strong><?= number_format($total_regular_hours, 2) ?></strong>
            </div>

            <div class="summary-box">
                <span>Overtime Hours</span>
                <strong><?= number_format($total_overtime_hours, 2) ?></strong>
            </div>
        </div>

        <p style="margin-top:20px;">
            Total Workdays:
            <strong><?= number_format($total_work_days, 2) ?></strong>
        </p>

        <p>
            Weekly Submission Status:
            <span class="status <?= h($weekly_status) ?>">
                <?= h($weekly_status) ?>
            </span>
        </p>

        <?php if (!empty($approval_data['submitted_at'])): ?>
            <p class="notice">
                Submitted:
                <?= h($approval_data['submitted_at']) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($approval_data['reviewed_at'])): ?>
            <p class="notice">
                Reviewed:
                <?= h($approval_data['reviewed_at']) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($approval_data['reviewer_notes'])): ?>
            <div class="alert error">
                <strong>Supervisor's Feedback:</strong><br>
                <?= nl2br(h($approval_data['reviewer_notes'])) ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Daily Timesheet Entries</h2>

        <?php if (count($entries) > 0): ?>

            <div class="table-wrapper">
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
                            <th>Workdays</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($entries as $entry): ?>
                            <tr>
                                <td><?= h($entry['work_date']) ?></td>

                                <td>
                                    <?= h($entry['project_name'] ?: '—') ?>
                                </td>

                                <td>
                                    <?= h($entry['work_description'] ?: '—') ?>
                                </td>

                                <td><?= h($entry['start_time'] ?: '—') ?></td>

                                <td><?= h($entry['end_time'] ?: '—') ?></td>

                                <td>
                                    <?= number_format((float)$entry['regular_hours'], 2) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$entry['overtime_hours'], 2) ?>
                                </td>

                                <td>
                                    <?= number_format((float)$entry['work_days'], 2) ?>
                                </td>

                                <td>
                                    <span class="status <?= h($entry['timesheet_status']) ?>">
                                        <?= h($entry['timesheet_status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="5">WEEKLY TOTAL</th>
                            <th><?= number_format($total_regular_hours, 2) ?></th>
                            <th><?= number_format($total_overtime_hours, 2) ?></th>
                            <th><?= number_format($total_work_days, 2) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                No timesheet entries found for this week.
                <br><br>

                <a class="button" href="timesheet.php">
                    Record Daily Timesheet
                </a>
            </div>

        <?php endif; ?>
    </section>

    <section class="card">
        <div class="submit-area">

            <div>
                <h2>Submit Weekly Timesheet</h2>

                <p class="notice">
                    Check your daily entries before submitting.
                    Once submitted, the entries will be locked until your
                    supervisor approves or returns them.
                </p>
            </div>

            <?php if ($can_submit): ?>

                <form
                    method="POST"
                    action="submit_timesheet_week.php?week=<?= h($week_start) ?>"
                    onsubmit="return confirm('Are you sure you want to submit this entire week for supervisor review?');"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrf_token) ?>"
                    >

                    <input
                        type="hidden"
                        name="week_start"
                        value="<?= h($week_start) ?>"
                    >

                    <button type="submit" class="submit-button">
                        Submit Week for Approval
                    </button>
                </form>

            <?php elseif ($weekly_status === 'Submitted'): ?>

                <strong>Your week is awaiting supervisor review.</strong>

            <?php elseif ($weekly_status === 'Approved'): ?>

                <strong>This week has been approved.</strong>

            <?php else: ?>

                <strong>Record at least one editable entry before submitting.</strong>

            <?php endif; ?>

        </div>
    </section>

</main>

</body>
</html>
