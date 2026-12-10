<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
session_start();
require_once 'db.php';

// Only administrators can create employee accounts.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = '';
$message_type = '';

// Load registered employees.
$employees = $conn->query(
    "SELECT e.id, e.staff_id, e.full_name, e.email, e.employment_status
     FROM employees e
     WHERE e.employment_status = 'Active'
     ORDER BY e.full_name ASC"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$employee_id || $username === '' || $password === '') {
        $message = 'Please complete every field.';
        $message_type = 'error';
    } elseif (strlen($username) < 4) {
        $message = 'Username must contain at least 4 characters.';
        $message_type = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must contain at least 8 characters.';
        $message_type = 'error';
    } else {
        // Confirm the selected employee exists and is active.
        $employee_stmt = $conn->prepare(
            "SELECT id FROM employees
             WHERE id = ? AND employment_status = 'Active'"
        );
        $employee_stmt->bind_param("i", $employee_id);
        $employee_stmt->execute();
        $employee_result = $employee_stmt->get_result();

        if ($employee_result->num_rows !== 1) {
            $message = 'The selected employee does not exist or is not active.';
            $message_type = 'error';
        } else {
            // Check whether the username is already in use.
            $username_stmt = $conn->prepare(
                "SELECT id FROM users WHERE username = ?"
            );
            $username_stmt->bind_param("s", $username);
            $username_stmt->execute();
            $username_result = $username_stmt->get_result();

            // Check whether this employee already has an account.
            $account_stmt = $conn->prepare(
                "SELECT id FROM users WHERE employee_id = ?"
            );
            $account_stmt->bind_param("i", $employee_id);
            $account_stmt->execute();
            $account_result = $account_stmt->get_result();

            if ($username_result->num_rows > 0) {
                $message = 'That username is already in use. Choose another.';
                $message_type = 'error';
            } elseif ($account_result->num_rows > 0) {
                $message = 'This employee already has a login account.';
                $message_type = 'error';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'employee';

                $insert_stmt = $conn->prepare(
                    "INSERT INTO users (username, password_hash, role, employee_id)
                     VALUES (?, ?, ?, ?)"
                );
                $insert_stmt->bind_param(
                    "sssi",
                    $username,
                    $password_hash,
                    $role,
                    $employee_id
                );

                if ($insert_stmt->execute()) {
                    $message = 'Employee account created successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Could not create the account. Please check the details and try again.';
                    $message_type = 'error';
                }

                $insert_stmt->close();
            }

            $username_stmt->close();
            $account_stmt->close();
        }

        $employee_stmt->close();
    }
}
?><!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Employee Account | AHSF HRIS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .account-container {
            max-width: 650px;
            margin: 35px auto;
            padding: 25px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.08);
        }
        .account-container h2 {
            color: #176b45;
            margin-top: 0;
        }
        .account-container label {
            display: block;
            margin-top: 16px;
            font-weight: 600;
        }
        .account-container input,
        .account-container select {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }
        .account-container button {
            margin-top: 22px;
            padding: 12px 20px;
            background: #176b45;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .account-container button:hover {
            background: #105235;
        }
        .notice {
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }
        .success {
            background: #e5f7ec;
            color: #145c32;
        }
        .error {
            background: #fde8e8;
            color: #9b1c1c;
        }
        .back-link {
            display: inline-block;
            margin-top: 18px;
        }
    </style>
</head>
<body><div class="account-container">
    <h2>Create Employee Login Account</h2>
    <p>AHSF Human Resource Information System</p><?php if ($message !== ''): ?>
    <div class="notice <?= htmlspecialchars($message_type) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <label for="employee_id">Select Employee</label>
    <select name="employee_id" id="employee_id" required>
        <option value="">-- Choose an active employee --</option>
        <?php if ($employees): ?>
            <?php while ($employee = $employees->fetch_assoc()): ?>
                <option value="<?= (int)$employee['id'] ?>"
                    <?= (isset($_POST['employee_id']) &&
                        (int)$_POST['employee_id'] === (int)$employee['id'])
                        ? 'selected' : '' ?>>
                    <?= htmlspecialchars($employee['full_name']) ?>
                    (<?= htmlspecialchars($employee['staff_id']) ?>)
                </option>
            <?php endwhile; ?>
        <?php endif; ?>
    </select>

    <label for="username">Username</label>
    <input
        type="text"
        id="username"
        name="username"
        minlength="4"
        maxlength="50"
        autocomplete="off"
        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
        required
    >

    <label for="password">Temporary Password</label>
    <input
        type="password"
        id="password"
        name="password"
        minlength="8"
        autocomplete="new-password"
        required
    >

    <button type="submit">Create Employee Account</button>
</form>

<a class="back-link" href="dashboard.php">← Back to Admin Dashboard</a>

</div></body>
</html>
