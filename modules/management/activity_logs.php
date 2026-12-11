<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'management'], true)) {

    header("Location: login.php");
    exit;
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        a.id,
        a.action,
        a.details,
        a.ip_address,
        a.created_at,
        u.username,
        u.role,
        e.full_name,
        e.staff_id
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN employees e ON a.employee_id = e.id
";

if ($search !== '') {
    $sql .= "
        WHERE a.action LIKE ?
        OR a.details LIKE ?
        OR u.username LIKE ?
        OR e.full_name LIKE ?
        OR e.staff_id LIKE ?
    ";
}

$sql .= " ORDER BY a.created_at DESC LIMIT 500";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $term = "%{$search}%";
    $stmt->bind_param(
        "sssss",
        $term,
        $term,
        $term,
        $term,
        $term
    );
}

$stmt->execute();
$logs = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activity Monitoring | AHSF HRIS</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f7fc;
    color: #172b55;
    padding: 20px;
}

.container {
    max-width: 1200px;
    margin: auto;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    overflow-x: auto;
}

input {
    padding: 11px;
    width: 65%;
    border: 1px solid #ccd5e5;
    border-radius: 5px;
}

button {
    padding: 11px 18px;
    background: #123b8f;
    color: white;
    border: 0;
    border-radius: 5px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e5eaf2;
    text-align: left;
}

th {
    background: #edf2fb;
}

a { color: #123b8f; }
</style>
</head>

<body>

<div class="container">

    <h2>AHSF HRIS – Employee Activity Monitoring</h2>

    <p>
        <a href="<?= $_SESSION['role'] === 'admin'
            ? 'dashboard.php'
            : 'management_dashboard.php' ?>">
            ← Back to Dashboard
        </a>
    </p>

    <div class="card">

        <form method="GET">
            <input
                type="text"
                name="search"
                placeholder="Search username, employee, action or details..."
                value="<?= htmlspecialchars($search) ?>"
            >
            <button type="submit">Search</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Date and Time</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Employee</th>
                    <th>Activity</th>
                    <th>Details</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($logs && $logs->num_rows > 0): ?>

                <?php while ($row = $logs->fetch_assoc()): ?>

                    <tr>
                        <td><?= htmlspecialchars($row['created_at']) ?></td>

                        <td><?= htmlspecialchars($row['username'] ?? 'Unknown') ?></td>

                        <td><?= htmlspecialchars($row['role'] ?? 'Unknown') ?></td>

                        <td>
                            <?= htmlspecialchars($row['full_name'] ?? 'N/A') ?>
                            <?php if (!empty($row['staff_id'])): ?>
                                (<?= htmlspecialchars($row['staff_id']) ?>)
                            <?php endif; ?>
                        </td>

                        <td><?= htmlspecialchars($row['action']) ?></td>

                        <td><?= htmlspecialchars($row['details'] ?? '') ?></td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No recorded activities found.</td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

        <p>Showing a maximum of 500 recent records.</p>

    </div>

</div>

</body>
</html>
