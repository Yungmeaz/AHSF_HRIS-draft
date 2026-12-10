<?php
session_start();

require_once __DIR__ . '/db.php';

// Only logged-in administrators can change their password.
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        $currentPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {
        $error = 'Please complete all fields.';

    } elseif (strlen($newPassword) < 12) {
        $error = 'Your new password must be at least 12 characters long.';

    } elseif ($newPassword !== $confirmPassword) {
        $error = 'The new passwords do not match.';

    } else {

        $stmt = $conn->prepare(
            "SELECT password_hash FROM users WHERE id = ? LIMIT 1"
        );

        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (
            !$user ||
            !password_verify($currentPassword, $user['password_hash'])
        ) {
            $error = 'Your current password is incorrect.';

        } else {

            $newPasswordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $update = $conn->prepare(
                "UPDATE users SET password_hash = ? WHERE id = ?"
            );

            $update->bind_param(
                "si",
                $newPasswordHash,
                $_SESSION['user_id']
            );

            if ($update->execute() && $update->affected_rows === 1) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Password was not changed. Please try again.';
            }

            $update->close();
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

    <link rel="stylesheet" href="assets/style.css">

    <style>
        .password-card {
            max-width: 520px;
            margin: 40px auto;
        }

        .password-card input {
            width: 100%;
            padding: 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            margin-top: 6px;
        }

        .password-card .form-group {
            margin-bottom: 18px;
        }

        .password-card label {
            font-weight: bold;
        }

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="card password-card">

        <h2>Change Administrator Password</h2>

        <p>Enter your current password and choose a new one.</p>

        <?php if ($success !== ''): ?>
            <div class="message success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="change_password.php">

            <div class="form-group">
                <label for="current_password">Current Password</label>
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
                    minlength="12"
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
                    minlength="12"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="btn">
                Change Password
            </button>

            <a href="dashboard.php" class="btn">
                Back to Dashboard
            </a>

        </form>

    </div>

</div>

</body>
</html>
