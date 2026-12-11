<?php
session_start();

require_once __DIR__ . '/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Africa/Lagos');

/*
|--------------------------------------------------------------------------
| ACCESS CONTROL
|--------------------------------------------------------------------------
| Administrators can manage roles and assignments.
| HR can manage assignments but cannot change user roles.
*/

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin', 'hr'], true)
) {
    header('Location: login.php');
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$currentRole = $_SESSION['role'];
$isAdmin = ($currentRole === 'admin');

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function h($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function redirectMessage($message, $type = 'success')
{
    header(
        'Location: supervisor_management.php?' .
        http_build_query([
            'message' => $message,
            'type' => $type
        ])
    );
    exit;
}

/*
|--------------------------------------------------------------------------
| CSRF PROTECTION
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['supervisor_management_csrf'])) {
    $_SESSION['supervisor_management_csrf'] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['supervisor_management_csrf'];

/*
|--------------------------------------------------------------------------
| PROCESS FORM ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        redirectMessage(
            'Security verification failed. Please try again.',
            'error'
        );
    }

    $action = $_POST['action'] ?? '';

    try {

        /*
        |--------------------------------------------------------------------------
        | ACTION 1: PROMOTE OR DEMOTE STAFF
        |--------------------------------------------------------------------------
        | Administrator only.
        */

        if ($action === 'change_role') {

            if (!$isAdmin) {
                throw new RuntimeException(
                    'Only an administrator can promote or demote staff.'
                );
            }

            $userId = filter_var(
                $_POST['target_user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newRole = $_POST['new_role'] ?? '';

            if (!$userId || $userId <= 0) {
                throw new RuntimeException(
                    'Please select a valid staff account.'
                );
            }

            if (!in_array($newRole, ['employee', 'supervisor'], true)) {
                throw new RuntimeException(
                    'Invalid role selected.'
                );
            }

            if ($userId === $currentUserId) {
                throw new RuntimeException(
                    'You cannot change your own administrator role here.'
                );
            }

            $conn->begin_transaction();

            /*
             * Lock the target account while changing its role.
             */
            $stmt = $conn->prepare(
                "SELECT id, username, role, employee_id
                 FROM users
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param('i', $userId);
            $stmt->execute();

            $targetUser = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$targetUser) {
                throw new RuntimeException(
                    'The selected user account does not exist.'
                );
            }

            /*
             * Only employee accounts and supervisor accounts
             * can be changed through this form.
             */
            if (
                !in_array(
                    $targetUser['role'],
                    ['employee', 'supervisor'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Only existing employee or supervisor accounts can be changed here.'
                );
            }

            if (empty($targetUser['employee_id'])) {
                throw new RuntimeException(
                    'This account is not linked to an employee record.'
                );
            }

            /*
             * Confirm the linked employee exists.
             */
            $employeeId = (int) $targetUser['employee_id'];

            $stmt = $conn->prepare(
                "SELECT id, full_name, employment_status
                 FROM employees
                 WHERE id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param('i', $employeeId);
            $stmt->execute();

            $employee = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$employee) {
                throw new RuntimeException(
                    'The linked employee record could not be found.'
                );
            }

            if ($employee['employment_status'] === 'Inactive') {
                throw new RuntimeException(
                    'An inactive employee cannot be promoted to supervisor.'
                );
            }

            /*
             * Before demotion, ensure the supervisor has no active
             * department or individual assignments.
             *
             * This avoids leaving employees without an eligible
             * supervisor because of an unexpected role change.
             */
            if (
                $targetUser['role'] === 'supervisor' &&
                $newRole === 'employee'
            ) {

                $stmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM department_supervisors
                     WHERE supervisor_user_id = ?"
                );

                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $departmentAssignments =
                    (int) $stmt->get_result()->fetch_assoc()['total'];

                $stmt->close();

                $stmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM employee_supervisors
                     WHERE supervisor_user_id = ?"
                );

                $stmt->bind_param('i', $userId);
                $stmt->execute();

                $individualAssignments =
                    (int) $stmt->get_result()->fetch_assoc()['total'];

                $stmt->close();

                if (
                    $departmentAssignments > 0 ||
                    $individualAssignments > 0
                ) {
                    throw new RuntimeException(
                        'This supervisor still has assignments. Reassign or remove those assignments before demotion.'
                    );
                }
            }

            /*
             * Change only the role.
             * Existing username, password and employee link remain intact.
             */
            $stmt = $conn->prepare(
                "UPDATE users
                 SET role = ?
                 WHERE id = ?"
            );

            $stmt->bind_param('si', $newRole, $userId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            if ($newRole === 'supervisor') {
                redirectMessage(
                    h($employee['full_name']) .
                    ' has been promoted to supervisor successfully.'
                );
            }

            redirectMessage(
                h($employee['full_name']) .
                ' has been changed to the employee role successfully.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ACTION 2: ASSIGN A DEPARTMENT SUPERVISOR
        |--------------------------------------------------------------------------
        | Administrator and HR.
        */

        elseif ($action === 'assign_department') {

            $departmentId = filter_var(
                $_POST['department_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $supervisorUserId = filter_var(
                $_POST['supervisor_user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                !$departmentId ||
                $departmentId <= 0 ||
                !$supervisorUserId ||
                $supervisorUserId <= 0
            ) {
                throw new RuntimeException(
                    'Please select a department and supervisor.'
                );
            }

            /*
             * Confirm department exists.
             */
            $stmt = $conn->prepare(
                "SELECT id
                 FROM departments
                 WHERE id = ?"
            );

            $stmt->bind_param('i', $departmentId);
            $stmt->execute();

            $department = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$department) {
                throw new RuntimeException(
                    'The selected department does not exist.'
                );
            }

            /*
             * Confirm selected account is a valid supervisor.
             */
            $stmt = $conn->prepare(
                "SELECT id, employee_id
                 FROM users
                 WHERE id = ?
                   AND role = 'supervisor'
                   AND employee_id IS NOT NULL"
            );

            $stmt->bind_param('i', $supervisorUserId);
            $stmt->execute();

            $supervisor = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$supervisor) {
                throw new RuntimeException(
                    'Please select a valid supervisor account.'
                );
            }

            /*
             * Verify the supervisor's linked employee is active.
             */
            $linkedEmployeeId = (int) $supervisor['employee_id'];

            $stmt = $conn->prepare(
                "SELECT id
                 FROM employees
                 WHERE id = ?
                   AND employment_status <> 'Inactive'"
            );

            $stmt->bind_param('i', $linkedEmployeeId);
            $stmt->execute();

            $activeEmployee = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$activeEmployee) {
                throw new RuntimeException(
                    'The selected supervisor does not have an active employee record.'
                );
            }

            /*
             * One department has one default supervisor.
             * Update the existing assignment or create a new one.
             */
            $stmt = $conn->prepare(
                "INSERT INTO department_supervisors
                    (department_id, supervisor_user_id, assigned_by)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    supervisor_user_id = VALUES(supervisor_user_id),
                    assigned_by = VALUES(assigned_by),
                    date_assigned = CURRENT_TIMESTAMP"
            );

            $stmt->bind_param(
                'iii',
                $departmentId,
                $supervisorUserId,
                $currentUserId
            );

            $stmt->execute();
            $stmt->close();

            redirectMessage(
                'Department supervisor assignment saved successfully.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ACTION 3: ASSIGN AN INDIVIDUAL EMPLOYEE SUPERVISOR
        |--------------------------------------------------------------------------
        | Administrator and HR.
        */

        elseif ($action === 'assign_employee') {

            $employeeId = filter_var(
                $_POST['employee_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $supervisorUserId = filter_var(
                $_POST['supervisor_user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                !$employeeId ||
                $employeeId <= 0 ||
                !$supervisorUserId ||
                $supervisorUserId <= 0
            ) {
                throw new RuntimeException(
                    'Please select an employee and supervisor.'
                );
            }

            /*
             * Confirm employee exists and is active.
             */
            $stmt = $conn->prepare(
                "SELECT id, full_name
                 FROM employees
                 WHERE id = ?
                   AND employment_status <> 'Inactive'"
            );

            $stmt->bind_param('i', $employeeId);
            $stmt->execute();

            $employee = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$employee) {
                throw new RuntimeException(
                    'The selected employee does not exist or is inactive.'
                );
            }

            /*
             * Prevent assigning an employee as their own supervisor.
             */
            $stmt = $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE employee_id = ?
                   AND id = ?"
            );

            $stmt->bind_param(
                'ii',
                $employeeId,
                $supervisorUserId
            );

            $stmt->execute();
            $selfAssignment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($selfAssignment) {
                throw new RuntimeException(
                    'An employee cannot be assigned as their own supervisor.'
                );
            }

            /*
             * Validate supervisor account.
             */
            $stmt = $conn->prepare(
                "SELECT id, employee_id
                 FROM users
                 WHERE id = ?
                   AND role = 'supervisor'
                   AND employee_id IS NOT NULL"
            );

            $stmt->bind_param('i', $supervisorUserId);
            $stmt->execute();

            $supervisor = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$supervisor) {
                throw new RuntimeException(
                    'Please select a valid supervisor account.'
                );
            }

            $linkedEmployeeId = (int) $supervisor['employee_id'];

            $stmt = $conn->prepare(
                "SELECT id
                 FROM employees
                 WHERE id = ?
                   AND employment_status <> 'Inactive'"
            );

            $stmt->bind_param('i', $linkedEmployeeId);
            $stmt->execute();

            $activeSupervisorEmployee =
                $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (!$activeSupervisorEmployee) {
                throw new RuntimeException(
                    'The selected supervisor does not have an active employee record.'
                );
            }

            /*
             * One individual supervisor per employee.
             * Update an existing assignment or create a new one.
             */
            $stmt = $conn->prepare(
                "INSERT INTO employee_supervisors
                    (employee_id, supervisor_user_id, assigned_by)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    supervisor_user_id = VALUES(supervisor_user_id),
                    assigned_by = VALUES(assigned_by),
                    date_assigned = CURRENT_TIMESTAMP"
            );

            $stmt->bind_param(
                'iii',
                $employeeId,
                $supervisorUserId,
                $currentUserId
            );

            $stmt->execute();
            $stmt->close();

            redirectMessage(
                'Individual supervisor assignment saved successfully.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ACTION 4: REMOVE INDIVIDUAL ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'remove_employee_assignment') {

            $employeeId = filter_var(
                $_POST['employee_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$employeeId || $employeeId <= 0) {
                throw new RuntimeException(
                    'Invalid employee selected.'
                );
            }

            $stmt = $conn->prepare(
                "DELETE FROM employee_supervisors
                 WHERE employee_id = ?"
            );

            $stmt->bind_param('i', $employeeId);
            $stmt->execute();

            $removed = $stmt->affected_rows;

            $stmt->close();

            if ($removed === 0) {
                redirectMessage(
                    'No individual assignment was found for that employee.',
                    'error'
                );
            }

            redirectMessage(
                'Individual assignment removed. The department default will apply if one exists.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ACTION 5: REMOVE DEPARTMENT ASSIGNMENT
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'remove_department_assignment') {

            $departmentId = filter_var(
                $_POST['department_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$departmentId || $departmentId <= 0) {
                throw new RuntimeException(
                    'Invalid department selected.'
                );
            }

            $stmt = $conn->prepare(
                "DELETE FROM department_supervisors
                 WHERE department_id = ?"
            );

            $stmt->bind_param('i', $departmentId);
            $stmt->execute();

            $removed = $stmt->affected_rows;

            $stmt->close();

            if ($removed === 0) {
                redirectMessage(
                    'No department assignment was found.',
                    'error'
                );
            }

            redirectMessage(
                'Department supervisor assignment removed successfully.'
            );
        }

        else {
            throw new RuntimeException(
                'Unknown action requested.'
            );
        }

    } catch (Throwable $e) {

        try {
            if ($conn->thread_id) {
                $conn->rollback();
            }
        } catch (Throwable $ignored) {
            // No additional action is required.
        }

        if ($e instanceof RuntimeException) {
            redirectMessage($e->getMessage(), 'error');
        }

        error_log(
            'Supervisor management error: ' . $e->getMessage()
        );

        redirectMessage(
            'The operation could not be completed. Please check the database and try again.',
            'error'
        );
    }
}

/*
|--------------------------------------------------------------------------
| LOAD PAGE DATA
|--------------------------------------------------------------------------
*/

/*
 * Staff accounts and linked employee information.
 */
$staffSql = "
    SELECT
        u.id AS user_id,
        u.username,
        u.role,
        u.employee_id,
        e.staff_id,
        e.full_name,
        e.job_title,
        e.department_id,
        e.employment_status,
        d.department_name
    FROM users u
    LEFT JOIN employees e ON e.id = u.employee_id
    LEFT JOIN departments d ON d.id = e.department_id
    ORDER BY e.full_name ASC, u.username ASC
";

$staffResult = $conn->query($staffSql);

$staffList = [];

while ($row = $staffResult->fetch_assoc()) {
    $staffList[] = $row;
}

/*
 * Departments.
 */
$departments = [];

$departmentResult = $conn->query(
    "SELECT id, department_name
     FROM departments
     ORDER BY department_name ASC"
);

while ($row = $departmentResult->fetch_assoc()) {
    $departments[] = $row;
}

/*
 * Only active linked supervisor accounts can receive assignments.
 */
$supervisors = [];

$supervisorSql = "
    SELECT
        u.id AS user_id,
        u.username,
        e.full_name,
        e.staff_id,
        e.department_id,
        d.department_name
    FROM users u
    INNER JOIN employees e ON e.id = u.employee_id
    LEFT JOIN departments d ON d.id = e.department_id
    WHERE u.role = 'supervisor'
      AND e.employment_status <> 'Inactive'
    ORDER BY e.full_name ASC
";

$supervisorResult = $conn->query($supervisorSql);

while ($row = $supervisorResult->fetch_assoc()) {
    $supervisors[] = $row;
}

/*
 * Current department assignments.
 */
$departmentAssignments = [];

$departmentAssignmentSql = "
    SELECT
        ds.id,
        ds.department_id,
        ds.supervisor_user_id,
        ds.assigned_by,
        ds.date_assigned,
        d.department_name,
        e.full_name AS supervisor_name,
        u.username AS supervisor_username
    FROM department_supervisors ds
    INNER JOIN departments d
        ON d.id = ds.department_id
    INNER JOIN users u
        ON u.id = ds.supervisor_user_id
    LEFT JOIN employees e
        ON e.id = u.employee_id
    ORDER BY d.department_name ASC
";

$assignmentResult = $conn->query($departmentAssignmentSql);

while ($row = $assignmentResult->fetch_assoc()) {
    $departmentAssignments[] = $row;
}

/*
 * Current individual assignments.
 */
$individualAssignments = [];

$individualAssignmentSql = "
    SELECT
        es.id,
        es.employee_id,
        es.supervisor_user_id,
        es.assigned_by,
        es.date_assigned,
        employee.full_name AS employee_name,
        employee.staff_id,
        employee.department_id,
        d.department_name,
        supervisor.full_name AS supervisor_name,
        su.username AS supervisor_username
    FROM employee_supervisors es
    INNER JOIN employees employee
        ON employee.id = es.employee_id
    INNER JOIN users su
        ON su.id = es.supervisor_user_id
    LEFT JOIN employees supervisor
        ON supervisor.id = su.employee_id
    LEFT JOIN departments d
        ON d.id = employee.department_id
    ORDER BY employee.full_name ASC
";

$individualResult = $conn->query($individualAssignmentSql);

while ($row = $individualResult->fetch_assoc()) {
    $individualAssignments[] = $row;
}

/*
 * Department default lookup for explaining effective assignments.
 */
$departmentDefaultMap = [];

foreach ($departmentAssignments as $assignment) {
    $departmentDefaultMap[
        (int) $assignment['department_id']
    ] = $assignment;
}

/*
 * Individual assignment lookup.
 */
$individualAssignmentMap = [];

foreach ($individualAssignments as $assignment) {
    $individualAssignmentMap[
        (int) $assignment['employee_id']
    ] = $assignment;
}

$message = $_GET['message'] ?? '';
$messageType = $_GET['type'] ?? 'success';

if (!in_array($messageType, ['success', 'error'], true)) {
    $messageType = 'success';
}

/*
 * Username shown in the header.
 */
$username = h(
    $_SESSION['username'] ?? 'User'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<meta name="theme-color" content="#071d55">

<title>Supervisor Management | AHSF HRIS</title>

<style>
:root {
    --primary: #123b8f;
    --primary-dark: #071d55;
    --secondary: #168ce0;
    --white: #ffffff;
    --background: #f4f7fc;
    --text: #172b55;
    --muted: #64748b;
    --border: #cbd7e8;
    --success: #166534;
    --success-bg: #dcfce7;
    --danger: #991b1b;
    --danger-bg: #fee2e2;
    --warning: #92400e;
    --warning-bg: #fef3c7;
    --shadow: 0 8px 25px rgba(7, 29, 85, 0.06);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--background);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
}

a {
    -webkit-tap-highlight-color: transparent;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 270px;
    min-width: 270px;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
    background: var(--primary-dark);
    color: white;
}

.brand-logo {
    margin-bottom: 18px;
}

.brand-logo img {
    width: 200px;
    max-width: 100%;
    height: 110px;
    display: block;
    object-fit: contain;
    object-position: left center;
}

.brand {
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 7px;
}

.brand-subtitle {
    color: #c9d9ea;
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 25px;
}

.sidebar-divider {
    border: 0;
    height: 1px;
    background: rgba(255,255,255,.13);
}

.nav-title {
    margin: 22px 12px 12px;
    color: #a9c8eb;
    font-size: 11px;
    letter-spacing: 1.3px;
    text-transform: uppercase;
}

.nav-link {
    display: block;
    padding: 13px 14px;
    margin-bottom: 6px;
    border: 1px solid transparent;
    border-radius: 8px;
    color: #e8f1fa;
    font-size: 13px;
    line-height: 1.5;
    text-decoration: none;
}

.nav-link:hover {
    background: rgba(255,255,255,.09);
}

.nav-link.active {
    background: #244f7d;
    border-color: rgba(255,255,255,.12);
    color: white;
    font-weight: 700;
}

.nav-link.logout {
    color: #ffd6d6;
}

.sidebar-footer {
    margin-top: auto;
    padding: 25px 10px 0;
    color: #a9c8eb;
    font-size: 11px;
    line-height: 1.8;
}

/* MAIN CONTENT */

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 26px;
}

.topbar h1 {
    margin: 0 0 8px;
    color: var(--primary-dark);
    font-size: clamp(24px, 3vw, 32px);
}

.muted {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.user-pill {
    padding: 13px 17px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 10px;
    font-size: 13px;
    color: var(--muted);
}

.user-pill strong {
    color: var(--primary-dark);
}

/* PAGE INTRO */

.intro {
    padding: 27px;
    margin-bottom: 24px;
    border-radius: 13px;
    color: white;
    background: linear-gradient(
        120deg,
        #071d55,
        #123b8f 65%,
        #168ce0
    );
    box-shadow: var(--shadow);
}

.intro h2 {
    margin: 0 0 10px;
    font-size: 23px;
}

.intro p {
    margin: 0;
    max-width: 780px;
    font-size: 13px;
    line-height: 1.9;
    color: #e8f1fa;
}

/* MESSAGES */

.alert {
    margin-bottom: 20px;
    padding: 14px 17px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.7;
}

.alert.success {
    color: var(--success);
    background: var(--success-bg);
    border: 1px solid #bbf7d0;
}

.alert.error {
    color: var(--danger);
    background: var(--danger-bg);
    border: 1px solid #fecaca;
}

/* CARDS */

.card {
    padding: 23px;
    margin-bottom: 24px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.card h2 {
    margin: 0 0 8px;
    color: var(--primary-dark);
    font-size: 19px;
}

.card-description {
    margin: 0 0 20px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

/* FORMS */

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    align-items: end;
}

.form-group {
    min-width: 0;
}

label {
    display: block;
    margin-bottom: 8px;
    color: var(--text);
    font-size: 12px;
    font-weight: 700;
}

input,
select {
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    background: white;
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
}

input:focus,
select:focus {
    outline: 2px solid rgba(22,140,224,.2);
    border-color: var(--secondary);
}

button,
.button {
    display: inline-block;
    padding: 11px 15px;
    border: 0;
    border-radius: 7px;
    background: var(--primary);
    color: white;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

button:hover,
.button:hover {
    background: var(--secondary);
}

button.danger {
    background: #b91c1c;
}

button.danger:hover {
    background: #991b1b;
}

button.secondary {
    background: #475569;
}

button.secondary:hover {
    background: #334155;
}

.inline-form {
    display: inline-block;
    margin: 3px 0;
}

.form-help {
    margin-top: 7px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
}

/* TABLES */

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}

th,
td {
    padding: 13px 11px;
    border-bottom: 1px solid #e5eaf2;
    text-align: left;
    vertical-align: top;
    font-size: 12px;
    line-height: 1.6;
}

th {
    background: #f3f6fb;
    color: var(--primary-dark);
    white-space: nowrap;
}

tbody tr:hover {
    background: #fafcff;
}

td strong {
    color: var(--primary-dark);
}

.small-text {
    color: var(--muted);
    font-size: 11px;
}

/* ROLE BADGES */

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.badge.admin {
    background: #ede9fe;
    color: #5b21b6;
}

.badge.hr {
    background: #dbeafe;
    color: #1d4ed8;
}

.badge.supervisor {
    background: #dcfce7;
    color: #166534;
}

.badge.employee {
    background: #e2e8f0;
    color: #334155;
}

.badge.other {
    background: #fef3c7;
    color: #92400e;
}

.empty {
    padding: 20px;
    background: #f8fafc;
    border: 1px dashed var(--border);
    border-radius: 8px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

/* INFORMATION PANELS */

.notice {
    padding: 13px 15px;
    margin-bottom: 18px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    color: #1e40af;
    font-size: 12px;
    line-height: 1.8;
}

.action-cell {
    min-width: 200px;
}

.section-count {
    display: inline-block;
    margin-left: 7px;
    padding: 4px 8px;
    border-radius: 15px;
    background: #e8f1fa;
    color: var(--primary);
    font-size: 11px;
}

.footer {
    padding: 22px 0 5px;
    border-top: 1px solid var(--border);
    text-align: center;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .sidebar {
        width: 245px;
        min-width: 245px;
    }

    .main {
        padding: 23px;
    }

    .form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 22px 18px;
    }

    .brand-logo img {
        width: 180px;
        height: 95px;
    }

    .sidebar-footer {
        margin-top: 20px;
    }

    .main {
        padding: 20px 14px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 17px;
    }

    .intro {
        padding: 22px 18px;
    }

    .user-pill {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand-logo">
            <img
                src="assets/ahsf-logo.jpg"
                alt="Albarka Health Spring Foundation Logo"
            >
        </div>

        <div class="brand">AHSF HRIS</div>

        <div class="brand-subtitle">
            Albarka Health Spring Foundation<br>
            Human Resource Information System
        </div>

        <hr class="sidebar-divider">

        <nav aria-label="Main navigation">

            <div class="nav-title">Main Menu</div>

            <a class="nav-link" href="dashboard.php">
                Dashboard
            </a>

            <a class="nav-link" href="employees.php">
                Employee Directory
            </a>

            <a class="nav-link" href="add_employee.php">
                Register Employee
            </a>

            <a class="nav-link" href="leave.php">
                Leave Management
            </a>

            <a class="nav-link" href="employee_reports.php">
                Employee Reports
            </a>

            <a class="nav-link" href="attendance_reports.php">
                Attendance Reports
            </a>

            <a class="nav-link" href="leave_reports.php">
                Leave Reports
            </a>

            <div class="nav-title">Administration</div>

            <?php if ($isAdmin): ?>
                <a class="nav-link" href="departments.php">
                    Departments
                </a>

                <a
                    class="nav-link active"
                    href="supervisor_management.php"
                    aria-current="page"
                >
                    Supervisor Management
                </a>

                <a class="nav-link" href="reset_employee_password.php">
                    Reset Employee Password
                </a>
            <?php else: ?>
                <a
                    class="nav-link active"
                    href="supervisor_management.php"
                    aria-current="page"
                >
                    Supervisor Assignments
                </a>
            <?php endif; ?>

            <a class="nav-link" href="change_password.php">
                Change Password
            </a>

            <div class="nav-title">Account</div>

            <a class="nav-link logout" href="logout.php">
                Logout
            </a>

        </nav>

        <div class="sidebar-footer">
            AHSF HRIS<br>
            Personnel Management System
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main">

        <header class="topbar">

            <div>
                <h1>Supervisor Management</h1>

                <p class="muted">
                    Manage staff roles and supervisor assignments.
                </p>
            </div>

            <div class="user-pill">
                Logged in as <strong><?= $username ?></strong>
                &nbsp;|&nbsp;
                <?= $isAdmin ? 'Administrator' : 'HR' ?>
            </div>

        </header>

        <section class="intro">

            <h2>
                <?= $isAdmin
                    ? 'Staff & Supervisor Administration'
                    : 'Supervisor Assignment Centre'
                ?>
            </h2>

            <p>
                <?= $isAdmin
                    ? 'Promote eligible staff to supervisors and manage department-level and individual supervisor assignments.'
                    : 'Assign supervisors to departments and individual employees. Role promotion and demotion remain restricted to administrators.'
                ?>
            </p>

        </section>

        <?php if ($message !== ''): ?>

            <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>">
                <?= h($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($isAdmin): ?>

            <!-- ADMIN-ONLY ROLE MANAGEMENT -->

            <section class="card">

                <h2>Staff Role Management</h2>

                <p class="card-description">
                    Promote an existing employee to supervisor or
                    return a supervisor to the employee role.
                    Existing login credentials will be preserved.
                </p>

                <div class="notice">
                    Only the administrator can change user roles.
                    A supervisor must have a linked employee record.
                    Remove all of a supervisor's assignments before
                    demoting that account.
                </div>

                <?php
                $changeableStaff = array_filter(
                    $staffList,
                    function ($staff) {
                        return in_array(
                            $staff['role'],
                            ['employee', 'supervisor'],
                            true
                        ) && !empty($staff['employee_id']);
                    }
                );
                ?>

                <?php if (count($changeableStaff) > 0): ?>

                    <form method="POST" class="form-grid">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="change_role"
                        >

                        <div class="form-group">

                            <label for="target_user_id">
                                Select Staff Member
                            </label>

                            <select
                                id="target_user_id"
                                name="target_user_id"
                                required
                            >

                                <option value="">
                                    -- Select Employee --
                                </option>

                                <?php foreach ($changeableStaff as $staff): ?>

                                    <?php if ((int)$staff['user_id'] === $currentUserId) continue; ?>

                                    <option value="<?= (int)$staff['user_id'] ?>">

                                        <?= h($staff['full_name'] ?: $staff['username']) ?>

                                        (<?= h($staff['staff_id'] ?: 'No Staff ID') ?>)

                                        — <?= h(ucfirst($staff['role'])) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="form-group">

                            <label for="new_role">
                                New Role
                            </label>

                            <select
                                id="new_role"
                                name="new_role"
                                required
                            >
                                <option value="">
                                    -- Select Role --
                                </option>

                                <option value="supervisor">
                                    Supervisor
                                </option>

                                <option value="employee">
                                    Employee
                                </option>

                            </select>

                        </div>

                        <div class="form-group">

                            <button
                                type="submit"
                                onclick="return confirm('Apply this role change to the selected staff account?');"
                            >
                                Save Role Change
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="empty">
                        No eligible employee or supervisor accounts
                        are currently available for role changes.
                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

        <!-- DEPARTMENT SUPERVISOR ASSIGNMENT -->

        <section class="card">

            <h2>Department Supervisor Assignment</h2>

            <p class="card-description">
                Choose the default supervisor for a department.
                Individual employee assignments override this default.
            </p>

            <?php if (count($departments) > 0 && count($supervisors) > 0): ?>

                <form method="POST" class="form-grid">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="assign_department"
                    >

                    <div class="form-group">

                        <label for="department_id">
                            Department
                        </label>

                        <select
                            id="department_id"
                            name="department_id"
                            required
                        >

                            <option value="">
                                -- Select Department --
                            </option>

                            <?php foreach ($departments as $department): ?>

                                <option value="<?= (int)$department['id'] ?>">
                                    <?= h($department['department_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="department_supervisor">
                            Default Supervisor
                        </label>

                        <select
                            id="department_supervisor"
                            name="supervisor_user_id"
                            required
                        >

                            <option value="">
                                -- Select Supervisor --
                            </option>

                            <?php foreach ($supervisors as $supervisor): ?>

                                <option value="<?= (int)$supervisor['user_id'] ?>">

                                    <?= h($supervisor['full_name']) ?>

                                    (<?= h($supervisor['staff_id']) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <button type="submit">
                            Save Department Assignment
                        </button>

                    </div>

                </form>

            <?php elseif (count($departments) === 0): ?>

                <div class="empty">
                    No departments are registered yet.
                    Register departments before assigning supervisors.
                </div>

            <?php else: ?>

                <div class="empty">
                    No eligible supervisor accounts exist yet.
                    <?php if ($isAdmin): ?>
                        Use Staff Role Management above to promote
                        an eligible employee first.
                    <?php else: ?>
                        Ask the administrator to promote an employee
                        to supervisor.
                    <?php endif; ?>
                </div>

            <?php endif; ?>

        </section>

        <!-- INDIVIDUAL SUPERVISOR ASSIGNMENT -->

        <section class="card">

            <h2>Individual Employee Supervisor Assignment</h2>

            <p class="card-description">
                Assign a specific supervisor to an employee.
                This assignment takes priority over the department default.
            </p>

            <?php
            $assignableEmployees = array_filter(
                $staffList,
                function ($staff) {
                    return !empty($staff['employee_id'])
                        && $staff['role'] === 'employee'
                        && $staff['employment_status'] !== 'Inactive';
                }
            );
            ?>

            <?php if (count($assignableEmployees) > 0 && count($supervisors) > 0): ?>

                <form method="POST" class="form-grid">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="assign_employee"
                    >

                    <div class="form-group">

                        <label for="employee_id">
                            Employee
                        </label>

                        <select
                            id="employee_id"
                            name="employee_id"
                            required
                        >

                            <option value="">
                                -- Select Employee --
                            </option>

                            <?php foreach ($assignableEmployees as $staff): ?>

                                <option value="<?= (int)$staff['employee_id'] ?>">

                                    <?= h($staff['full_name']) ?>

                                    (<?= h($staff['staff_id']) ?>)

                                    — <?= h($staff['department_name'] ?: 'No Department') ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="individual_supervisor">
                            Assigned Supervisor
                        </label>

                        <select
                            id="individual_supervisor"
                            name="supervisor_user_id"
                            required
                        >

                            <option value="">
                                -- Select Supervisor --
                            </option>

                            <?php foreach ($supervisors as $supervisor): ?>

                                <option value="<?= (int)$supervisor['user_id'] ?>">

                                    <?= h($supervisor['full_name']) ?>

                                    (<?= h($supervisor['staff_id']) ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <button type="submit">
                            Save Individual Assignment
                        </button>

                    </div>

                </form>

            <?php elseif (count($supervisors) === 0): ?>

                <div class="empty">
                    No eligible supervisor accounts are available.
                    <?php if ($isAdmin): ?>
                        Promote an employee to supervisor first.
                    <?php else: ?>
                        Ask the administrator to create a supervisor account.
                    <?php endif; ?>
                </div>

            <?php else: ?>

                <div class="empty">
                    No eligible employee accounts are available for assignment.
                </div>

            <?php endif; ?>

        </section>

        <!-- CURRENT DEPARTMENT ASSIGNMENTS -->

        <section class="card">

            <h2>
                Current Department Assignments
                <span class="section-count">
                    <?= count($departmentAssignments) ?>
                </span>
            </h2>

            <p class="card-description">
                One default supervisor can be assigned to each department.
            </p>

            <?php if (count($departmentAssignments) > 0): ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Supervisor</th>
                                <th>Username</th>
                                <th>Date Assigned</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($departmentAssignments as $assignment): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= h($assignment['department_name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= h($assignment['supervisor_name'] ?: 'Unknown') ?>
                                </td>

                                <td>
                                    <?= h($assignment['supervisor_username']) ?>
                                </td>

                                <td>
                                    <?= h($assignment['date_assigned']) ?>
                                </td>

                                <td class="action-cell">

                                    <form
                                        method="POST"
                                        class="inline-form"
                                        onsubmit="return confirm('Remove the default supervisor for this department?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove_department_assignment"
                                        >

                                        <input
                                            type="hidden"
                                            name="department_id"
                                            value="<?= (int)$assignment['department_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="danger"
                                        >
                                            Remove
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty">
                    No department supervisor assignments have been created.
                </div>

            <?php endif; ?>

        </section>

        <!-- CURRENT INDIVIDUAL ASSIGNMENTS -->

        <section class="card">

            <h2>
                Current Individual Assignments
                <span class="section-count">
                    <?= count($individualAssignments) ?>
                </span>
            </h2>

            <p class="card-description">
                Individual assignments override department defaults.
            </p>

            <?php if (count($individualAssignments) > 0): ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Individual Supervisor</th>
                                <th>Date Assigned</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($individualAssignments as $assignment): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= h($assignment['employee_name']) ?>
                                    </strong>

                                    <div class="small-text">
                                        <?= h($assignment['staff_id']) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= h($assignment['department_name'] ?: 'Not assigned') ?>
                                </td>

                                <td>
                                    <?= h($assignment['supervisor_name'] ?: $assignment['supervisor_username']) ?>
                                </td>

                                <td>
                                    <?= h($assignment['date_assigned']) ?>
                                </td>

                                <td class="action-cell">

                                    <form
                                        method="POST"
                                        class="inline-form"
                                        onsubmit="return confirm('Remove this individual assignment? The department default will apply if one exists.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove_employee_assignment"
                                        >

                                        <input
                                            type="hidden"
                                            name="employee_id"
                                            value="<?= (int)$assignment['employee_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="danger"
                                        >
                                            Remove
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty">
                    No individual supervisor assignments have been created.
                </div>

            <?php endif; ?>

        </section>

        <!-- EFFECTIVE SUPERVISOR OVERVIEW -->

        <section class="card">

            <h2>Employee Supervisor Overview</h2>

            <p class="card-description">
                This shows which supervisor should be responsible for
                each employee under the current assignment rules.
            </p>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Effective Supervisor</th>
                            <th>Assignment Type</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $overviewCount = 0;

                    foreach ($staffList as $staff):

                        if (
                            empty($staff['employee_id']) ||
                            !in_array(
                                $staff['role'],
                                ['employee', 'supervisor'],
                                true
                            )
                        ) {
                            continue;
                        }

                        $overviewCount++;

                        $staffEmployeeId = (int)$staff['employee_id'];
                        $staffDepartmentId = (int)($staff['department_id'] ?? 0);

                        $individual =
                            $individualAssignmentMap[$staffEmployeeId] ?? null;

                        $departmentDefault =
                            $departmentDefaultMap[$staffDepartmentId] ?? null;

                        if ($individual) {
                            $effectiveSupervisor =
                                $individual['supervisor_name'];

                            $assignmentType = 'Individual';
                        } elseif ($departmentDefault) {
                            $effectiveSupervisor =
                                $departmentDefault['supervisor_name'];

                            $assignmentType = 'Department default';
                        } else {
                            $effectiveSupervisor = null;
                            $assignmentType = 'Unassigned';
                        }

                    ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= h($staff['full_name'] ?: $staff['username']) ?>
                                </strong>

                                <div class="small-text">
                                    <?= h($staff['staff_id'] ?: '') ?>
                                </div>
                            </td>

                            <td>
                                <?= h($staff['department_name'] ?: 'Not assigned') ?>
                            </td>

                            <td>
                                <?php if ($effectiveSupervisor): ?>

                                    <?= h($effectiveSupervisor) ?>

                                <?php else: ?>

                                    <span class="badge other">
                                        No supervisor assigned
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($assignmentType === 'Individual'): ?>

                                    <span class="badge supervisor">
                                        Individual
                                    </span>

                                <?php elseif ($assignmentType === 'Department default'): ?>

                                    <span class="badge hr">
                                        Department default
                                    </span>

                                <?php else: ?>

                                    <span class="badge other">
                                        Unassigned
                                    </span>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if ($overviewCount === 0): ?>

                        <tr>
                            <td colspan="4">
                                No linked employee accounts were found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="footer">
            &copy; <?= date('Y') ?>
            Albarka Health Spring Foundation.
            Human Resource Information System.
        </footer>

    </main>

</div>

</body>
</html>
