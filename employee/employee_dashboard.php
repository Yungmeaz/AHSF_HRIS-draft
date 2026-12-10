<?php
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity_logger.php';

/* Employees and supervisors can access personal self-service features */
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['employee', 'supervisor'], true)
) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

/* Verify account security */
$security_stmt = $conn->prepare(
    "SELECT must_change_password
     FROM users
     WHERE id = ? AND role IN ('employee', 'supervisor')
     LIMIT 1"
);

if (!$security_stmt) {
    exit('Unable to verify your account security.');
}

$security_stmt->bind_param('i', $user_id);
$security_stmt->execute();

$security_user = $security_stmt->get_result()->fetch_assoc();

$security_stmt->close();

if (!$security_user) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

if ((int)$security_user['must_change_password'] === 1) {
    header('Location: employee_change_password.php?required=1');
    exit;
}

/* Retrieve employee profile */
$stmt = $conn->prepare(
    "SELECT
        e.id,
        e.staff_id,
        e.full_name,
        e.job_title,
        e.project_name,
        e.email,
        e.phone,
        e.employment_status,
        e.department_id,
        d.department_name
     FROM users u
     INNER JOIN employees e ON u.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE u.id = ? AND u.role IN ('employee', 'supervisor')
     LIMIT 1"
);

if (!$stmt) {
    exit('Unable to load your employee account.');
}

$stmt->bind_param('i', $user_id);
$stmt->execute();

$employee = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$employee) {
    http_response_code(403);
    exit('Your employee profile could not be found. Please contact HR.');
}

$employee_id = (int)$employee['id'];
$department_id = (int)($employee['department_id'] ?? 0);

