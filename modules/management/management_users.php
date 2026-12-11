<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || $password === '') {
        $message = "All fields are required.";
        $message_type = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ?"
        );
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This username already exists.";
            $message_type = "error";
        } else {

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = 'management';
            $must_change_password = 1;

            $stmt = $conn->prepare("
                INSERT INTO users
                (username, password_hash, role, employee_id, must_change_password)
                VALUES (?, ?, ?, NULL, ?)
            ");

            $stmt->bind_param(
                "sssi",
                $username,
                $password_hash,
                $role,
                $must_change_password
            );

            if ($stmt->execute()) {
                $message = "Management account created successfully. The user must change their password at first login.";
                $message_type = "success";
            } else {
                $message = "Unable to create account: " . $stmt->error;
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}

$accounts = $conn->query("
    SELECT id, username, date_created
    FROM users
    WHERE role = 'management'
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Management Accounts | AHSF HRIS</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f7fc;
    color: #172b55;
}

.container {
    max-width: 900px;
    margin: auto;
}

.header {
    background: #123b8f;
    color: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}

input {
    width: 100%;
    padding: 12px;
    margin: 8px 0 17px;
    border: 1px solid #ccd5e5;
    border-radius: 6px;
}

button {
    background: #123b8f;
    color: white;
    border: 0;
    padding: 12px 20px;
    border-radius: 6px;
    cursor: pointer;
}

button:hover { background: #071d55; }

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e5eaf2;
    text-align: left;
}

th {
    background: #edf2fb;
}

.success {
    background: #e5f7ec;
    color: #176b45;
    padding: 12px;
    border-radius: 6px;
}

.error {
    background: #fdeaea;
    color: #a32121;
    padding: 12px;
    border-radius: 6px;
}

a { color: #123b8f; }
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <h2>AHSF HRIS</h2>
        <h3>Management Account Administration</h3>
        <p>Create and manage organisation-wide monitoring accounts.</p>
    </div>

    <p><a href="dashboard.php">← Back to Admin Dashboard</a></p>

    <div class="card">
        <h3>Create Management Account</h3>

        <?php if ($message): ?>
            <div class="<?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required
                   autocomplete="username">

            <label>Password</label>
            <input type="password" name="password" required
                   minlength="8" autocomplete="new-password">

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required
                   minlength="8" autocomplete="new-password">

            <button type="submit">Create Management Account</button>
        </form>
    </div>

    <div class="card">
        <h3>Existing Management Accounts</h3>

        <table>
            <thead>
                <tr>
                    <th>Account ID</th>
                    <th>Username</th>
                    <th>Date Created</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($accounts && $accounts->num_rows > 0): ?>
                <?php while ($account = $accounts->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$account['id'] ?></td>
                        <td><?= htmlspecialchars($account['username']) ?></td>
                        <td><?= htmlspecialchars($account['date_created']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3">No management accounts have been created.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>
</body>
</html>
