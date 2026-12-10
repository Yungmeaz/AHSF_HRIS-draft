<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("Access denied. Administrator access is required.");
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = '';

/* Add a new department */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $departmentName = trim($_POST['department_name'] ?? '');

        if ($departmentName === '') {
            $message = "Please enter a department name.";
            $messageType = 'error';
        } elseif (mb_strlen($departmentName) > 100) {
            $message = "Department name cannot exceed 100 characters.";
            $messageType = 'error';
        } else {
            $check = $conn->prepare(
                "SELECT id FROM departments WHERE LOWER(department_name) = LOWER(?)"
            );
            $check->bind_param("s", $departmentName);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($exists) {
                $message = "That department already exists.";
                $messageType = 'error';
            } else {
                $insert = $conn->prepare(
                    "INSERT INTO departments (department_name) VALUES (?)"
                );
                $insert->bind_param("s", $departmentName);

                if ($insert->execute()) {
                    $message = "Department added successfully.";
                    $messageType = 'success';
                } else {
                    $message = "Unable to add department. Please try again.";
                    $messageType = 'error';
                }

                $insert->close();
            }
        }
    }

    /* Rename an existing department */
    elseif ($action === 'rename') {
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $departmentName = trim($_POST['department_name'] ?? '');

        if ($departmentId < 1 || $departmentName === '') {
            $message = "Please provide a valid department and name.";
            $messageType = 'error';
        } elseif (mb_strlen($departmentName) > 100) {
            $message = "Department name cannot exceed 100 characters.";
            $messageType = 'error';
        } else {
            $check = $conn->prepare(
                "SELECT id FROM departments
                 WHERE LOWER(department_name) = LOWER(?) AND id <> ?"
            );
            $check->bind_param("si", $departmentName, $departmentId);
            $check->execute();
            $duplicate = $check->get_result()->num_rows > 0;
            $check->close();

            if ($duplicate) {
                $message = "Another department already uses that name.";
                $messageType = 'error';
            } else {
                $update = $conn->prepare(
                    "UPDATE departments SET department_name = ? WHERE id = ?"
                );
                $update->bind_param("si", $departmentName, $departmentId);

                if ($update->execute() && $update->affected_rows >= 0) {
                    $message = "Department updated successfully.";
                    $messageType = 'success';
                } else {
                    $message = "Unable to update department.";
                    $messageType = 'error';
                }

                $update->close();
            }
        }
    }

    /* Delete a department only if no employees belong to it */
    elseif ($action === 'delete') {
        $departmentId = (int)($_POST['department_id'] ?? 0);

        if ($departmentId < 1) {
            $message = "Invalid department selected.";
            $messageType = 'error';
        } else {
            $check = $conn->prepare(
                "SELECT COUNT(*) AS total FROM employees WHERE department_id = ?"
            );
            $check->bind_param("i", $departmentId);
            $check->execute();
            $employeeCount = (int)$check->get_result()->fetch_assoc()['total'];
            $check->close();

            if ($employeeCount > 0) {
                $message = "This department has employees assigned to it. Reassign those employees before deleting the department.";
                $messageType = 'error';
            } else {
                $delete = $conn->prepare("DELETE FROM departments WHERE id = ?");
                $delete->bind_param("i", $departmentId);

                if ($delete->execute() && $delete->affected_rows === 1) {
                    $message = "Department deleted successfully.";
                    $messageType = 'success';
                } else {
                    $message = "Department could not be deleted.";
                    $messageType = 'error';
                }

                $delete->close();
            }
        }
    }
}

/* Get departments and employee counts */
$sql = "
    SELECT
        d.id,
        d.department_name,
        COUNT(e.id) AS employee_count
    FROM departments d
    LEFT JOIN employees e ON e.department_id = d.id
    GROUP BY d.id, d.department_name
    ORDER BY d.department_name
";

$result = $conn->query($sql);

if (!$result) {
    exit("Unable to load departments: " . escape($conn->error));
}

$departments = $result->fetch_all(MYSQLI_ASSOC);
$totalDepartments = count($departments);
$totalAssignedEmployees = 0;