/* Escape output */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* CSRF token */
if (empty($_SESSION['employee_dashboard_token'])) {
    $_SESSION['employee_dashboard_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['employee_dashboard_token'];

/* Select week: Monday to Sunday */
$selected_date = $_GET['week'] ?? date('Y-m-d');

$date_object = DateTime::createFromFormat('!Y-m-d', $selected_date);

if (!$date_object || $date_object->format('Y-m-d') !== $selected_date) {
    $date_object = new DateTime('today');
}

$date_object->modify('-' . ((int)$date_object->format('N') - 1) . ' days');

$week_start = $date_object->format('Y-m-d');

$week_end_object = clone $date_object;
$week_end_object->modify('+6 days');

$week_end = $week_end_object->format('Y-m-d');

$previous_week_object = clone $date_object;
$previous_week_object->modify('-7 days');

$previous_week = $previous_week_object->format('Y-m-d');

$next_week_object = clone $date_object;
$next_week_object->modify('+7 days');

$next_week = $next_week_object->format('Y-m-d');

$error_message = '';
$success_message = '';

/* Process employee dashboard forms */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, $posted_token)) {

        $error_message = 'Session validation failed. Please refresh the page and try again.';

    } else {

        $action = $_POST['action'] ?? '';

        /*
         * EMPLOYEE CLOCK-IN
         */
        if ($action === 'clock_in') {

            if (trim((string)$employee['employment_status']) !== 'Active') {

                $error_message = 'Your employment status does not currently permit attendance clock-in. Please contact HR.';

            } else {

                $today = date('Y-m-d');
                $current_time = date('H:i:s');

                try {

                    $conn->begin_transaction();

                    $attendance_check = $conn->prepare(
                        "SELECT id, status, clock_in, clock_out
                         FROM attendance
                         WHERE employee_id = ?
                         AND attendance_date = ?
                         LIMIT 1
                         FOR UPDATE"
                    );

                    if (!$attendance_check) {
                        throw new Exception('Unable to check your attendance record.');
                    }

                    $attendance_check->bind_param(
                        'is',
                        $employee_id,
                        $today
                    );

                    $attendance_check->execute();

                    $today_attendance = $attendance_check
                        ->get_result()
                        ->fetch_assoc();

                    $attendance_check->close();

                    if ($today_attendance && !empty($today_attendance['clock_in'])) {

                        throw new Exception('You have already clocked in today.');

                    }

                    if (
                        $today_attendance &&
                        in_array($today_attendance['status'], ['Absent', 'On Leave'], true)
                    ) {

                        throw new Exception('Your attendance has already been marked as Absent or On Leave. Please contact HR.');

                    }

                    // Determine status based on time (Late if after 08:00:00)
                    $late_threshold = '08:00:00';
                    $attendance_status = ($current_time > $late_threshold) ? 'Late' : 'Present';

                    if ($today_attendance) {

                        $clock_stmt = $conn->prepare(
                          "UPDATE attendance
SET clock_in = ?,
     status = ?,
     recorded_by = ?
WHERE id = ?
AND employee_id = ?
AND clock_in IS NULL"
                        );

                        if (!$clock_stmt) {
                            throw new Exception('Unable to prepare your clock-in.');
                        }

                        $attendance_id = (int)$today_attendance['id'];

                      $clock_stmt->bind_param(
    'ssiii',
    $current_time,
    $attendance_status,
    $user_id,
    $attendance_id,
    $employee_id
);

                    } else {

                        $clock_stmt = $conn->prepare(
                            "INSERT INTO attendance
                                (
                                    employee_id,
                                    attendance_date,
                                    status,
                                    clock_in,
                                    recorded_by
                                )
                             VALUES (?, ?, ?, ?, ?)"
                        );

                        if (!$clock_stmt) {
                            throw new Exception('Unable to prepare your clock-in.');
                        }

                        $clock_stmt->bind_param(
                            'isssi',
                            $employee_id,
                            $today,
                            $attendance_status,
                            $current_time,
                            $user_id
                        );
                    }

                    if (!$clock_stmt->execute()) {

                        $clock_stmt->close();

                        throw new Exception('Unable to record your clock-in. Please try again.');

                    }

                    if ($clock_stmt->affected_rows !== 1) {

                        $clock_stmt->close();

                        throw new Exception('Your attendance could not be updated. Please refresh the page.');

                    }

                    $clock_stmt->close();

                    $conn->commit();

                    $success_message = 'You have successfully clocked in at ' .
                        date('h:i A', strtotime($current_time)) . '.';

                    try {

                        log_activity(
                            $conn,
                            'EMPLOYEE_CLOCK_IN',
                            "Employee clocked in on {$today} at {$current_time}.",
                            $employee_id
                        );

                    } catch (Throwable $log_error) {

                        error_log(
                            'Employee clock-in logging failed: ' .
                            $log_error->getMessage()
                        );
                    }

                } catch (Throwable $exception) {

                    $conn->rollback();

                    $error_message = $exception->getMessage();
                }
            }
        }

        /*
         * EMPLOYEE CLOCK-OUT
         */
        elseif ($action === 'clock_out') {

            $today = date('Y-m-d');
            $current_time = date('H:i:s');

            try {

                $conn->begin_transaction();

                $attendance_check = $conn->prepare(
                    "SELECT id, status, clock_in, clock_out
                     FROM attendance
                     WHERE employee_id = ?
                     AND attendance_date = ?
                     LIMIT 1
                     FOR UPDATE"
                );

                if (!$attendance_check) {
                    throw new Exception('Unable to check your attendance record.');
                }

                $attendance_check->bind_param(
                    'is',
                    $employee_id,
                    $today
                );

                $attendance_check->execute();

                $today_attendance = $attendance_check
                    ->get_result()
                    ->fetch_assoc();

                $attendance_check->close();

                if (!$today_attendance || empty($today_attendance['clock_in'])) {

                    throw new Exception('You must clock in before you can clock out.');

                }

                if (!empty($today_attendance['clock_out'])) {

                    throw new Exception('You have already clocked out today.');

                }

                $attendance_id = (int)$today_attendance['id'];

                $clock_out_stmt = $conn->prepare(
                    "UPDATE attendance
                     SET clock_out = ?
                     WHERE id = ?
                     AND employee_id = ?
                     AND clock_out IS NULL"
                );

                if (!$clock_out_stmt) {
                    throw new Exception('Unable to prepare your clock-out.');
                }

                $clock_out_stmt->bind_param(
                    'sii',
                    $current_time,
                    $attendance_id,
                    $employee_id
                );

                if (!$clock_out_stmt->execute()) {

                    $clock_out_stmt->close();

                    throw new Exception('Unable to record your clock-out. Please try again.');

                }

                if ($clock_out_stmt->affected_rows !== 1) {

                    $clock_out_stmt->close();

                    throw new Exception('Your clock-out could not be recorded. Please refresh the page.');

                }

                $clock_out_stmt->close();

                $conn->commit();

                $success_message = 'You have successfully clocked out at ' .
                    date('h:i A', strtotime($current_time)) . '.';

                try {

                    log_activity(
                        $conn,
                        'EMPLOYEE_CLOCK_OUT',
                        "Employee clocked out on {$today} at {$current_time}.",
                        $employee_id
                    );

                } catch (Throwable $log_error) {

                    error_log(
                        'Employee clock-out logging failed: ' .
                        $log_error->getMessage()
                    );
                }

            } catch (Throwable $exception) {

                $conn->rollback();

                $error_message = $exception->getMessage();
            }
        }

        /*
         * SAVE OR UPDATE A DAILY TIMESHEET DRAFT
         */
        elseif ($action === 'save_timesheet') {

            $record_id = (int)($_POST['record_id'] ?? 0);
            $work_date = trim($_POST['work_date'] ?? '');
            $project_name = trim($_POST['project_name'] ?? '');
            $description = trim($_POST['work_description'] ?? '');
            $start_time = trim($_POST['start_time'] ?? '');
            $end_time = trim($_POST['end_time'] ?? '');

            $break_minutes = filter_var(
                $_POST['break_minutes'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $work_date_object = DateTime::createFromFormat('!Y-m-d', $work_date);

            if (
                !$work_date_object ||
                $work_date_object->format('Y-m-d') !== $work_date ||
                $work_date < $week_start ||
                $work_date > $week_end
            ) {

                $error_message = 'Select a valid work date within the displayed week.';

            } elseif (
                $project_name === '' ||
                $description === '' ||
                $start_time === '' ||
                $end_time === '' ||
                $break_minutes === false ||
                $break_minutes < 0 ||
                $break_minutes > 1440
            ) {

                $error_message = 'Please complete all required timesheet fields correctly.';

            } else {

                $start_object = DateTime::createFromFormat('!H:i', $start_time);
                $end_object = DateTime::createFromFormat('!H:i', $end_time);

                if (!$start_object || !$end_object || $end_object <= $start_object) {

                    $error_message = 'The ending time must be later than the starting time.';

                } else {

                    $total_minutes = (
                        ($end_object->getTimestamp() - $start_object->getTimestamp()) / 60
                    ) - $break_minutes;

                    if ($total_minutes <= 0) {

                        $error_message = 'Break duration cannot exceed the total working time.';

                    } else {

                        $total_hours = $total_minutes / 60;
                        $regular_hours = min($total_hours, 8);
                        $overtime_hours = max(0, $total_hours - 8);
                        $work_days = 1.0;

                        if ($record_id > 0) {

                            $check_stmt = $conn->prepare(
                                "SELECT id
                                 FROM timesheets
                                 WHERE id = ?
                                 AND employee_id = ?
                                 AND timesheet_status IN ('Draft','Returned')
                                 LIMIT 1"
                            );

                            $check_stmt->bind_param(
                                'ii',
                                $record_id,
                                $employee_id
                            );

                            $check_stmt->execute();

                            $existing_record = $check_stmt
                                ->get_result()
                                ->fetch_assoc();

                            $check_stmt->close();

                            if (!$existing_record) {

                                $error_message = 'This entry cannot be edited because it has already been submitted or approved.';

                            } else {

                                $update_stmt = $conn->prepare(
                                    "UPDATE timesheets
                                     SET work_date = ?,
                                         project_name = ?,
                                         work_description = ?,
                                         start_time = ?,
                                         end_time = ?,
                                         break_minutes = ?,
                                         regular_hours = ?,
                                         overtime_hours = ?,
                                         work_days = ?,
                                         timesheet_status = 'Draft',
                                         submitted_at = NULL,
                                         date_updated = NOW()
                                     WHERE id = ?
                                     AND employee_id = ?
                                     AND timesheet_status IN ('Draft','Returned')"
                                );

                                if (!$update_stmt) {

                                    $error_message = 'Unable to prepare the timesheet update.';

                                } else {

                                    $update_stmt->bind_param(
                                        'sssssidddii',
                                        $work_date,
                                        $project_name,
                                        $description,
                                        $start_time,
                                        $end_time,
                                        $break_minutes,
                                        $regular_hours,
                                        $overtime_hours,
                                        $work_days,
                                        $record_id,
                                        $employee_id
                                    );

                                    if ($update_stmt->execute()) {

                                        $success_message = 'Your timesheet entry has been updated and saved as a draft.';

                                        try {
                                            log_activity(
                                                $conn,
                                                'TIMESHEET_UPDATED',
                                                "Employee updated timesheet entry ID {$record_id} for {$work_date}.",
                                                $employee_id
                                            );
                                        } catch (Throwable $log_error) {
                                            error_log($log_error->getMessage());
                                        }

                                    } else {

                                        $error_message = 'Unable to update your timesheet entry.';
                                    }

                                    $update_stmt->close();
                                }
                            }

                        } else {

                            $insert_stmt = $conn->prepare(
                                "INSERT INTO timesheets (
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
                                    entered_by
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft', ?)"
                            );

                            if (!$insert_stmt) {

                                $error_message = 'Unable to prepare your timesheet entry.';

                            } else {

                                $insert_stmt->bind_param(
                                    'isssssidddi',
                                    $employee_id,
                                    $work_date,
                                    $project_name,
                                    $description,
                                    $start_time,
                                    $end_time,
                                    $break_minutes,
                                    $regular_hours,
                                    $overtime_hours,
                                    $work_days,
                                    $user_id
                                );

                                if ($insert_stmt->execute()) {

                                    $success_message = 'Your daily timesheet has been saved successfully.';

                                    $new_timesheet_id = (int)$insert_stmt->insert_id;

                                    try {
                                        log_activity(
                                            $conn,
                                            'TIMESHEET_CREATED',
                                            "Employee created timesheet entry ID {$new_timesheet_id} for {$work_date}.",
                                            $employee_id
                                        );
                                    } catch (Throwable $log_error) {
                                        error_log($log_error->getMessage());
                                    }

                                } else {

                                    $error_message = 'Unable to save your timesheet entry.';
                                }

                                $insert_stmt->close();
                            }
                        }
                    }
                }
            }
        }

        /*
         * SUBMIT THE ENTIRE WEEK
         */
        elseif ($action === 'submit_week') {

            $conn->begin_transaction();

            try {

                $approval_check = $conn->prepare(
                    "SELECT id, submission_status
                     FROM timesheet_approvals
                     WHERE employee_id = ?
                     AND week_start = ?
                     FOR UPDATE"
                );

                if (!$approval_check) {
                    throw new Exception('Unable to check the weekly submission.');
                }

                $approval_check->bind_param(
                    'is',
                    $employee_id,
                    $week_start
                );

                $approval_check->execute();

                $approval = $approval_check
                    ->get_result()
                    ->fetch_assoc();

                $approval_check->close();

                if (
                    $approval &&
                    in_array($approval['submission_status'], ['Submitted', 'Approved'], true)
                ) {
                    throw new Exception('This week has already been submitted or approved.');
                }

                $entry_check = $conn->prepare(
                    "SELECT
                        COUNT(*) AS total_entries,
                        COALESCE(SUM(timesheet_status IN ('Draft','Returned')), 0) AS editable_entries
                     FROM timesheets
                     WHERE employee_id = ?
                     AND work_date BETWEEN ? AND ?"
                );

                if (!$entry_check) {
                    throw new Exception('Unable to check your daily timesheets.');
                }

                $entry_check->bind_param(
                    'iss',
                    $employee_id,
                    $week_start,
                    $week_end
                );

                $entry_check->execute();

                $entry_summary = $entry_check
                    ->get_result()
                    ->fetch_assoc();

                $entry_check->close();

                if (
                    (int)$entry_summary['total_entries'] === 0 ||
                    (int)$entry_summary['editable_entries'] === 0
                ) {
                    throw new Exception('There are no draft or returned entries available for submission.');
                }

                $supervisor_stmt = $conn->prepare(
                    "SELECT COALESCE(
                        (
                            SELECT es.supervisor_user_id
                            FROM employee_supervisors es
                            WHERE es.employee_id = ?
                            LIMIT 1
                        ),
                        (
                            SELECT ds.supervisor_user_id
                            FROM department_supervisors ds
                            WHERE ds.department_id = ?
                            LIMIT 1
                        )
                    ) AS supervisor_id"
                );

                if (!$supervisor_stmt) {
                    throw new Exception('Unable to identify your assigned supervisor.');
                }

                $supervisor_stmt->bind_param(
                    'ii',
                    $employee_id,
                    $department_id
                );

                $supervisor_stmt->execute();

                $supervisor_result = $supervisor_stmt
                    ->get_result()
                    ->fetch_assoc();

                $supervisor_stmt->close();

                $supervisor_id = $supervisor_result['supervisor_id'] !== null
                    ? (int)$supervisor_result['supervisor_id']
                    : null;

                // Supervisors may submit their own timesheets without an assigned supervisor.
                // Those timesheets are reviewed by Admin.
                $is_supervisor_account = (($_SESSION['role'] ?? '') === 'supervisor');

                if ($supervisor_id === null && !$is_supervisor_account) {
                    throw new Exception('No supervisor is assigned to your employee account or department. Please contact HR.');
                }

                // For supervisor self-submissions, leave supervisor_id as null
                if ($is_supervisor_account && $supervisor_id === null) {
                    $supervisor_id = null;
                }

                if ($approval) {

                    $approval_stmt = $conn->prepare(
                        "UPDATE timesheet_approvals
                         SET week_end = ?,
                             submission_status = 'Submitted',
                             submitted_by = ?,
                             reviewed_by = NULL,
                             reviewer_notes = NULL,
                             submitted_at = NOW(),
                             reviewed_at = NULL
                         WHERE id = ?"
                    );

                    if (!$approval_stmt) {
                        throw new Exception('Unable to prepare weekly submission.');
                    }

                    $approval_id = (int)$approval['id'];

                    $approval_stmt->bind_param(
                        'sii',
                        $week_end,
                        $user_id,
                        $approval_id
                    );

                } else {

                    $approval_stmt = $conn->prepare(
                        "INSERT INTO timesheet_approvals (
                            employee_id,
                            week_start,
                            week_end,
                            submission_status,
                            submitted_by,
                            submitted_at
                        ) VALUES (?, ?, ?, 'Submitted', ?, NOW())"
                    );

                    if (!$approval_stmt) {
                        throw new Exception('Unable to prepare weekly submission.');
                    }

                    $approval_stmt->bind_param(
                        'issi',
                        $employee_id,
                        $week_start,
                        $week_end,
                        $user_id
                    );
                }

                if (!$approval_stmt->execute()) {

                    $approval_stmt->close();

                    throw new Exception('Unable to save the weekly approval record.');
                }

                $approval_stmt->close();

                $submit_stmt = $conn->prepare(
                    "UPDATE timesheets
                     SET timesheet_status = 'Submitted',
                         supervisor_id = ?,
                         submitted_at = NOW(),
                         date_updated = NOW()
                     WHERE employee_id = ?
                     AND work_date BETWEEN ? AND ?
                     AND timesheet_status IN ('Draft','Returned')"
                );

                if (!$submit_stmt) {
                    throw new Exception('Unable to prepare daily timesheet submission.');
                }

                $submit_stmt->bind_param(
                    'iiss',
                    $supervisor_id,
                    $employee_id,
                    $week_start,
                    $week_end
                );

                if (!$submit_stmt->execute()) {

                    $submit_stmt->close();

                    throw new Exception('Unable to submit your daily timesheet entries.');
                }

                $submit_stmt->close();

                $conn->commit();

                $success_message = $is_supervisor_account
                    ? 'Your weekly timesheet has been submitted successfully. It will be reviewed by Admin.'
                    : 'Your weekly timesheet has been submitted successfully for supervisor approval.';

                try {
                    log_activity(
                        $conn,
                        'TIMESHEET_SUBMITTED',
                        "Employee submitted weekly timesheet for {$week_start} to {$week_end}.",
                        $employee_id
                    );
                } catch (Throwable $log_error) {
                    error_log($log_error->getMessage());
                }

            } catch (Throwable $exception) {

                $conn->rollback();

                $error_message = $exception->getMessage();
            }
        }
    }
}

