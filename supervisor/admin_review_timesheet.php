<?php
session_start();
require_once __DIR__ . '/db.php';

if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: login.php');
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

/*
|--------------------------------------------------------------------------
| PROCESS APPROVE / RETURN
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $submitted_token)) {
        $error = 'Session expired. Please refresh and try again.';
    } else {
        $approval_id = (int)($_POST['approval_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $notes = trim($_POST['notes'] ?? '');

        if ($approval_id <= 0 || !in_array($action, ['Approved', 'Returned'], true)) {
            $error = 'Invalid review action.';
        } elseif (strlen($notes) > 5000) {
            $error = 'Review notes must not exceed 5,000 characters.';
        } else {
            $conn->begin_transaction();
            try {
                // Confirm this timesheet belongs to a supervisor
                $check = $conn->prepare("
                    SELECT
                        ta.id,
                        ta.employee_id,
                        ta.week_start,
                        ta.week_end,
                        ta.submission_status,
                        e.full_name,
                        e.staff_id
                    FROM timesheet_approvals ta
                    INNER JOIN employees e ON e.id = ta.employee_id
                    INNER JOIN users u ON u.employee_id = e.id AND u.role = 'supervisor'
                    WHERE ta.id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                if (!$check) {
                    throw new Exception('Unable to verify the timesheet.');
                }
                $check->bind_param('i', $approval_id);
                $check->execute();
                $submission = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$submission) {
                    throw new Exception('This timesheet does not belong to a supervisor or does not exist.');
                }
                if ($submission['submission_status'] !== 'Submitted') {
                    throw new Exception('This timesheet has already been reviewed.');
                }

                // Update the weekly approval
                $update = $conn->prepare("
                    UPDATE timesheet_approvals
                    SET submission_status = ?,
                        reviewed_by = ?,
                        reviewer_notes = ?,
                        reviewed_at = NOW()
                    WHERE id = ?
                    AND submission_status = 'Submitted'
                ");
                if (!$update) {
                    throw new Exception('Unable to prepare the review update.');
                }
                $update->bind_param('sisi', $action, $admin_id, $notes, $approval_id);
                if (!$update->execute() || $update->affected_rows !== 1) {
                    $update->close();
                    throw new Exception('Could not update the weekly submission.');
                }
                $update->close();

                // Update individual timesheet entries
                $entries = $conn->prepare("
                    UPDATE timesheets
                    SET timesheet_status = ?
                    WHERE employee_id = ?
                    AND work_date BETWEEN ? AND ?
                    AND timesheet_status = 'Submitted'
                ");
                if (!$entries) {
                    throw new Exception('Unable to prepare timesheet entry update.');
                }
                $entries->bind_param(
                    'siss',
                    $action,
                    $submission['employee_id'],
                    $submission['week_start'],
                    $submission['week_end']
                );
                if (!$entries->execute()) {
                    $entries->close();
                    throw new Exception('Could not update the individual timesheet entries.');
                }
                $entries->close();

                $conn->commit();
                $message = 'Supervisor timesheet marked as ' . $action . '.';
            } catch (Exception $ex) {
                $conn->rollback();
                $error = $ex->getMessage();
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD SUPERVISOR TIMESHEETS
|--------------------------------------------------------------------------
*/
$filter = $_GET['status'] ?? 'Submitted';
$allowed_filters = ['Submitted', 'Approved', 'Returned', 'All'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'Submitted';
}

$sql = "
    SELECT
        ta.id,
        ta.week_start,
        ta.week_end,
        ta.submission_status,
        ta.submitted_at,
        ta.reviewed_at,
        ta.reviewer_notes,
        e.staff_id,
        e.full_name,
        e.job_title,
        d.department_name
    FROM timesheet_approvals ta
    INNER JOIN employees e ON e.id = ta.employee_id
    INNER JOIN users u ON u.employee_id = e.id AND u.role = 'supervisor'
    LEFT JOIN departments d ON d.id = e.department_id
";

