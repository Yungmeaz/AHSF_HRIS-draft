<?php
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity_logger.php';

/*
|--------------------------------------------------------------------------
| AHSF HRIS - Employee Registration
|--------------------------------------------------------------------------
| Creates an employee record and linked login account.
| Records successful employee registration in activity_logs.
|--------------------------------------------------------------------------
*/

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Admin-only access
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("Access denied. Admin only.");
}

$message = "";
$messageType = "";
$credentials = null;
$username = "";
$departments = $conn->query(
    "SELECT id, department_name
     FROM departments
     ORDER BY department_name"
);

if (!$departments) {
    exit("Unable to load departments. Please check your database.");
}

/*
|--------------------------------------------------------------------------
| PROCESS EMPLOYEE REGISTRATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $staff_id = trim($_POST['staff_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $department_id = (int)($_POST['department_id'] ?? 0);
    $job_title = trim($_POST['job_title'] ?? '');
    $project_name = trim($_POST['project_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['employment_status'] ?? 'Active';

    $allowedStatuses = ['Active', 'Inactive', 'On Leave'];

    // Validate required fields
    if (
        $staff_id === '' ||
        $full_name === '' ||
        $department_id <= 0 ||
        $job_title === ''
    ) {

        $message = "Please complete all required fields.";
        $messageType = "error";

    } elseif (!in_array($status, $allowedStatuses, true)) {

        $message = "Invalid employment status.";
        $messageType = "error";

    } elseif (
        $email !== '' &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        /*
         * Check whether the Staff ID already exists
         * as a login username.
         */

        $checkUser = $conn->prepare(
            "SELECT id
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        if (!$checkUser) {

            $message = "Unable to check login username.";
            $messageType = "error";

        } else {

            $checkUser->bind_param("s", $staff_id);
            $checkUser->execute();

            $existingUser = $checkUser
                ->get_result()
                ->fetch_assoc();

            $checkUser->close();

            if ($existingUser) {

                $message = "This Staff ID is already used as a login username. Check the existing employee and user records before proceeding.";
                $messageType = "error";

            } else {

                /*
                 * Generate a temporary password.
                 * Only the password hash is stored.
                 */

                $temporaryPassword =
                    'Ahsf@' .
                    bin2hex(random_bytes(5)) .
                    '9';

                $passwordHash = password_hash(
                    $temporaryPassword,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {

                    $message = "Unable to generate a secure password.";
                    $messageType = "error";

                } else {

                    $conn->begin_transaction();

                    try {

                        /*
                        |--------------------------------------------------------------------------
                        | STEP 1: CREATE EMPLOYEE RECORD
                        |--------------------------------------------------------------------------
                        */

                        $stmt = $conn->prepare(
                            "INSERT INTO employees
                            (
                                staff_id,
                                full_name,
                                department_id,
                                job_title,
                                project_name,
                                email,
                                phone,
                                employment_status
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new Exception(
                                "Could not prepare employee registration."
                            );
                        }

                        $stmt->bind_param(
                            "ssisssss",
                            $staff_id,
                            $full_name,
                            $department_id,
                            $job_title,
                            $project_name,
                            $email,
                            $phone,
                            $status
                        );

                        if (!$stmt->execute()) {

                            $errorNumber = $stmt->errno;
                            $stmt->close();

                            if ($errorNumber === 1062) {
                                throw new Exception(
                                    "This Staff ID already exists. Use the existing employee record or choose another Staff ID."
                                );
                            }

                            throw new Exception(
                                "Could not save the employee record."
                            );
                        }

                        $employeeId = (int)$conn->insert_id;

                        $stmt->close();

                        /*
                        |--------------------------------------------------------------------------
                        | STEP 2: CREATE LINKED LOGIN ACCOUNT
                        |--------------------------------------------------------------------------
                        */

                        $role = 'employee';
                        $mustChangePassword = 1;

                        $userStmt = $conn->prepare(
                            "INSERT INTO users
                            (
                                username,
                                password_hash,
                                role,
                                employee_id,
                                must_change_password
                            )
                            VALUES (?, ?, ?, ?, ?)"
                        );

                        if (!$userStmt) {
                            throw new Exception(
                                "Could not prepare login account creation. Check your users table structure."
                            );
                        }

                        $userStmt->bind_param(
                            "sssii",
                            $staff_id,
                            $passwordHash,
                            $role,
                            $employeeId,
                            $mustChangePassword
                        );

                        if (!$userStmt->execute()) {

                            $userError = $userStmt->error;

                            $userStmt->close();

                            throw new Exception(
                                "Could not create the employee login account. " .
                                $userError
                            );
                        }

                        $userStmt->close();

                        /*
                        |--------------------------------------------------------------------------
                        | STEP 3: COMMIT BOTH RECORDS
                        |--------------------------------------------------------------------------
                        */

                        $conn->commit();

                        /*
                        |--------------------------------------------------------------------------
                        | STEP 4: RECORD ACTIVITY
                        |--------------------------------------------------------------------------
                        |
                        | The administrator is the actor.
                        | The newly registered employee is the subject.
                        |
                        */

                        try {

                            log_activity(
                                $conn,
                                'EMPLOYEE_REGISTERED',
                                'New employee registered. Staff ID: ' .
                                $staff_id .
                                '; Name: ' .
                                $full_name .
                                '; Job Title: ' .
                                $job_title .
                                '; Department ID: ' .
                                $department_id .
                                '; Login account created successfully.',
                                $employeeId
                            );

                        } catch (Throwable $logError) {

                            // Do not undo successful registration
                            // if activity logging encounters an error.
                            error_log(
                                'AHSF activity logging error: ' .
                                $logError->getMessage()
                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | STEP 5: DISPLAY TEMPORARY CREDENTIALS
                        |--------------------------------------------------------------------------
                        */

                        $message =
                            "Employee registered and login account created successfully.";

                        $messageType = "success";

                        $credentials = [
                            'name' => $full_name,
                            'username' => $staff_id,
                            'password' => $temporaryPassword
                        ];

                        // Clear form values after successful registration.
                        $_POST = [];

                    } catch (Throwable $e) {

                        $conn->rollback();

                        error_log(
                            "AHSF employee registration error: " .
                            $e->getMessage()
                        );

                        $message = $e instanceof Exception
                            ? $e->getMessage()
                            : "Registration failed due to a system error.";

                        $messageType = "error";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Add Employee | AHSF HRIS</title>

<style>

:root {
    --primary: #123b8f;
    --primary-dark: #071d55;
    --secondary: #168ce0;
    --background: #f4f7fc;
    --text: #172b55;
    --muted: #64748b;
    --border: #cbd7e8;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--text);
}

.container {
    max-width: 950px;
    margin: 20px auto;
    padding: 32px;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 15px 45px rgba(7, 29, 85, 0.12);
}

h1 {
    margin-top: 0;
    color: var(--primary);
}

.subtitle {
    margin-bottom: 28px;
    color: var(--muted);
    line-height: 1.6;
}

.grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.field {
    display: flex;
    flex-direction: column;
}

label {
    margin-bottom: 8px;
    font-weight: bold;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: #fff;
    color: var(--text);
    font-size: 15px;
}

input:focus,
select:focus {
    outline: 2px solid #b8d9ff;
    border-color: var(--secondary);
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 26px;
}

button,
.back {
    display: inline-block;
    padding: 12px 19px;
    border: none;
    border-radius: 7px;
    background: var(--primary);
    color: white;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: var(--primary-dark);
}

.back {
    background: #e8eef8;
    color: var(--primary-dark);
}

.message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 7px;
    line-height: 1.6;
}

.success {
    background: #e2f7e9;
    color: #14532d;
}

.error {
    background: #fde8e8;
    color: #991b1b;
}

.credentials {
    margin: 20px 0;
    padding: 20px;
    border: 1px solid #86c99b;
    border-radius: 9px;
    background: #f0fff4;
}

.credentials h2 {
    margin-top: 0;
    font-size: 20px;
    color: #14532d;
}

.credential-row {
    margin: 12px 0;
    overflow-wrap: anywhere;
}

.warning {
    color: #854d0e;
    font-size: 14px;
    line-height: 1.6;
}

@media (max-width: 600px) {

    body {
        padding: 10px;
    }

    .container {
        padding: 20px;
        margin: 10px auto;
    }

    .grid {
        grid-template-columns: 1fr;
    }

    .actions {
        flex-direction: column;
    }

    button,
    .back {
        width: 100%;
        text-align: center;
    }
}

</style>

</head>

<body>

<div class="container">

    <h1>Register New Employee</h1>

    <p class="subtitle">
        Albarka Health Spring Foundation (AHSF)<br>
        Human Resource Information System
    </p>

    <?php if ($message !== ''): ?>

        <div class="message <?= htmlspecialchars($messageType) ?>">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>

    <?php if ($credentials !== null): ?>

        <section class="credentials">

            <h2>Employee Login Credentials</h2>

            <p>
                The employee record and login account
                were created successfully.
            </p>

            <div class="credential-row">

                <strong>Employee:</strong>

                <?= htmlspecialchars($credentials['name']) ?>

            </div>

            <div class="credential-row">

                <strong>Username:</strong>

                <code>
                    <?= htmlspecialchars($credentials['username']) ?>
                </code>

            </div>

            <div class="credential-row">

                <strong>Temporary password:</strong>

                <code>
                    <?= htmlspecialchars($credentials['password']) ?>
                </code>

            </div>

            <p class="warning">

                Copy these credentials now and communicate them
                privately to the employee.

                This temporary password will not be displayed
                again after leaving or refreshing this page.

                The employee must change it at first login.

            </p>

            <button type="button" onclick="window.print()">
                Print Credentials
            </button>

        </section>

    <?php endif; ?>

    <form method="POST" action="">

        <div class="grid">

            <div class="field">

                <label for="staff_id">Staff ID *</label>

                <input
                    id="staff_id"
                    name="staff_id"
                    maxlength="30"
                    required
                    value="<?= htmlspecialchars($_POST['staff_id'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="full_name">Full Name *</label>

                <input
                    id="full_name"
                    name="full_name"
                    maxlength="150"
                    required
                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="department_id">Department *</label>

                <select
                    id="department_id"
                    name="department_id"
                    required
                >

                    <option value="">Select Department</option>

                    <?php
                    $departments->data_seek(0);

                    while ($department = $departments->fetch_assoc()):
                    ?>

                        <option
                            value="<?= (int)$department['id'] ?>"
                            <?= (
                                ($_POST['department_id'] ?? '') ==
                                $department['id']
                            ) ? 'selected' : '' ?>
                        >

                            <?= htmlspecialchars(
                                $department['department_name']
                            ) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <div class="field">

                <label for="job_title">Job Title *</label>

                <input
                    id="job_title"
                    name="job_title"
                    maxlength="150"
                    required
                    value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="project_name">Project Name</label>

                <input
                    id="project_name"
                    name="project_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($_POST['project_name'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="phone">Phone Number</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="30"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                >

            </div>

            <div class="field">

                <label for="employment_status">
                    Employment Status
                </label>

                <select
                    id="employment_status"
                    name="employment_status"
                >

                    <?php
                    $selectedStatus =
                        $_POST['employment_status'] ?? 'Active';

                    foreach (
                        ['Active', 'Inactive', 'On Leave'] as $option
                    ):
                    ?>

                        <option
                            value="<?= htmlspecialchars($option) ?>"
                            <?= $selectedStatus === $option
                                ? 'selected'
                                : '' ?>
                        >

                            <?= htmlspecialchars($option) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="actions">

            <button type="submit">
                Register Employee &amp; Create Login
            </button>

            <a href="dashboard.php" class="back">
                Back to Dashboard
            </a>

        </div>

    </form>

</div>

</body>
</html>