/* Load today's attendance */
$today = date('Y-m-d');

$today_attendance_stmt = $conn->prepare(
    "SELECT id, attendance_date, status, clock_in, clock_out
     FROM attendance
     WHERE employee_id = ?
     AND attendance_date = ?
     LIMIT 1"
);

$today_attendance_stmt->bind_param(
    'is',
    $employee_id,
    $today
);

$today_attendance_stmt->execute();

$today_attendance = $today_attendance_stmt
    ->get_result()
    ->fetch_assoc();

$today_attendance_stmt->close();

$has_clocked_in = $today_attendance &&
    !empty($today_attendance['clock_in']);

$has_clocked_out = $today_attendance &&
    !empty($today_attendance['clock_out']);

/* Attendance summary */
$attendance_stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total_records,
        COALESCE(SUM(status = 'Present'), 0) AS present_days,
        COALESCE(SUM(status = 'Absent'), 0) AS absent_days,
        COALESCE(SUM(status = 'Late'), 0) AS late_days,
        COALESCE(SUM(status = 'On Leave'), 0) AS leave_days
     FROM attendance
     WHERE employee_id = ?"
);

$attendance_stmt->bind_param('i', $employee_id);
$attendance_stmt->execute();

$attendance_summary = $attendance_stmt
    ->get_result()
    ->fetch_assoc();

