<?php
session_start();
require_once __DIR__ . '/db.php';

// Allow all authenticated system users.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role'])
) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];

// Map each role to its correct dashboard.
$dashboards = [
    'admin'      => 'dashboard.php',
    'hr'         => 'dashboard.php',
    'finance'    => 'dashboard.php',
    'supervisor' => 'supervisor_dashboard.php',
    'viewer'     => 'dashboard.php',
    'employee'   => 'employee_dashboard.php',
    'management' => 'management_dashboard.php'
];

if (!array_key_exists($role, $dashboards)) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$dashboard = $dashboards[$role];

// Retrieve the logged-in user's account.
$stmt = $conn->prepare(
    "SELECT password_hash, must_change_password
     FROM Users
     WHERE id = ? AND role = ?
     LIMIT 1"
);

if (!$stmt) {
    exit('Unable to load your account. Please try again later.');
}

$stmt->bind_param('is', $user_id, $role);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$must_change_password = (int)$user['must_change_password'] === 1;
$is_required = $must_change_password ||
    (isset($_GET['required']) && $_GET['required'] === '1');

// Ensure CSRF protection.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = '';

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Process password change.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $message = 'Invalid request. Refresh the page and try again.';
        $message_type = 'error';

    } else {

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (
            !is_string($current_password) ||
            !is_string($new_password) ||
            !is_string($confirm_password)
        ) {
            $message = 'Invalid form submission.';
            $message_type = 'error';

        } elseif (
            $current_password === '' ||
            $new_password === '' ||
            $confirm_password === ''
        ) {
            $message = 'Please complete all password fields.';
            $message_type = 'error';

        } elseif (strlen($new_password) < 8) {
            $message = 'Your new password must contain at least 8 characters.';
            $message_type = 'error';

        } elseif ($new_password !== $confirm_password) {
            $message = 'The new password and confirmation do not match.';
            $message_type = 'error';

        } elseif ($current_password === $new_password) {
            $message = 'Your new password must be different from your current password.';
            $message_type = 'error';

        } elseif (!password_verify(
            $current_password,
            $user['password_hash']
        )) {
            $message = 'Your current or temporary password is incorrect.';
            $message_type = 'error';

        } else {

            $new_hash = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            $update = $conn->prepare(
                "UPDATE Users
                 SET password_hash = ?,
                     must_change_password = 0
                 WHERE id = ? AND role = ?"
            );

            if (!$update) {
                $message = 'Unable to update your password. Please try again.';
                $message_type = 'error';

            } else {

                $update->bind_param(
                    'sis',
                    $new_hash,
                    $user_id,
                    $role
                );

                if ($update->execute()) {

                    // Confirm that the account no longer requires a password change.
                    $update->close();

                    $check = $conn->prepare(
                        "SELECT must_change_password
                         FROM Users
                         WHERE id = ? AND role = ?
                         LIMIT 1"
                    );

                    $check->bind_param('is', $user_id, $role);
                    $check->execute();

                    $updated_user = $check->get_result()->fetch_assoc();
                    $check->close();

                    if (
                        $updated_user &&
                        (int)$updated_user['must_change_password'] === 0
                    ) {
                        session_regenerate_id(true);

                        $_SESSION['csrf_token'] =
                            bin2hex(random_bytes(32));

                        header(
                            'Location: ' . $dashboard . '?password_changed=1'
                        );
                        exit;

                    } else {
                        $message = 'Your password update could not be confirmed. Please try again.';
                        $message_type = 'error';
                    }

                } else {
                    $message = 'Your password was not changed. Please try again.';
                    $message_type = 'error';
                    $update->close();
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            background: #f4f7fc;
            color: #172b55;
            font-family: Arial, Helvetica, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 480px;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 22px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #123b8f;
            text-align: center;
            font-size: 25px;
            margin-top: 0;
        }

        .intro {
            text-align: center;
            color: #65748c;
            line-height: 1.6;
        }

        .notice {
            background: #fff8df;
            border: 1px solid #efdc94;
            color: #815b00;
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0;
            line-height: 1.5;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 6px;
            line-height: 1.5;
        }

        .error {
            background: #fff0f0;
            color: #a52222;
            border: 1px solid #f0c4c4;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5ce;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus {
            outline: 2px solid #b8d2fa;
            border-color: #123b8f;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #123b8f;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #071d55;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #123b8f;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<main class="container">

    <h1>
        <?= $is_required ? 'Change Temporary Password' : 'Change Password' ?>
    </h1>

    <p class="intro">
        AHSF Human Resource Information System
    </p>

    <?php if ($is_required): ?>
        <div class="notice">
            Your account requires a password change before you can
            access your dashboard. Enter your temporary password
            and choose a new password.
        </div>
    <?php endif; ?>

    <?php if ($message !== ''): ?>
        <div class="message <?= e($message_type) ?>" role="alert">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['csrf_token']) ?>"
        >

        <div class="form-group">
            <label for="current_password">
                <?= $is_required
                    ? 'Temporary / Current Password'
                    : 'Current Password' ?>
            </label>

            <input
                type="password"
                id="current_password"
                name="current_password"
                autocomplete="current-password"
                required
            >
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>

            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit">Update Password</button>

    </form>

    <?php if (!$is_required): ?>
        <a class="back-link" href="<?= e($dashboard) ?>">
            &larr; Back to Dashboard
        </a>
    <?php endif; ?>

</main>

</body>
</html>