if ($filter !== 'All') {
    $sql .= " WHERE ta.submission_status = ?";
}
$sql .= " ORDER BY ta.submitted_at DESC, ta.id DESC";

$stmt = $conn->prepare($sql);
if ($filter !== 'All') {
    $stmt->bind_param('s', $filter);
}
$stmt->execute();
$timesheets = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Timesheet Review | AHSF HRIS</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; }
        body { background: #f4f7fc; color: #172b55; }
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        h1 { margin-bottom: 8px; }
        .subtitle { color: #687895; margin-bottom: 20px; font-size: 14px; }
        .filters { margin-bottom: 18px; }
        .filters a { margin-right: 10px; text-decoration: none; padding: 6px 12px; border-radius: 6px; background: #e8eef8; color: #123b8f; font-size: 13px; }
        .filters a.active { background: #123b8f; color: white; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid #eef2f8; font-size: 13px; }
        th { background: #f8fafd; color: #4a5d80; font-weight: 600; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge.submitted { background: #fff1cc; color: #805b00; }
        .badge.approved { background: #d9f5e4; color: #17633a; }
        .badge.returned { background: #ffe2e2; color: #982b2b; }
        .review-form { display: flex; flex-direction: column; gap: 6px; }
        .review-form textarea { width: 100%; padding: 6px; font-size: 12px; border: 1px solid #d0d7e6; border-radius: 6px; }
        .btn { padding: 6px 10px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; margin-right: 4px; }
        .btn.approve { background: #17633a; color: white; }
        .btn.return { background: #982b2b; color: white; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .message.success { background: #d9f5e4; color: #17633a; }
        .message.error { background: #ffe2e2; color: #982b2b; }
        .back { display: inline-block; margin-bottom: 15px; color: #123b8f; text-decoration: none; font-size: 14px; }
        .empty { text-align: center; padding: 40px; color: #8491a8; }
    </style>
</head>
<body>
<div class="container">
    <a class="back" href="dashboard.php">&larr; Back to Admin Dashboard</a>
    <h1>Supervisor Timesheet Review</h1>
    <p class="subtitle">Approve or return timesheets submitted by supervisors only.</p>

    <?php if ($message): ?>
        <div class="message success"><?= h($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="filters">
        <?php foreach ($allowed_filters as $f): ?>
            <a href="?status=<?= h($f) ?>" class="<?= $filter === $f ? 'active' : '' ?>"><?= h($f) ?></a>
        <?php endforeach; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Staff ID</th>
                <th>Supervisor</th>
                <th>Department</th>
                <th>Week</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($timesheets && $timesheets->num_rows > 0): ?>
                <?php while ($row = $timesheets->fetch_assoc()): ?>
                    <tr>
                        <td><?= h($row['staff_id']) ?></td>
                        <td>
                            <?= h($row['full_name']) ?><br>
                            <small><?= h($row['job_title'] ?? '') ?></small>
                        </td>
                        <td><?= h($row['department_name'] ?? '—') ?></td>
                        <td><?= h($row['week_start']) ?> – <?= h($row['week_end']) ?></td>
                        <td>
                            <span class="badge <?= strtolower($row['submission_status']) ?>">
                                <?= h($row['submission_status']) ?>
                            </span>
                        </td>
                        <td><?= h($row['submitted_at']) ?></td>
                        <td>
                            <?php if ($row['submission_status'] === 'Submitted'): ?>
                                <form method="POST" class="review-form">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                                    <input type="hidden" name="approval_id" value="<?= (int)$row['id'] ?>">
                                    <textarea name="notes" rows="2" placeholder="Optional notes"></textarea>
                                    <div>
                                        <button type="submit" name="action" value="Approved" class="btn approve"
                                                onclick="return confirm('Approve this supervisor timesheet?')">Approve</button>
                                        <button type="submit" name="action" value="Returned" class="btn return"
                                                onclick="return confirm('Return this supervisor timesheet?')">Return</button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <small><?= h($row['reviewer_notes'] ?: 'Reviewed') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="empty">No supervisor timesheets found for this filter.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