$attendance_stmt->close();

/* Leave summary */
$leave_stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total_leaves,
        COALESCE(SUM(status = 'Pending'), 0) AS pending_leaves,
        COALESCE(SUM(status = 'Approved'), 0) AS approved_leaves,
        COALESCE(SUM(status = 'Rejected'), 0) AS rejected_leaves,
        COALESCE(SUM(status = 'Completed'), 0) AS completed_leaves
     FROM leave_applications
     WHERE employee_id = ?"
);

$leave_stmt->bind_param('i', $employee_id);
$leave_stmt->execute();

$leave_summary = $leave_stmt
    ->get_result()
    ->fetch_assoc();

$leave_stmt->close();

/* Load selected week's timesheet entries */
$timesheet_stmt = $conn->prepare(
    "SELECT *
     FROM timesheets
     WHERE employee_id = ?
     AND work_date BETWEEN ? AND ?
     ORDER BY work_date DESC, id DESC"
);

$timesheet_stmt->bind_param(
    'iss',
    $employee_id,
    $week_start,
    $week_end
);

$timesheet_stmt->execute();

$timesheet_result = $timesheet_stmt->get_result();

$timesheets = [];
$total_regular_hours = 0;
$total_overtime_hours = 0;
$total_work_days = 0;
$editable_entries = 0;

while ($row = $timesheet_result->fetch_assoc()) {

    $timesheets[] = $row;

    $total_regular_hours += (float)$row['regular_hours'];
    $total_overtime_hours += (float)$row['overtime_hours'];
    $total_work_days += (float)$row['work_days'];

    if (in_array($row['timesheet_status'], ['Draft', 'Returned'], true)) {
        $editable_entries++;
    }
}

$timesheet_stmt->close();

/* Load weekly approval status */
$approval_stmt = $conn->prepare(
    "SELECT *
     FROM timesheet_approvals
     WHERE employee_id = ?
     AND week_start = ?
     LIMIT 1"
);

$approval_stmt->bind_param(
    'is',
    $employee_id,
    $week_start
);

$approval_stmt->execute();

$weekly_approval = $approval_stmt
    ->get_result()
    ->fetch_assoc();

$approval_stmt->close();

$approval_status = $weekly_approval['submission_status'] ?? 'Draft';

$can_submit_week = (
    count($timesheets) > 0 &&
    $editable_entries > 0 &&
    !in_array($approval_status, ['Submitted', 'Approved'], true)
);

/* Greeting */
$current_hour = (int)date('G');

$greeting = $current_hour < 12
    ? 'Good morning'
    : ($current_hour < 17 ? 'Good afternoon' : 'Good evening');

$employment_status = trim((string)$employee['employment_status']);

$password_changed = isset($_GET['password_changed'])
    && $_GET['password_changed'] === '1';

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employee Dashboard | AHSF HRIS</title>

<style>

* {
    box-sizing: border-box;
}

:root {
    --primary: #123b66;
    --primary-dark: #0b2745;
    --primary-light: #eaf2fb;
    --accent: #3478bd;
    --background: #f4f7fb;
    --text: #243449;
    --muted: #718096;
    --border: #e1e8f0;
    --white: #ffffff;
}

body {
    margin: 0;
    background: var(--background);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
    line-height: 1.5;
}

a {
    text-decoration: none;
}

.topbar {
    background: var(--primary-dark);
    color: white;
    padding: 17px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    box-shadow: 0 3px 12px #0b274526;
}

.brand h2 {
    margin: 0;
    font-size: 21px;
    letter-spacing: .4px;
}

.brand p {
    margin: 4px 0 0;
    color: #d2e2f4;
    font-size: 12px;
}

.logout {
    color: white;
    border: 1px solid #ffffffa6;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: bold;
}

.logout:hover {
    background: white;
    color: var(--primary-dark);
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: 30px auto;
}

