<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Employees and supervisors can apply for leave.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['employee', 'supervisor'], true)
) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$message = '';
$message_type = '';

// Get the employee record linked to this account.
$stmt = $conn->prepare(
    "SELECT employee_id
     FROM users
     WHERE id = ? AND role IN ('employee', 'supervisor')
     LIMIT 1"
);

if (!$stmt) {
    exit('Unable to verify your employee account.');
}

$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($employee_id);
$employee_found = $stmt->fetch();
$stmt->close();

if (!$employee_found || !$employee_id) {
    exit('Your employee record could not be found. Please contact the administrator.');
}

$employee_id = (int) $employee_id;

// Create a CSRF token to protect the application form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process a new leave application.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($_SESSION['csrf_token'], $submitted_token)
    ) {
        $message = 'Your session verification failed. Please refresh the page and try again.';
        $message_type = 'error';
    } else {
        $leave_type = trim($_POST['leave_type'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        $allowed_leave_types = [
            'Annual Leave',
            'Sick Leave',
            'Casual Leave',
            'Maternity Leave',
            'Paternity Leave',
            'Compassionate Leave',
            'Other'
        ];

        $valid_start = DateTime::createFromFormat('!Y-m-d', $start_date);
        $valid_end = DateTime::createFromFormat('!Y-m-d', $end_date);

        $dates_are_valid =
            $valid_start !== false &&
            $valid_end !== false &&
            $valid_start->format('Y-m-d') === $start_date &&
            $valid_end->format('Y-m-d') === $end_date;

        if (
            !in_array($leave_type, $allowed_leave_types, true) ||
            !$dates_are_valid ||
            $start_date < date('Y-m-d') ||
            $end_date < $start_date ||
            $reason === '' ||
            strlen($reason) > 2000
        ) {
            $message = 'Please provide a valid leave type, valid future dates, and a reason of no more than 2,000 characters.';
            $message_type = 'error';
        } else {
            // New requests always belong to the logged-in employee
            // and start with Pending status.
            $status = 'Pending';

            $insert = $conn->prepare(
                "INSERT INTO leave_applications
                    (employee_id, leave_type, start_date, end_date,
                     reason, status, applied_by, application_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
            );

            if (!$insert) {
                $message = 'Unable to prepare your application. Please contact the administrator.';
                $message_type = 'error';
            } else {
                $insert->bind_param(
                    'isssssi',
                    $employee_id,
                    $leave_type,
                    $start_date,
                    $end_date,
                    $reason,
                    $status,
                    $user_id
                );

                if ($insert->execute()) {
                    // Prevent duplicate submission when the page is refreshed.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: employee_leave.php?submitted=1');
                    exit;
                } else {
                    $message = 'Your application could not be submitted. Please try again.';
                    $message_type = 'error';
                }

                $insert->close();
            }
        }
    }
}

if (isset($_GET['submitted']) && $_GET['submitted'] === '1') {
    $message = 'Your leave application was submitted successfully. It is awaiting review.';
    $message_type = 'success';
}

// Retrieve only this employee's leave applications.
$history_stmt = $conn->prepare(
    "SELECT id, leave_type, start_date, end_date,
            reason, status, decision_reason, application_date
     FROM leave_applications
     WHERE employee_id = ?
     ORDER BY application_date DESC, id DESC"
);

if (!$history_stmt) {
    exit('Unable to load your leave application history.');
}

$history_stmt->bind_param('i', $employee_id);
$history_stmt->execute();
$history = $history_stmt->get_result();

function leaveEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Leave Applications | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f2f6f3;
            color: #26352b;
            font-family: Arial, sans-serif;
        }

        header {
            background: #176b3a;
            color: white;
            padding: 22px 6%;
        }

        header h1 {
            margin: 0 0 7px;
            font-size: 25px;
        }

        header p {
            margin: 0;
            font-size: 14px;
        }

        .container {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 18px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
        }

        h2 {
            margin-top: 0;
            color: #176b3a;
            font-size: 21px;
        }

        .description {
            color: #68756c;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .message {
            padding: 14px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            color: #176b3a;
            background: #e0f5e6;
            border: 1px solid #bce7c8;
        }

        .error {
            color: #9d2424;
            background: #fff0f0;
            border: 1px solid #f0c6c6;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd8cf;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        textarea {
            min-height: 115px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            outline: 2px solid #b6dfc2;
            border-color: #176b3a;
        }

        button, .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 12px 18px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: #176b3a;
            color: white;
        }

        .btn-secondary {
            background: #e8eee9;
            color: #26352b;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
        }

        th, td {
            text-align: left;
            padding: 13px 12px;
            border-bottom: 1px solid #e4ebe6;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #f4f8f5;
            color: #176b3a;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .pending {
            background: #fff1cc;
            color: #815600;
        }

        .approved {
            background: #dff4e5;
            color: #176b3a;
        }

        .rejected {
            background: #ffe1e1;
            color: #9d2424;
        }

        .completed {
            background: #e4e8ff;
            color: #3949ab;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #68756c;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #78837b;
            font-size: 12px;
        }

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .card {
                padding: 19px;
            }

            header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>AHSF Human Resource Information System</h1>
    <p>Employee Self-Service Portal</p>
