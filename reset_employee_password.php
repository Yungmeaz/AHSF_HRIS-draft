<?php
session_start();
require_once __DIR__ . '/db.php';

// Only administrators can reset employee passwords.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: login.php');
    exit;
}

// Create a CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$message_type = '';
$temporary_password = '';

// Process a password reset request.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $employee_id = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $message = 'Invalid request. Refresh the page and try again.';
        $message_type = 'error';

    } elseif (!$employee_id || $employee_id < 1) {
        $message = 'Please select a valid employee.';
        $message_type = 'error';

    } else {
        // Confirm that this employee has an employee login account.
        $check = $conn->prepare(
            "SELECT u.id, u.username, e.full_name
             FROM users u
             INNER JOIN employees e ON e.id = u.employee_id
             WHERE e.id = ? AND u.role = 'employee'
             LIMIT 1"
        );

        if (!$check) {
            $message = 'Unable to process the request. Please try again.';
            $message_type = 'error';

        } else {
            $check->bind_param('i', $employee_id);
            $check->execute();
            $account = $check->get_result()->fetch_assoc();
            $check->close();

            if (!$account) {
                $message = 'No employee login account was found for the selected employee.';
                $message_type = 'error';

            } else {
                // Generate a strong temporary password.
                $temporary_password = 'Ahsf-' .
                    bin2hex(random_bytes(6)) . '!';

                $password_hash = password_hash(
                    $temporary_password,
                    PASSWORD_DEFAULT
                );

                $user_id = (int) $account['id'];

                // Store only the hash and require a password change.
                $update = $conn->prepare(
                    "UPDATE users
                     SET password_hash = ?, must_change_password = 1
                     WHERE id = ? AND role = 'employee'"
                );

                if (!$update) {
                    $message = 'Unable to reset the password. Please try again.';
                    $message_type = 'error';
                    $temporary_password = '';

                } else {
                    $update->bind_param('si', $password_hash, $user_id);

                    if ($update->execute() && $update->affected_rows === 1) {
                        $message = 'Password reset successfully for ' .
                            $account['full_name'] . '.';
                        $message_type = 'success';

                        // Rotate the form token after a successful reset.
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    } else {
                        $message = 'The password was not reset. Please try again.';
                        $message_type = 'error';
                        $temporary_password = '';
                    }

                    $update->close();
                }
            }
        }
    }
}

// Load employee accounts for the selection list.
$employees = $conn->query(
    "SELECT e.id, e.staff_id, e.full_name, u.username
     FROM employees e
     INNER JOIN users u ON u.employee_id = e.id
     WHERE u.role = 'employee'
     ORDER BY e.full_name ASC"
);

if (!$employees) {
    exit('Unable to load employee accounts. Please check your database connection.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Employee Password | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            background: #f3f7f4;
            color: #26352b;
            font-family: Arial, Helvetica, sans-serif;
        }

        .container {
            max-width: 720px;
            margin: 35px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 22px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #176b3a;
            margin-top: 0;
        }

        .intro {
            color: #657168;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 20px 0 8px;
            font-weight: bold;
        }

        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5ce;
            border-radius: 6px;
            background: #fff;
            font-size: 15px;
        }

        button, .back-link {
            display: inline-block;
            padding: 12px 18px;
            margin-top: 20px;
            border: none;
            border-radius: 6px;
            background: #176b3a;
            color: white;
            font-size: 15px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        button:hover, .back-link:hover {
            background: #10542c;
        }

        .message {
            margin: 20px 0;
            padding: 14px;
            border-radius: 6px;
            line-height: 1.6;
        }

        .success {
            color: #176b3a;
            background: #e7f7ec;
            border: 1px solid #b8e5c5;
        }

        .error {
            color: #a52222;
            background: #fff0f0;
            border: 1px solid #f0c4c4;
        }

        .temporary-password {
            display: block;
            margin-top: 10px;
            padding: 12px;
            background: #fff;
            border: 1px dashed #176b3a;
            border-radius: 5px;
            font-family: monospace;
            font-size: 17px;
            overflow-wrap: anywhere;
            user-select: all;
        }

        .warning {
            color: #815b00;
            background: #fff8df;
            border: 1px solid #efdc94;
            padding: 12px;
            margin-top: 12px;
            border-radius: 6px;
        }

        @media (max-width: 480px) {
            .container {
                padding: 20px;
                margin: 10px auto;
            }

            h1 {
                font-size: 23px;
            }
        }
    </style>
</head>
<body>
    <main class="container">
        <h1>Reset Employee Password</h1>

        <p class="intro">
            Select an employee account to generate a temporary password.
            The employee will be required to change it at their next login.
        </p>

        <?php if ($message !== ''): ?>
            <div class="message <?= e($message_type) ?>" role="status">
                <?= e($message) ?>

                <?php if ($message_type === 'success' && $temporary_password !== ''): ?>
                    <strong>Temporary password:</strong>
                    <span class="temporary-password"><?= e($temporary_password) ?></span>

                    <div class="warning">
                        Copy this password and provide it securely to the verified employee.
                        It will not be displayed again after you leave or refresh this page.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($employees->num_rows > 0): ?>
            <form method="POST" action="">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <label for="employee_id">Select Employee</label>

                <select id="employee_id" name="employee_id" required>
                    <option value="">-- Select an employee --</option>

                    <?php while ($employee = $employees->fetch_assoc()): ?>
                        <option value="<?= (int) $employee['id'] ?>">
                            <?= e($employee['full_name']) ?>
                            — <?= e($employee['staff_id']) ?>
                            (<?= e($employee['username']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <button type="submit">
                    Generate Temporary Password
                </button>
            </form>
        <?php else: ?>
            <div class="message error">
                No employee login accounts were found. Create an employee account first.
            </div>
        <?php endif; ?>

        <p>
            <a class="back-link" href="dashboard.php">
                Back to Admin Dashboard
            </a>
        </p>
    </main>
</body>
</html>