.welcome {
    background: linear-gradient(120deg, #0b2745, #164f85);
    color: white;
    padding: 32px;
    border-radius: 14px;
    box-shadow: 0 8px 24px #123b6626;
}

.eyebrow {
    margin: 0 0 10px;
    color: #c9def4;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: bold;
}

.welcome h1 {
    margin: 0 0 12px;
    font-size: 29px;
}

.welcome-text {
    line-height: 1.8;
    margin: 0;
    color: #e2edf9;
    font-size: 14px;
    max-width: 680px;
}

.welcome-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #ffffff38;
}

.staff-label {
    font-size: 11px;
    letter-spacing: 1px;
    color: #c9def4;
    margin-bottom: 5px;
}

.staff-number {
    font-size: 18px;
    font-weight: bold;
}

.employment-status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    background: white;
    color: var(--primary);
    font-size: 12px;
    font-weight: bold;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 30px 0 16px;
}

.section-heading h2 {
    margin: 0;
    color: var(--primary);
    font-size: 21px;
}

.section-heading p {
    margin: 5px 0 0;
    color: var(--muted);
    font-size: 13px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 11px;
    border: 1px solid var(--border);
    border-top: 3px solid var(--accent);
    box-shadow: 0 4px 14px #18345409;
}

.stat-label {
    display: block;
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 13px;
}

.stat-number {
    display: block;
    color: var(--primary);
    font-size: 31px;
    font-weight: bold;
    line-height: 1.2;
}

.stat-note {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-top: 9px;
}

/* ATTENDANCE PANEL */

.attendance-panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 14px #18345409;
    margin-top: 20px;
}

.attendance-panel h2 {
    margin: 0 0 6px;
    color: var(--primary);
    font-size: 20px;
}

.attendance-date {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 20px;
}

.attendance-status-box {
    padding: 20px;
    border-radius: 10px;
    background: #f4f8fd;
    border: 1px solid #dce8f5;
}

.attendance-status-title {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 8px;
}

.attendance-status-value {
    color: var(--primary);
    font-size: 23px;
    font-weight: bold;
}

.attendance-times {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-top: 18px;
}

.attendance-time-box {
    padding: 15px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: white;
}

.attendance-time-box span {
    display: block;
    color: var(--muted);
    font-size: 12px;
}

.attendance-time-box strong {
    display: block;
    color: var(--primary);
    font-size: 21px;
    margin-top: 6px;
}

.attendance-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.attendance-button {
    display: inline-block;
    border: none;
    border-radius: 7px;
    padding: 13px 22px;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.clock-in-button {
    background: #16834a;
}

.clock-in-button:hover {
    background: #116b3c;
}

.clock-out-button {
    background: #c07817;
}

.clock-out-button:hover {
    background: #9a5d10;
}

.attendance-button:disabled {
    background: #aab5c1;
    cursor: not-allowed;
}

.attendance-note {
    color: var(--muted);
    font-size: 12px;
    margin-top: 17px;
    line-height: 1.7;
}

/* GENERAL PANELS */

.content-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 20px;
    margin-top: 25px;
}

.panel,
.timesheet-panel {
    background: white;
    padding: 24px;
    border-radius: 12px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 14px #18345409;
    min-width: 0;
}

.panel h2 {
    margin: 0 0 7px;
    color: var(--primary);
    font-size: 19px;
}

.panel-description {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
    margin: 0 0 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f6;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    color: var(--muted);
    font-size: 13px;
    flex-shrink: 0;
}

.info-value {
    text-align: right;
    font-size: 13px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.leave-status-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 20px;
}

.leave-status-box {
    background: #f7f9fc;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 15px;
}

.leave-status-box span {
    display: block;
    font-size: 12px;
    color: var(--muted);
}

.leave-status-box strong {
    display: block;
    margin-top: 8px;
    color: var(--primary);
    font-size: 24px;
}

.leave-link {
    display: inline-block;
    color: var(--accent);
    font-weight: bold;
    font-size: 13px;
    margin-top: 20px;
}

.services {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.service-card {
    display: block;
    padding: 18px;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--text);
    background: white;
    transition: .2s;
}

.service-card:hover {
    border-color: var(--accent);
    background: #f3f8fe;
    transform: translateY(-2px);
}

.service-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 39px;
    height: 39px;
    margin-bottom: 13px;
    border-radius: 9px;
    background: var(--primary-light);
    color: var(--primary);
    font-size: 17px;
    font-weight: bold;
}

.service-card h3 {
    margin: 0 0 7px;
    color: var(--primary);
    font-size: 14px;
}

.service-card p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.message {
    padding: 14px 18px;
    margin-bottom: 18px;
    border-radius: 8px;
    font-size: 14px;
}

.success {
    background: #e8f7ee;
    color: #17663b;
    border: 1px solid #b8e6c9;
}

.error {
    background: #fff0f0;
    color: #a12626;
    border: 1px solid #f2caca;
}

/* TIMESHEET */

.timesheet-panel {
    margin-top: 30px;
}

.week-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 18px 0;
    padding: 14px;
    background: #f5f8fc;
    border-radius: 8px;
}

.week-navigation a,
.button {
    display: inline-block;
    padding: 10px 15px;
    border: 0;
    border-radius: 6px;
    background: var(--primary);
    color: white;
    font-weight: bold;
    font-size: 13px;
    cursor: pointer;
}

.week-navigation a:hover,
.button:hover {
    background: var(--primary-dark);
}

.week-label {
    font-weight: bold;
    color: var(--primary);
    font-size: 14px;
}

.timesheet-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin: 18px 0;
}

.timesheet-stat {
    background: #f5f8fc;
    border: 1px solid var(--border);
    padding: 14px;
    border-radius: 8px;
}

.timesheet-stat span {
    display: block;
    color: var(--muted);
    font-size: 12px;
}