</header>

<main class="container">

    <?php if ($message !== ''): ?>
        <div class="message <?= $message_type === 'success' ? 'success' : 'error' ?>">
            <?= leaveEscape($message) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Apply for Leave</h2>

        <p class="description">
            Complete the form below to submit a leave request for HR review.
            Your application will initially have Pending status.
        </p>

        <form method="POST" action="employee_leave.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= leaveEscape($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="leave_type">Leave Type</label>
                    <select name="leave_type" id="leave_type" required>
                        <option value="">Select leave type</option>
                        <option value="Annual Leave">Annual Leave</option>
                        <option value="Sick Leave">Sick Leave</option>
                        <option value="Casual Leave">Casual Leave</option>
                        <option value="Maternity Leave">Maternity Leave</option>
                        <option value="Paternity Leave">Paternity Leave</option>
                        <option value="Compassionate Leave">Compassionate Leave</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        min="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        min="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="reason">Reason for Leave</label>
                    <textarea
                        name="reason"
                        id="reason"
                        maxlength="2000"
                        placeholder="Explain why you are requesting leave..."
                        required
                    ></textarea>
                </div>

            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    Submit Leave Application
                </button>

                <a href="<?= ($_SESSION['role'] ?? '') === 'supervisor' ? 'supervisor_dashboard.php' : 'employee_dashboard.php' ?>" class="btn btn-secondary">
                    Back to Dashboard
                </a>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>My Leave Application History</h2>

        <p class="description">
            Review the status and decision notes for your submitted applications.
        </p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>HR Decision Notes</th>
                        <th>Date Applied</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($history->num_rows > 0): ?>
                    <?php $sn = 1; ?>

                    <?php while ($row = $history->fetch_assoc()): ?>
                        <?php
                            $status_class = strtolower($row['status'] ?? 'pending');

                            if (!in_array(
                                $status_class,
                                ['pending', 'approved', 'rejected', 'completed'],
                                true
                            )) {
                                $status_class = 'pending';
                            }
                        ?>

                        <tr>
                            <td><?= $sn++ ?></td>
                            <td><?= leaveEscape($row['leave_type']) ?></td>
                            <td><?= leaveEscape($row['start_date']) ?></td>
                            <td><?= leaveEscape($row['end_date']) ?></td>
                            <td><?= nl2br(leaveEscape($row['reason'])) ?></td>

                            <td>
                                <span class="status <?= $status_class ?>">
                                    <?= leaveEscape($row['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= $row['decision_reason'] !== null &&
                                    trim((string) $row['decision_reason']) !== ''
                                    ? nl2br(leaveEscape($row['decision_reason']))
                                    : 'No decision notes yet' ?>
                            </td>

                            <td><?= leaveEscape($row['application_date']) ?></td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty">
                            You have not submitted any leave applications yet.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<footer>
    &copy; <?= date('Y') ?> Albarka Health Spring Foundation (AHSF).
    All rights reserved.
</footer>

</body>
</html>
<?php
$history_stmt->close();
?>
