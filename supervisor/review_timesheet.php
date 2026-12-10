<?php

session_start();

require_once __DIR__ . '/db.php';

if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    $_SESSION['role'] !== 'supervisor'
) {
    header("Location: login.php");
    exit;
}

$supervisor_id = (int) $_SESSION['user_id'];

$username = $_SESSION['username'] ?? 'Supervisor';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

function h($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| VERIFY THAT THE TIMESHEET BELONGS TO THIS SUPERVISOR
|--------------------------------------------------------------------------
*/

function assigned_submission(
    $conn,
    $approval_id,
    $supervisor_id,
    $lock = false
) {

    $sql = "

        SELECT
            ta.id AS approval_id,
            ta.employee_id,
            ta.week_start,
            ta.week_end,
            ta.submission_status,
            ta.submitted_at,
            ta.reviewer_notes,

            e.staff_id,
            e.full_name,
            e.job_title,

            d.department_name

        FROM Timesheet_Approvals ta

        INNER JOIN Employees e
            ON e.id = ta.employee_id

        LEFT JOIN Departments d
            ON d.id = e.department_id

        WHERE ta.id = ?

        AND (

            EXISTS (

                SELECT 1
                FROM Employee_Supervisors es

                WHERE es.employee_id = e.id
                AND es.supervisor_user_id = ?

            )

            OR

            (

                NOT EXISTS (

                    SELECT 1
                    FROM Employee_Supervisors es2

                    WHERE es2.employee_id = e.id

                )

                AND EXISTS (

                    SELECT 1
                    FROM Department_Supervisors ds

                    WHERE ds.department_id = e.department_id
                    AND ds.supervisor_user_id = ?

                )

            )

        )

        LIMIT 1
    ";

    if ($lock) {
        $sql .= " FOR UPDATE";
    }

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param(
        "iii",
        $approval_id,
        $supervisor_id,
        $supervisor_id
    );

    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $row ?: null;
}

/*
|--------------------------------------------------------------------------
| PROCESS APPROVAL OR RETURN
|--------------------------------------------------------------------------
*/

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $approval_id = (int)($_POST['approval_id'] ?? 0);

    $action = $_POST['action'] ?? '';

    $notes = trim($_POST['reviewer_notes'] ?? '');

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf_token, $_POST['csrf_token'])
    ) {

        $error = "Your security token is invalid. Reload the page and try again.";

    } elseif (
        $approval_id < 1 ||
        !in_array($action, ['Approved', 'Returned'], true)
    ) {

        $error = "Invalid review request.";

    } elseif (
        $action === 'Returned' &&
        $notes === ''
    ) {

        $error = "Please explain why the timesheet is being returned.";

    } elseif (strlen($notes) > 5000) {

        $error = "Review comments must not exceed 5,000 characters.";

    } else {

        $conn->begin_transaction();

        try {

            /*
            Check assignment and lock the weekly submission.
            */

            $submission = assigned_submission(
                $conn,
                $approval_id,
                $supervisor_id,
                true
            );

            if (!$submission) {

                throw new Exception(
                    "This submission does not exist or is not assigned to you."
                );

            }

            if ($submission['submission_status'] !== 'Submitted') {

                throw new Exception(
                    "This submission has already been reviewed."
                );

            }

            /*
            Update the weekly approval record.
            */

            $update = $conn->prepare("

                UPDATE Timesheet_Approvals

                SET
                    submission_status = ?,
                    reviewed_by = ?,
                    reviewer_notes = ?,
                    reviewed_at = NOW()

                WHERE id = ?
                AND submission_status = 'Submitted'

            ");

            if (!$update) {

                throw new Exception(
                    "Could not prepare the review update."
                );

            }

            $update->bind_param(
                "sisi",
                $action,
                $supervisor_id,
                $notes,
                $approval_id
            );

            if (
                !$update->execute() ||
                $update->affected_rows !== 1
            ) {

                $update->close();

                throw new Exception(
                    "The weekly submission could not be updated."
                );

            }

            $update->close();

            /*
            Update the individual submitted timesheet entries.
            */

            $entries = $conn->prepare("

                UPDATE Timesheets

                SET timesheet_status = ?

                WHERE employee_id = ?

                AND work_date BETWEEN ? AND ?

                AND timesheet_status = 'Submitted'

            ");

            if (!$entries) {

                throw new Exception(
                    "Could not prepare the individual timesheet update."
                );

            }

            $entries->bind_param(
                "siss",
                $action,
                $submission['employee_id'],
                $submission['week_start'],
                $submission['week_end']
            );

            if (!$entries->execute()) {

                $entries->close();

                throw new Exception(
                    "Could not update the individual timesheet entries."
                );

            }

            $entries->close();

            /*
            Save all changes.
            */

            $conn->commit();

            header("Location: supervisor_dashboard.php?review=success");

            exit;

        } catch (Exception $ex) {

            $conn->rollback();

            $error = $ex->getMessage();

        }

    }

}

/*
|--------------------------------------------------------------------------
| GET THE SELECTED TIMESHEET
|--------------------------------------------------------------------------
*/

$approval_id = (int)(
    $_GET['id'] ??
    $_POST['approval_id'] ??
    0
);

$submission = $approval_id > 0

    ? assigned_submission(
        $conn,
        $approval_id,
        $supervisor_id
    )

    : null;

if (!$submission && $error === '') {

    $error = "The requested timesheet could not be found, or it is not assigned to you.";

}

/*
|--------------------------------------------------------------------------
| GET DAILY TIMESHEET ENTRIES
|--------------------------------------------------------------------------
*/

$entries = [];

if ($submission) {

    $entry_sql = "

        SELECT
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

        ORDER BY work_date, start_time, id

    ";

    $entry_stmt = $conn->prepare($entry_sql);

    if ($entry_stmt) {

        $entry_stmt->bind_param(
            "iss",
            $submission['employee_id'],
            $submission['week_start'],
            $submission['week_end']
        );

        if ($entry_stmt->execute()) {

            $result = $entry_stmt->get_result();

            while ($row = $result->fetch_assoc()) {

                $entries[] = $row;

            }

        }

        $entry_stmt->close();

    }

}

/*
|--------------------------------------------------------------------------
| CALCULATE WEEKLY HOURS
|--------------------------------------------------------------------------
*/

$total_regular = 0;

$total_overtime = 0;

foreach ($entries as $entry) {

    $total_regular += (float)$entry['regular_hours'];

    $total_overtime += (float)$entry['overtime_hours'];

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Review Timesheet | AHSF HRIS</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f3f6fb;
    color: #263449;
}

.wrap {
    max-width: 1250px;
    margin: 30px auto;
    padding: 0 18px;
}

.header,
.panel {
    background: white;
    border-radius: 10px;
    padding: 24px;
    box-shadow: 0 2px 12px #102b4e0d;
    margin-bottom: 22px;
}

.header {
    background: #102b4e;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.header h1 {
    font-size: 23px;
    margin-bottom: 7px;
}

.header p {
    font-size: 13px;
    color: #d5e1ef;
}

.back {
    color: white;
    text-decoration: none;
    background: #24558b;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 13px;
}

h2 {
    font-size: 18px;
    color: #102b4e;
    margin-bottom: 17px;
}

.details {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.detail {
    background: #f5f8fc;
    padding: 14px;
    border-radius: 7px;
}

.detail small {
    display: block;
    color: #718096;
    margin-bottom: 6px;
}

.detail strong {
    color: #102b4e;
    font-size: 14px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #f0f4f9;
    color: #344861;
    text-align: left;
    font-size: 12px;
    padding: 13px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #edf1f6;
    font-size: 13px;
    vertical-align: top;
}

.empty {
    text-align: center;
    color: #718096;
    padding: 25px;
}

textarea {
    width: 100%;
    min-height: 110px;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font: 14px Arial;
    resize: vertical;
}

.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

button {
    border: 0;
    border-radius: 6px;
    padding: 12px 20px;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.approve {
    background: #16834a;
}

.return {
    background: #c0392b;
}

.approve:hover {
    background: #116b3c;
}

.return:hover {
    background: #a52f24;
}

.alert {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 18px;
    background: #fde8e8;
    color: #9b2226;
}

.readonly {
    background: #edf5ff;
    color: #214d7b;
    padding: 14px;
    border-radius: 7px;
    line-height: 1.6;
    font-size: 13px;
}

@media(max-width:700px) {

    .details {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
    }

    .panel {
        padding: 17px;
    }

}

</style>

</head>

<body>

<div class="wrap">

<header class="header">

    <div>

        <h1>Weekly Timesheet Review</h1>

        <p>
            AHSF HRIS | Supervisor: <?php echo h($username); ?>
        </p>

    </div>

    <a class="back" href="supervisor_dashboard.php">
        Back to Dashboard
    </a>

</header>

<?php if ($error !== ''): ?>

    <div class="alert">
        <?php echo h($error); ?>
    </div>

<?php endif; ?>

<?php if ($submission): ?>

<!-- EMPLOYEE DETAILS -->

<section class="panel">

    <h2>Employee and Submission Details</h2>

    <div class="details">

        <div class="detail">
            <small>Employee Name</small>
            <strong><?php echo h($submission['full_name']); ?></strong>
        </div>

        <div class="detail">
            <small>Staff ID</small>
            <strong><?php echo h($submission['staff_id']); ?></strong>
        </div>

        <div class="detail">
            <small>Department</small>
            <strong>
                <?php echo h($submission['department_name'] ?: 'Not assigned'); ?>
            </strong>
        </div>

        <div class="detail">
            <small>Job Title</small>
            <strong><?php echo h($submission['job_title']); ?></strong>
        </div>

        <div class="detail">
            <small>Week Start</small>
            <strong>
                <?php echo h(date('d M Y', strtotime($submission['week_start']))); ?>
            </strong>
        </div>

        <div class="detail">
            <small>Week End</small>
            <strong>
                <?php echo h(date('d M Y', strtotime($submission['week_end']))); ?>
            </strong>
        </div>

    </div>

</section>

<!-- DAILY TIMESHEET ENTRIES -->

<section class="panel">

    <h2>Daily Timesheet Entries</h2>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Work Date</th>
                    <th>Project</th>
                    <th>Work Description</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Break (min)</th>
                    <th>Regular Hours</th>
                    <th>Overtime</th>
                    <th>Work Days</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

            <?php if (!$entries): ?>

                <tr>
                    <td colspan="10" class="empty">
                        No timesheet entries were found for this week.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($entries as $entry): ?>

                    <tr>

                        <td>
                            <?php echo h(date('d M Y', strtotime($entry['work_date']))); ?>
                        </td>

                        <td>
                            <?php echo h($entry['project_name'] ?: '—'); ?>
                        </td>

                        <td>
                            <?php echo nl2br(h($entry['work_description'] ?: '—')); ?>
                        </td>

                        <td>
                            <?php echo h($entry['start_time'] ?: '—'); ?>
                        </td>

                        <td>
                            <?php echo h($entry['end_time'] ?: '—'); ?>
                        </td>

                        <td>
                            <?php echo (int)$entry['break_minutes']; ?>
                        </td>

                        <td>
                            <?php echo number_format((float)$entry['regular_hours'], 2); ?>
                        </td>

                        <td>
                            <?php echo number_format((float)$entry['overtime_hours'], 2); ?>
                        </td>

                        <td>
                            <?php echo number_format((float)$entry['work_days'], 2); ?>
                        </td>

                        <td>
                            <?php echo h($entry['timesheet_status']); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="details" style="margin-top:16px">

        <div class="detail">

            <small>Total Regular Hours</small>

            <strong>
                <?php echo number_format($total_regular, 2); ?>
            </strong>

        </div>

        <div class="detail">

            <small>Total Overtime Hours</small>

            <strong>
                <?php echo number_format($total_overtime, 2); ?>
            </strong>

        </div>

        <div class="detail">

            <small>Submission Status</small>

            <strong>
                <?php echo h($submission['submission_status']); ?>
            </strong>

        </div>

    </div>

</section>

<!-- SUPERVISOR DECISION -->

<section class="panel">

    <h2>Supervisor Decision</h2>

    <?php if ($submission['submission_status'] === 'Submitted'): ?>

        <form method="POST" action="review_timesheet.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo h($csrf_token); ?>"
            >

            <input
                type="hidden"
                name="approval_id"
                value="<?php echo (int)$submission['approval_id']; ?>"
            >

            <label
                for="reviewer_notes"
                style="display:block;font-size:13px;font-weight:bold;margin-bottom:8px"
            >
                Review Comments
            </label>

            <textarea
                id="reviewer_notes"
                name="reviewer_notes"
                maxlength="5000"
                placeholder="Enter comments. A reason is required when returning a timesheet."
            ></textarea>

            <div class="actions">

                <button
                    class="approve"
                    type="submit"
                    name="action"
                    value="Approved"
                    onclick="return confirm('Approve this weekly timesheet?');"
                >
                    Approve Timesheet
                </button>

                <button
                    class="return"
                    type="submit"
                    name="action"
                    value="Returned"
                    onclick="return confirm('Return this weekly timesheet for correction?');"
                >
                    Return for Correction
                </button>

            </div>

        </form>

    <?php else: ?>

        <div class="readonly">

            This submission has already been reviewed.

            Current status:

            <strong>
                <?php echo h($submission['submission_status']); ?>
            </strong>

            <br>

            Review Comments:

            <?php
            echo nl2br(
                h($submission['reviewer_notes'] ?: 'No comments recorded.')
            );
            ?>

        </div>

    <?php endif; ?>

</section>

<?php endif; ?>

</div>

</body>

</html>





