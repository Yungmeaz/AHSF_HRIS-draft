<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("Access denied.");
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    exit("Invalid employee ID.");
}

$departments = [];
$departmentResult = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

if ($departmentResult) {
    while ($row = $departmentResult->fetch_assoc()) {
        $departments[] = $row;
    }
}

$stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    exit("Employee record not found.");
}

$message = "";
$messageType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = trim($_POST['staff_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $department_id = (int)($_POST['department_id'] ?? 0);
    $job_title = trim($_POST['job_title'] ?? '');
    $project_name = trim($_POST['project_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['employment_status'] ?? '';

    $allowedStatuses = ['Active', 'Inactive', 'On Leave'];

    if ($staff_id === '' || $full_name === '' ||
        $department_id < 1 || $job_title === '') {
        $message = "Please complete all required fields.";
        $messageType = "error";
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $message = "Select a valid employment status.";
        $messageType = "error";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
        $messageType = "error";
    } else {
        $check = $conn->prepare("SELECT id FROM departments WHERE id = ?");
        $check->bind_param("i", $department_id);
        $check->execute();
        $departmentExists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$departmentExists) {
            $message = "The selected department does not exist.";
            $messageType = "error";
        } else {
            $update = $conn->prepare(
                "UPDATE employees
                 SET staff_id = ?, full_name = ?, department_id = ?,
                     job_title = ?, project_name = ?, email = ?,
                     phone = ?, employment_status = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "ssisssssi",
                $staff_id,
                $full_name,
                $department_id,
                $job_title,
                $project_name,
                $email,
                $phone,
                $status,
                $id
            );

            if ($update->execute()) {
                $message = "Employee record updated successfully.";
                $messageType = "success";

                $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $employee = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            } else {
                $message = ($update->errno === 1062)
                    ? "That Staff ID is already in use."
                    : "Update failed: " . $update->error;
                $messageType = "error";
            }

            $update->close();
        }
    }

    if ($messageType === "error") {
        $employee = array_merge($employee, [
            'staff_id' => $staff_id,
            'full_name' => $full_name,
            'department_id' => $department_id,
            'job_title' => $job_title,
            'project_name' => $project_name,
            'email' => $email,
            'phone' => $phone,
            'employment_status' => $status
        ]);
    }
}

$statuses = ['Active', 'Inactive', 'On Leave'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Employee | AHSF HRIS</title>
<style>
* { box-sizing: border-box; }
body { margin:0; font-family:Arial,sans-serif; background:#f4f7f5; color:#24352c; }
.layout { display:flex; min-height:100vh; }
.sidebar { width:240px; flex-shrink:0; padding:25px 17px; background:#124d35; color:white; }
.brand { font-size:22px; font-weight:bold; margin-bottom:7px; }
.brand-sub { color:#c6e2d2; font-size:12px; line-height:1.5; margin-bottom:30px; }
.nav-title { color:#b8d9c7; font-size:11px; letter-spacing:1px; margin:23px 10px 10px; }
.nav-link { display:block; color:#e8f4ed; text-decoration:none; padding:12px; border-radius:7px; margin-bottom:6px; font-size:14px; }
.nav-link:hover { background:#267653; }
.main { flex:1; min-width:0; padding:30px; }
.card { max-width:950px; background:white; margin:0 auto; padding:28px; border-radius:12px; box-shadow:0 5px 25px rgba(0,0,0,.05); }
h1 { margin-top:0; color:#176b45; }
.subtitle { color:#718076; margin-bottom:25px; }
.grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
.field { display:flex; flex-direction:column; }
label { font-weight:bold; margin-bottom:7px; }
input,select { width:100%; padding:12px; border:1px solid #ccd5ce; border-radius:6px; font-size:15px; background:white; }
.actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:25px; }
.button { border:0; border-radius:6px; padding:12px 17px; background:#176b45; color:white; text-decoration:none; font-weight:bold; cursor:pointer; }
.secondary { background:#e6ece8; color:#26382d; }
.message { padding:13px; margin-bottom:20px; border-radius:6px; }
.success { background:#dcf5e5; color:#176b45; }
.error { background:#fde5e5; color:#a32121; }
@media(max-width:750px) {
    .layout { display:block; }
    .sidebar { width:100%; }
    .main { padding:14px; }
    .card { padding:20px; }
}
@media(max-width:520px) { .grid { grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <div class="brand">AHSF HRIS</div>
    <div class="brand-sub">Albarka Health Spring Foundation<br>Human Resource Information System</div>
    <div class="nav-title">MAIN MENU</div>
    <a class="nav-link" href="dashboard.php">Dashboard</a>
    <a class="nav-link" href="employees.php">Employee Directory</a>
    <a class="nav-link" href="add_employee.php">Register Employee</a>
    <div class="nav-title">ADMINISTRATION</div>
    <a class="nav-link" href="departments.php">Departments</a>
    <a class="nav-link" href="change_password.php">Change Password</a>
    <div class="nav-title">ACCOUNT</div>
    <a class="nav-link" href="logout.php">Logout</a>
</aside>

<main class="main">
<div class="card">
    <h1>Edit Employee</h1>
    <p class="subtitle">Update staff information and personnel records.</p>

    <?php if ($message !== ''): ?>
        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
    <div class="grid">
        <div class="field">
            <label for="staff_id">Staff ID *</label>
            <input id="staff_id" name="staff_id" maxlength="30" required
                   value="<?= escape($employee['staff_id']) ?>">
        </div>
        <div class="field">
            <label for="full_name">Full Name *</label>
            <input id="full_name" name="full_name" maxlength="150" required
                   value="<?= escape($employee['full_name']) ?>">
        </div>
        <div class="field">
            <label for="department_id">Department *</label>
            <select id="department_id" name="department_id" required>
                <option value="">Select Department</option>
                <?php foreach ($departments as $department): ?>
                <option value="<?= (int)$department['id'] ?>"
                    <?= ((int)$employee['department_id'] === (int)$department['id']) ? 'selected' : '' ?>>
                    <?= escape($department['department_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="job_title">Job Title *</label>
            <input id="job_title" name="job_title" maxlength="150" required
                   value="<?= escape($employee['job_title']) ?>">
        </div>
        <div class="field">
            <label for="project_name">Project Name</label>
            <input id="project_name" name="project_name" maxlength="100"
                   value="<?= escape($employee['project_name'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" maxlength="150"
                   value="<?= escape($employee['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" maxlength="30"
                   value="<?= escape($employee['phone'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="employment_status">Employment Status</label>
            <select id="employment_status" name="employment_status" required>
                <?php foreach ($statuses as $status): ?>
                <option value="<?= escape($status) ?>"
                    <?= ($employee['employment_status'] === $status) ? 'selected' : '' ?>>
                    <?= escape($status) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="actions">
        <button class="button" type="submit">Save Changes</button>
        <a class="button secondary" href="employees.php">Cancel</a>
    </div>
    </form>
</div>
</main>
</div>
</body>
</html>