.timesheet-stat strong {
    display: block;
    color: var(--primary);
    font-size: 22px;
    margin-top: 5px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.form-group {
    margin-bottom: 14px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 6px;
    color: var(--text);
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccd6e2;
    border-radius: 6px;
    font: 14px Arial;
}

.form-group textarea {
    min-height: 85px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: 2px solid #c6ddf5;
    border-color: var(--accent);
}

.form-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.button-secondary {
    background: #64748b;
}

.button-submit {
    background: #16834a;
}

.button-submit:hover {
    background: #116b3c;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
    margin-top: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th,
td {
    text-align: left;
    padding: 12px 10px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
}

th {
    background: #f3f7fc;
    color: var(--primary);
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    background: #edf1f5;
    color: #475569;
}

.badge-draft {
    background: #fff4d8;
    color: #8a5b00;
}

.badge-submitted {
    background: #e7f1ff;
    color: #205a99;
}

.badge-approved {
    background: #e5f7ec;
    color: #17663b;
}

.badge-returned {
    background: #fff0f0;
    color: #a12626;
}

.edit-link {
    color: #2368a5;
    font-weight: bold;
}

.feedback {
    padding: 14px;
    margin-top: 15px;
    border-radius: 7px;
    background: #fff8e8;
    border: 1px solid #f0dfb6;
    font-size: 13px;
}

.submit-week-box {
    margin-top: 20px;
    padding: 18px;
    background: #f3f8fe;
    border: 1px solid #d7e7f8;
    border-radius: 8px;
}

.submit-week-box p {
    font-size: 13px;
    color: #536579;
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 12px;
    padding: 24px 15px;
    margin-top: 15px;
    border-top: 1px solid var(--border);
    background: white;
}

@media(max-width:950px) {

    .stats-grid,
    .timesheet-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width:550px) {

    .topbar {
        padding: 16px 4%;
    }

    .container {
        width: 92%;
        margin: 20px auto;
    }

    .welcome {
        padding: 23px;
    }

    .welcome h1 {
        font-size: 23px;
    }

    .stats-grid,
    .timesheet-stats {
        gap: 11px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-number {
        font-size: 26px;
    }

    .panel,
    .timesheet-panel,
    .attendance-panel {
        padding: 17px;
    }

    .services,
    .form-grid {
        grid-template-columns: 1fr;
    }

    .info-row {
        flex-direction: column;
        gap: 6px;
    }

    .info-value {
        text-align: left;
    }

    .brand h2 {
        font-size: 18px;
    }

    .section-heading h2 {
        font-size: 19px;
    }

    .attendance-times {
        grid-template-columns: 1fr;
    }

    .attendance-actions {
        flex-direction: column;
    }

    .attendance-button {
        width: 100%;
    }
}

</style>

</head>

<body>

<header class="topbar">

    <div class="brand">
        <h2>AHSF HRIS</h2>
        <p>Albarka Health Spring Foundation</p>
    </div>

    <div style="display:flex; gap:12px; align-items:center;">
        <?php if (($_SESSION['role'] ?? '') === 'supervisor'): ?>
            <a href="supervisor_dashboard.php" class="logout" style="background:#123b8f;">Supervisor Dashboard</a>
        <?php endif; ?>
        <a href="logout.php" class="logout">Log Out</a>
    </div>

</header>

<main class="container">

    <?php if ($password_changed): ?>

        <div class="message success">
            Your password has been changed successfully.
        </div>

    <?php endif; ?>

    <?php if ($success_message): ?>

        <div class="message success" role="status">
            <?= e($success_message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error_message): ?>

        <div class="message error" role="alert">
            <?= e($error_message) ?>
        </div>

    <?php endif; ?>

    <section class="welcome">

        <p class="eyebrow">Employee Self-Service Portal</p>

        <h1>
            <?= e($greeting) ?>, <?= e($employee['full_name']) ?>!
        </h1>

        <p class="welcome-text">
            Welcome to your personal employee dashboard.
            You can access your employment information,
            mark your daily attendance, review your leave applications
            and complete your weekly timesheets directly from this page.
        </p>

        <div class="welcome-bottom">

            <div>
                <div class="staff-label">STAFF ID</div>

                <div class="staff-number">
                    <?= e($employee['staff_id'] ?: 'Not assigned') ?>
                </div>
            </div>

            <span class="employment-status">
                <?= e($employment_status ?: 'Status not provided') ?>
            </span>

        </div>

    </section>

    <!-- EMPLOYEE DAILY ATTENDANCE -->

    <div class="section-heading">

        <div>
            <h2>My Daily Attendance</h2>
            <p>Clock in when you resume work and clock out when you finish.</p>
        </div>

    </div>

    <section class="attendance-panel">

        <h2>Today's Attendance</h2>

        <div class="attendance-date">
            <?= e(date('l, d F Y')) ?>
        </div>

        <div class="attendance-status-box">

            <div class="attendance-status-title">
                ATTENDANCE STATUS
            </div>

            <div class="attendance-status-value">

                <?php if ($has_clocked_out): ?>

                    Attendance Completed

                <?php elseif ($has_clocked_in): ?>

                    Clocked In — Working

                <?php elseif ($today_attendance && in_array($today_attendance['status'], ['Absent', 'On Leave'], true)): ?>

                    <?= e($today_attendance['status']) ?>

                <?php else: ?>

                    Not Yet Clocked In

                <?php endif; ?>

            </div>

            <div class="attendance-times">

                <div class="attendance-time-box">

                    <span>Clock-In Time</span>

                    <strong>
                        <?= $has_clocked_in
                            ? e(date('h:i A', strtotime($today_attendance['clock_in'])))
                            : '--:--'
                        ?>
                    </strong>

                </div>

                <div class="attendance-time-box">

                    <span>Clock-Out Time</span>

                    <strong>
                        <?= $has_clocked_out
                            ? e(date('h:i A', strtotime($today_attendance['clock_out'])))
                            : '--:--'
                        ?>
                    </strong>

                </div>

            </div>

        </div>

        <div class="attendance-actions">

            <?php if (
    !$has_clocked_in &&
    (
        !$today_attendance ||
        in_array($today_attendance['status'], ['Present', 'Late'], true)
    )
): ?>

                <?php if ($employment_status === 'Active'): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrf_token) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="clock_in"
                        >

                        <button
                            type="submit"
                            class="attendance-button clock-in-button"
                            onclick="return confirm('Are you ready to clock in for today?');"
                        >
                            Clock In
                        </button>

                    </form>

                <?php else: ?>

                    <button class="attendance-button" disabled>
                        Clock-In Unavailable
                    </button>

                <?php endif; ?>

            <?php elseif ($has_clocked_in && !$has_clocked_out): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrf_token) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="clock_out"
                    >

                    <button
                        type="submit"
                        class="attendance-button clock-out-button"
                        onclick="return confirm('Are you sure you want to clock out?');"
                    >
                        Clock Out
                    </button>

                </form>

            <?php elseif ($has_clocked_out): ?>

                <button class="attendance-button" disabled>
                    Attendance Completed for Today
                </button>

            <?php else: ?>

                <button class="attendance-button" disabled>
                    Contact HR for Attendance Assistance
                </button>

            <?php endif; ?>

        </div>

        <p class="attendance-note">

            Your clock-in and clock-out times are automatically recorded.
            You cannot manually change your attendance status.
            If you experience any attendance problem, please contact HR.

        </p>

    </section>

    <!-- ATTENDANCE OVERVIEW -->

    <div class="section-heading">

        <div>
            <h2>Attendance Overview</h2>
            <p>A summary of your recorded attendance.</p>
        </div>

    </div>

    <section class="stats-grid">

        <div class="stat-card">

            <span class="stat-label">Total Attendance Records</span>

            <span class="stat-number">
                <?= (int)$attendance_summary['total_records'] ?>
            </span>

            <span class="stat-note">
                All recorded attendance entries
            </span>

        </div>

        <div class="stat-card">

            <span class="stat-label">Present</span>

            <span class="stat-number">
                <?= (int)$attendance_summary['present_days'] ?>
            </span>

            <span class="stat-note">
                Records marked Present
            </span>

        </div>

        <div class="stat-card">

            <span class="stat-label">Late</span>

            <span class="stat-number">
                <?= (int)$attendance_summary['late_days'] ?>
            </span>

            <span class="stat-note">
                Records marked Late
            </span>

        </div>

        <div class="stat-card">

            <span class="stat-label">Absent</span>

            <span class="stat-number">
                <?= (int)$attendance_summary['absent_days'] ?>
            </span>

            <span class="stat-note">
                Records marked Absent
            </span>

        </div>

    </section>

    <!-- EMPLOYEE TIMESHEET SECTION -->

    <section class="timesheet-panel" id="timesheets">

        <div class="section-heading" style="margin-top:0">

            <div>
                <h2>My Weekly Timesheet</h2>

                <p>
                    Record your daily activities and submit your weekly
                    work report for supervisor approval.
                </p>
            </div>

            <form method="GET" action="download_timesheet.php" style="display:flex; gap:8px; align-items:center; margin-top:8px;">
                <label style="font-size:13px; font-weight:600;">Download Monthly Excel:</label>
                <input type="month" name="month" value="<?= date('Y-m') ?>" required style="padding:6px 10px; border:1px solid #d0d7e6; border-radius:6px;">
                <button type="submit" style="background:#0a2a6b; color:white; border:none; padding:7px 14px; border-radius:6px; cursor:pointer; font-size:13px;">Download Timesheet</button>
            </form>

        </div>

        <div class="week-navigation">

            <a href="employee_dashboard.php?week=<?= e($previous_week) ?>#timesheets">
                &larr; Previous Week
            </a>

            <div class="week-label">

                <?= e(date('d M Y', strtotime($week_start))) ?>

                &ndash;

                <?= e(date('d M Y', strtotime($week_end))) ?>

            </div>

            <a href="employee_dashboard.php?week=<?= e($next_week) ?>#timesheets">
                Next Week &rarr;
            </a>

        </div>

        <div class="timesheet-stats">

            <div class="timesheet-stat">
                <span>Total Entries</span>
                <strong><?= count($timesheets) ?></strong>
            </div>

            <div class="timesheet-stat">
                <span>Regular Hours</span>
                <strong><?= number_format($total_regular_hours, 2) ?></strong>
            </div>

            <div class="timesheet-stat">
                <span>Overtime Hours</span>
                <strong><?= number_format($total_overtime_hours, 2) ?></strong>
            </div>

            <div class="timesheet-stat">
                <span>Workdays</span>
                <strong><?= number_format($total_work_days, 1) ?></strong>
            </div>

        </div>

        <h3 style="color:#123b66;font-size:16px;margin-top:25px">
            Add Daily Work Entry
        </h3>

        <p class="panel-description">
            Complete this form for each working day. You can record multiple
            work activities on the same day. Each entry is saved as a draft
            until you submit the entire week.
        </p>

        <form
            method="POST"
            action="employee_dashboard.php?week=<?= e($week_start) ?>#timesheets"
        >

            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">

            <input type="hidden" name="action" value="save_timesheet">

            <input type="hidden" name="record_id" id="record_id" value="">

            <div class="form-grid">

                <div class="form-group">

                    <label for="work_date">Work Date *</label>

                    <input
                        type="date"
                        name="work_date"
                        id="work_date"
                        min="<?= e($week_start) ?>"
                        max="<?= e($week_end) ?>"
                        value="<?= e(
                            date('Y-m-d') >= $week_start && date('Y-m-d') <= $week_end
                                ? date('Y-m-d')
                                : $week_start
                        ) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="project_name">Project Name *</label>

                    <input
                        type="text"
                        name="project_name"
                        id="project_name"
                        value="<?= e($employee['project_name']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="start_time">Start Time *</label>

                    <input
                        type="time"
                        name="start_time"
                        id="start_time"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="end_time">End Time *</label>

                    <input
                        type="time"
                        name="end_time"
                        id="end_time"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="break_minutes">Break Duration (Minutes)</label>

                    <input
                        type="number"
                        name="break_minutes"
                        id="break_minutes"
                        min="0"
                        max="1440"
                        value="0"
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="work_description">Description of Work Done *</label>

                <textarea
                    name="work_description"
                    id="work_description"
                    required
                    placeholder="Describe the activities and responsibilities you carried out..."
                ></textarea>

            </div>

            <div class="form-actions">

                <button type="submit" class="button" id="save_button">
                    Save Timesheet Draft
                </button>

                <button
                    type="button"
                    class="button button-secondary"
                    onclick="resetTimesheetForm()"
                >
                    Clear Form
                </button>

            </div>

        </form>

        <h3 style="color:#123b66;font-size:16px;margin-top:30px">
            Daily Timesheet Records
        </h3>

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
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($timesheets) > 0): ?>

                    <?php foreach ($timesheets as $entry): ?>

                        <?php $status_class = strtolower($entry['timesheet_status']); ?>

                        <tr>

                            <td>
                                <?= e(date('d M Y', strtotime($entry['work_date']))) ?>
                            </td>

                            <td><?= e($entry['project_name']) ?></td>

                            <td><?= e($entry['work_description']) ?></td>

                            <td><?= e(substr($entry['start_time'], 0, 5)) ?></td>

                            <td><?= e(substr($entry['end_time'], 0, 5)) ?></td>

                            <td>
                                <?= number_format((float)$entry['regular_hours'], 2) ?>
                            </td>

                            <td>
                                <?= number_format((float)$entry['overtime_hours'], 2) ?>
                            </td>

                            <td>

                                <span class="badge badge-<?= e($status_class) ?>">
                                    <?= e($entry['timesheet_status']) ?>
                                </span>

                            </td>

                            <td>

                                <?php if (in_array($entry['timesheet_status'], ['Draft', 'Returned'], true)): ?>

                                    <a
                                        href="#timesheets"
                                        class="edit-link"
                                        onclick='editTimesheet(<?= json_encode([
                                            'id' => $entry['id'],
                                            'date' => $entry['work_date'],
                                            'project' => $entry['project_name'],
                                            'description' => $entry['work_description'],
                                            'start' => substr($entry['start_time'], 0, 5),
                                            'end' => substr($entry['end_time'], 0, 5),
                                            'break' => $entry['break_minutes']
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>); return false;'
                                    >
                                        Edit
                                    </a>

                                <?php else: ?>

                                    <span style="color:#8995a4">Locked</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="9" style="text-align:center;padding:25px;color:#718096">

                            No timesheet entries have been recorded for this week.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($weekly_approval && !empty($weekly_approval['reviewer_notes'])): ?>

            <div class="feedback">

                <strong>Supervisor Feedback:</strong><br>

                <?= nl2br(e($weekly_approval['reviewer_notes'])) ?>

            </div>

        <?php endif; ?>

        <div class="submit-week-box">

            <strong style="color:#123b66">
                Weekly Submission Status:
            </strong>

            <span class="badge badge-<?= e(strtolower($approval_status)) ?>">
                <?= e($approval_status) ?>
            </span>

            <p>
                Review your daily entries above. Once you have completed
                your records for the week, submit the entire week for
                your supervisor's approval.
            </p>

            <?php if ($can_submit_week): ?>

                <form
                    method="POST"
                    action="employee_dashboard.php?week=<?= e($week_start) ?>#timesheets"
                    onsubmit="return confirm('Are you sure you want to submit this entire week for supervisor approval?');"
                >

                    <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">

                    <input type="hidden" name="action" value="submit_week">

                    <button type="submit" class="button button-submit">
                        Submit This Week for Approval
                    </button>

                </form>

            <?php elseif ($approval_status === 'Submitted'): ?>

                <p style="color:#205a99;font-weight:bold">
                    Your weekly timesheet has been submitted and is awaiting supervisor review.
                </p>

            <?php elseif ($approval_status === 'Approved'): ?>

                <p style="color:#17663b;font-weight:bold">
                    Your weekly timesheet has been approved.
                </p>

            <?php elseif (count($timesheets) === 0): ?>

                <p>No entries are available for submission yet.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- EMPLOYMENT AND LEAVE INFORMATION -->

    <section class="content-grid">

        <div class="panel">

            <h2>My Employment Information</h2>

            <p class="panel-description">
                Your current employment details as recorded by HR.
            </p>

            <?php

            $details = [
                'Full Name' => $employee['full_name'],
                'Staff ID' => $employee['staff_id'] ?: 'Not assigned',
                'Department' => $employee['department_name'] ?: 'Not assigned',
                'Job Title' => $employee['job_title'] ?: 'Not specified',
                'Project' => $employee['project_name'] ?: 'Not specified',
                'Email' => $employee['email'] ?: 'Not provided',
                'Phone' => $employee['phone'] ?: 'Not provided'
            ];

            ?>

            <?php foreach ($details as $label => $value): ?>

                <div class="info-row">

                    <span class="info-label">
                        <?= e($label) ?>
                    </span>

                    <span class="info-value">
                        <?= e($value) ?>
                    </span>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="panel">

            <h2>Leave Applications</h2>

            <p class="panel-description">
                Track the status of your leave requests.
            </p>

            <div class="leave-status-grid">

                <div class="leave-status-box">
                    <span>Total Applications</span>
                    <strong><?= (int)$leave_summary['total_leaves'] ?></strong>
                </div>

                <div class="leave-status-box">
                    <span>Pending</span>
                    <strong><?= (int)$leave_summary['pending_leaves'] ?></strong>
                </div>

                <div class="leave-status-box">
                    <span>Approved</span>
                    <strong><?= (int)$leave_summary['approved_leaves'] ?></strong>
                </div>

                <div class="leave-status-box">
                    <span>Rejected</span>
                    <strong><?= (int)$leave_summary['rejected_leaves'] ?></strong>
                </div>

            </div>

            <a href="employee_leave.php" class="leave-link">
                View My Leave Applications &rarr;
            </a>

        </div>

    </section>

    <!-- EMPLOYEE SERVICES -->

    <div class="section-heading">

        <div>
            <h2>Employee Services</h2>
            <p>Quick access to your employee portal features.</p>
        </div>

    </div>

    <section class="panel">

        <div class="services">

            <a href="employee_profile.php" class="service-card">

                <div class="service-icon">P</div>

                <h3>My Profile</h3>

                <p>
                    View your personal and employment information.
                </p>

            </a>

            <a href="employee_attendance.php" class="service-card">

                <div class="service-icon">A</div>

                <h3>My Attendance</h3>

                <p>
                    Review your attendance records and clock-in details.
                </p>

            </a>

            <a href="employee_leave.php" class="service-card">

                <div class="service-icon">L</div>

                <h3>Apply for Leave</h3>

                <p>
                    Submit leave requests and check their status.
                </p>

            </a>

            <a href="employee_change_password.php" class="service-card">

                <div class="service-icon">&#128274;</div>

                <h3>Change Password</h3>

                <p>
                    Update your password to keep your account secure.
                </p>

            </a>

            <a href="logout.php" class="service-card">

                <div class="service-icon">X</div>

                <h3>Log Out</h3>

                <p>
                    Securely end your employee portal session.
                </p>

            </a>

        </div>

    </section>