foreach ($departments as $department) {
    $totalAssignedEmployees += (int)$department['employee_count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Department Management | AHSF HRIS</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7f5;
    color: #24352c;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 240px;
    flex-shrink: 0;
    padding: 25px 17px;
    background: #124d35;
    color: white;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 7px;
}

.brand-sub {
    color: #c6e2d2;
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 30px;
}

.nav-title {
    color: #b8d9c7;
    font-size: 11px;
    letter-spacing: 1px;
    margin: 23px 10px 10px;
}

.nav-link {
    display: block;
    color: #e8f4ed;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 6px;
    font-size: 14px;
}

.nav-link:hover,
.nav-link.active {
    background: #267653;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

h1 {
    margin: 0 0 8px;
    color: #176b45;
    font-size: 27px;
}

.subtitle {
    margin: 0;
    color: #718076;
}

.cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 23px;
}

.card {
    background: white;
    border: 1px solid #e5ebe6;
    border-radius: 11px;
    padding: 23px;
    box-shadow: 0 3px 12px rgba(0,0,0,.025);
}

.card-label {
    color: #718076;
    font-size: 13px;
    margin-bottom: 10px;
}

.card-number {
    color: #176b45;
    font-size: 30px;
    font-weight: bold;
}

.section-title {
    margin: 0 0 20px;
    color: #26382d;
    font-size: 19px;
}

.add-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

input {
    flex: 1;
    min-width: 180px;
    padding: 12px;
    border: 1px solid #ccd5ce;
    border-radius: 6px;
    font-size: 14px;
}

.button {
    display: inline-block;
    border: 0;
    border-radius: 6px;
    padding: 11px 14px;
    background: #176b45;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
}

.secondary {
    background: #e6ece8;
    color: #26382d;
}

.danger {
    background: #b83232;
}

.message {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
    line-height: 1.5;
}

.success {
    background: #dcf5e5;
    color: #176b45;
}

.error {
    background: #fde5e5;
    color: #a32121;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #e6ece7;
    text-align: left;
}

th {
    background: #176b45;
    color: white;
    font-size: 13px;
}

td {
    font-size: 14px;
}

tbody tr:hover {
    background: #f5faf6;
}

.count-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #dcf5e5;
    color: #176b45;
    font-weight: bold;
}

.rename-form {
    display: flex;
    gap: 7px;
    min-width: 250px;
}

.rename-form input {
    min-width: 130px;
    padding: 9px;
}

.row-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.footer {
    margin-top: 25px;
    text-align: center;
    color: #849087;
    font-size: 12px;
}

@media(max-width: 850px) {
    .layout { display: block; }
    .sidebar { width: 100%; }
    .main { padding: 18px; }
}

@media(max-width: 550px) {
    .cards { grid-template-columns: 1fr; }
    .add-form { flex-direction: column; }
    .add-form input { min-width: 100%; }
}
</style>
</head>

<body>
<div class="layout">

<aside class="sidebar">
    <div class="brand">AHSF HRIS</div>
    <div class="brand-sub">
        Albarka Health Spring Foundation<br>
        Human Resource Information System
    </div>

    <div class="nav-title">MAIN MENU</div>
    <a class="nav-link" href="dashboard.php">Dashboard</a>
    <a class="nav-link" href="employees.php">Employee Directory</a>
    <a class="nav-link" href="add_employee.php">Register Employee</a>

    <div class="nav-title">ADMINISTRATION</div>
    <a class="nav-link active" href="departments.php">Departments</a>
    <a class="nav-link" href="change_password.php">Change Password</a>

    <div class="nav-title">ACCOUNT</div>
    <a class="nav-link" href="logout.php">Logout</a>
</aside>

<main class="main">

    <header class="header">
        <div>
            <h1>Department Management</h1>
            <p class="subtitle">Manage AHSF departments and staff assignments.</p>
        </div>
        <a href="dashboard.php" class="button secondary">Back to Dashboard</a>
    </header>

    <?php if ($message !== ''): ?>
        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <section class="cards">
        <div class="card">
            <div class="card-label">Total Departments</div>
            <div class="card-number"><?= $totalDepartments ?></div>
        </div>

        <div class="card">
            <div class="card-label">Employees Assigned to Departments</div>
            <div class="card-number"><?= $totalAssignedEmployees ?></div>
        </div>
    </section>

    <section class="card" style="margin-bottom:23px;">
        <h2 class="section-title">Add New Department</h2>

        <form method="POST" class="add-form">
            <input type="hidden" name="action" value="add">

            <input
                type="text"
                name="department_name"
                maxlength="100"
                placeholder="Enter department name"
                required
            >

            <button type="submit" class="button">+ Add Department</button>
        </form>
    </section>

    <section class="card">
        <h2 class="section-title">Department List</h2>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Department</th>
                    <th>Employees</th>
                    <th>Rename Department</th>
                    <th>Delete</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($departments) > 0): ?>
                <?php foreach ($departments as $department): ?>
                <tr>
                    <td><?= (int)$department['id'] ?></td>

                    <td>
                        <strong><?= escape($department['department_name']) ?></strong>
                    </td>

                    <td>
                        <span class="count-badge">
                            <?= (int)$department['employee_count'] ?>
                        </span>
                    </td>

                    <td>
                        <form method="POST" class="rename-form">
                            <input type="hidden" name="action" value="rename">
                            <input type="hidden" name="department_id"
                                   value="<?= (int)$department['id'] ?>">

                            <input
                                type="text"
                                name="department_name"
                                maxlength="100"
                                value="<?= escape($department['department_name']) ?>"
                                required
                            >

                            <button class="button secondary" type="submit">
                                Save
                            </button>
                        </form>
                    </td>

                    <td>
                        <form method="POST"
                              onsubmit="return confirm('Delete this department? This is allowed only when no employees are assigned to it.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="department_id"
                                   value="<?= (int)$department['id'] ?>">

                            <button type="submit" class="button danger">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No departments have been added yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>

    <div class="footer">
        AHSF Human Resource Information System
    </div>

</main>
</div>
</body>
</html>