</main>

<footer class="footer">

    &copy; <?= date('Y') ?> Albarka Health Spring Foundation (AHSF).

    Human Resource Information System.

</footer>

<script>

function editTimesheet(entry) {

    document.getElementById('record_id').value = entry.id;
    document.getElementById('work_date').value = entry.date;
    document.getElementById('project_name').value = entry.project;
    document.getElementById('work_description').value = entry.description;
    document.getElementById('start_time').value = entry.start;
    document.getElementById('end_time').value = entry.end;
    document.getElementById('break_minutes').value = entry.break;

    document.getElementById('save_button').textContent = 'Update Timesheet Draft';

    document.getElementById('work_date').scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
}

function resetTimesheetForm() {

    document.getElementById('record_id').value = '';

    document.getElementById('work_date').value = <?= json_encode(
        date('Y-m-d') >= $week_start && date('Y-m-d') <= $week_end
            ? date('Y-m-d')
            : $week_start
    ) ?>;

    document.getElementById('project_name').value = <?= json_encode($employee['project_name'] ?? '') ?>;

    document.getElementById('work_description').value = '';

    document.getElementById('start_time').value = '';

    document.getElementById('end_time').value = '';

    document.getElementById('break_minutes').value = '0';

    document.getElementById('save_button').textContent = 'Save Timesheet Draft';
}

</script>

</body>
</html>
