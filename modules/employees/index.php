<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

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

$search = trim($_GET['search'] ?? '');
$departmentId = (int)($_GET['department_id'] ?? 0);

$departments = [];
$departmentResult = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

if ($departmentResult) {
    while ($row = $departmentResult->fetch_assoc()) {
        $departments[] = $row;
    }
}

$sql = "SELECT e.id, e.staff_id, e.full_name, e.job_title,
               e.project_name, e.email, e.phone, e.employment_status,
               d.department_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE 1=1";

$types = "";
$params = [];

if ($search !== '') {
    $sql .= " AND (e.staff_id LIKE ? OR e.full_name LIKE ?
                  OR e.job_title LIKE ? OR d.department_name LIKE ?)";
    $term = "%" . $search . "%";
    $types .= "ssss";
    array_push($params, $term, $term, $term, $term);
}

if ($departmentId > 0) {
    $sql .= " AND e.department_id = ?";
    $types .= "i";
    $params[] = $departmentId;
}

$sql .= " ORDER BY e.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    exit("Unable to load employee records: " . escape($conn->error));
}

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$employees = $result->fetch_all(MYSQLI_ASSOC);
$count = count($employees);

$totalEmployees = 0;
$countResult = $conn->query("SELECT COUNT(*) AS total FROM employees");

if ($countResult) {
    $totalEmployees = (int)$countResult->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employee Directory | AHSF HRIS</title>

<style>
:root {
    --primary: #123b8f;
    --primary-dark: #071d55;
    --secondary: #168ce0;
    --background: #f4f7fc;
    --text: #172b55;
    --muted: #64748b;
    --border: #dce5f1;
    --white: #ffffff;
    --shadow: 0 8px 28px rgba(7, 29, 85, 0.07);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: var(--background);
    color: var(--text);
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    flex-shrink: 0;
    padding: 27px 17px;
    background: linear-gradient(
        180deg,
        var(--primary-dark),
        var(--primary)
    );
    color: var(--white);
}

.brand {
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.brand-sub {
    color: #d6e6ff;
    font-size: 12px;
    line-height: 1.7;
    margin-bottom: 32px;
}

.nav-title {
    color: #a9c8fa;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1.5px;
    margin: 24px 10px 11px;
}

.nav-link {
    display: block;
    color: #eaf2ff;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 6px;
    font-size: 14px;
    transition: background 0.2s;
}

.nav-link:hover,
.nav-link.active {
    background: rgba(255, 255, 255, 0.17);
    color: #ffffff;
}

.nav-link.active {
    border-left: 3px solid #80c7ff;
}

/* MAIN CONTENT */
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
    margin-bottom: 26px;
}

h1 {
    margin: 0 0 9px;
    font-size: 28px;
    color: var(--primary-dark);
}

.subtitle {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.6;
}

/* CARDS */
.card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 23px;
    margin-bottom: 22px;
    box-shadow: var(--shadow);
}

.summary {
    display: flex;
    gap: 18px;
    align-items: center;
    border-left: 4px solid var(--secondary);
}

.summary-label {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 7px;
}

.summary-number {
    font-size: 32px;
    font-weight: 800;
    color: var(--primary);
}

/* BUTTONS */
.button {
    display: inline-block;
    border: 0;
    border-radius: 7px;
    padding: 11px 15px;
    background: var(--primary);
    color: var(--white);
    text-decoration: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
    font-family: inherit;
    transition: background 0.2s;
}

.button:hover {
    background: var(--primary-dark);
}

.secondary {
    background: #e9f0fc;
    color: var(--primary);
}

.secondary:hover {
    background: #d8e6fb;
    color: var(--primary-dark);
}

.danger {
    background: #b42332;
}

.danger:hover {
    background: #8e1724;
}

/* SEARCH */
.search-form {
    display: grid;
    grid-template-columns: minmax(180px, 2fr) minmax(160px, 1fr) auto auto;
    gap: 10px;
}

input,
select {
    width: 100%;
    min-width: 0;
    padding: 12px;
    border: 1px solid #cbd7e8;
    border-radius: 7px;
    background: #fff;
    color: var(--text);
    font-size: 14px;
    font-family: inherit;
}

input:focus,
select:focus {
    outline: 2px solid #b9d8ff;
    border-color: var(--secondary);
}

/* TABLE */
.table-wrap {
    overflow-x: auto;
    width: 100%;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th,
td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5ebf4;
    text-align: left;
    font-size: 13px;
    vertical-align: middle;
}

th {
    background: var(--primary);
    color: white;
    font-size: 12px;
    letter-spacing: 0.2px;
    white-space: nowrap;
}

tbody tr:hover {
    background: #f2f7ff;
}

tbody tr:last-child td {
    border-bottom: none;
}

.actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.actions form {
    margin: 0;
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px 5px 8px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.status::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.active {
    background: #dcfce7;
    color: #166534;
}
.active::before {
    background: #16a34a;
}

.inactive {
    background: #f1f5f9;
    color: #475569;
}
.inactive::before {
    background: #94a3b8;
}

.leave {
    background: #fef3c7;
    color: #92400e;
}
.leave::before {
    background: #eab308;
}

.other {
    background: #e8edf5;
    color: #475569;
}
.other::before {
    background: #94a3b8;
}

.record-count {
    margin-top: 0;
    margin-bottom: 18px;
    color: var(--muted);
    font-size: 14px;
}

.record-count strong {
    color: var(--primary);
}

.empty {
    text-align: center;
    padding: 35px;
    color: var(--muted);
}

/* RESPONSIVE LAYOUT */
@media (max-width: 950px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 20px;
    }

    .brand-sub {
        margin-bottom: 18px;
    }

    .nav-title {
        margin-top: 18px;
    }

    .main {
        padding: 22px;
    }

    .search-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 520px) {
    .main {
        padding: 14px;
    }

    .header {
        align-items: flex-start;
    }

    h1 {
        font-size: 23px;
    }

    .card {
        padding: 16px;
    }

    .search-form {
        grid-template-columns: 1fr;
    }

    .header > .button {
        width: 100%;
        text-align: center;
    }
}

/* PRINT */
@media print {
    .sidebar,
    .header > .button,
    .search-form,
    .actions {
        display: none !important;
    }

    body {
        background: white;
    }

    .main {
        padding: 0;
    }

    .card {
        box-shadow: none;
        border: 1px solid #ddd;
    }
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
    <a class="nav-link active" href="employees.php">Employee Directory</a>
    <a class="nav-link" href="add_employee.php">Register Employee</a>

    <div class="nav-title">ADMINISTRATION</div>
    <a class="nav-link" href="departments.php">Departments</a>
    <a class="nav-link" href="change_password.php">Change Password</a>

    <div class="nav-title">ACCOUNT</div>
    <a class="nav-link" href="logout.php">Logout</a>
</aside>

<main class="main">

    <header class="header">
        <div>
            <h1>Employee Directory</h1>
            <p class="subtitle">
                Search, filter and manage AHSF staff records.
            </p>
        </div>

        <a class="button" href="add_employee.php">
            + Register Employee
        </a>
    </header>

    <section class="card summary">
        <div>
            <div class="summary-label">Total registered employees</div>
            <div class="summary-number">
                <?= $totalEmployees ?>
            </div>
        </div>
    </section>

    <section class="card">
        <form method="GET" class="search-form">

            <input
                type="search"
                name="search"
                placeholder="Search staff ID, name or job title"
                value="<?= escape($search) ?>"
            >

            <select name="department_id">
                <option value="0">All departments</option>

                <?php foreach ($departments as $department): ?>
                    <option
                        value="<?= (int)$department['id'] ?>"
                        <?= $departmentId === (int)$department['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= escape($department['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="button" type="submit">
                Search / Filter
            </button>

            <a class="button secondary" href="employees.php">
                Clear
            </a>

        </form>
    </section>

    <section class="card">

        <p class="record-count">
            <strong><?= $count ?></strong>
            employee record(s) found
        </p>

        <div class="table-wrap">
        <table>

            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Full Name</th>
                    <th>Department</th>
                    <th>Job Title</th>
                    <th>Project</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($count > 0): ?>

                <?php foreach ($employees as $employee): ?>

                    <?php
                    $status = $employee['employment_status'];
                    $statusClass = 'other';

                    if ($status === 'Active') {
                        $statusClass = 'active';
                    } elseif ($status === 'Inactive') {
                        $statusClass = 'inactive';
                    } elseif ($status === 'On Leave') {
                        $statusClass = 'leave';
                    }
                    ?>

                    <tr>
                        <td><?= escape($employee['staff_id']) ?></td>
                        <td><?= escape($employee['full_name']) ?></td>

                        <td>
                            <?= escape(
                                $employee['department_name'] ?? 'Unassigned'
                            ) ?>
                        </td>

                        <td><?= escape($employee['job_title']) ?></td>
                        <td><?= escape($employee['project_name'] ?? '') ?></td>
                        <td><?= escape($employee['email'] ?? '') ?></td>
                        <td><?= escape($employee['phone'] ?? '') ?></td>

                        <td>
                            <span class="status <?= $statusClass ?>">
                                <?= escape($status) ?>
                            </span>
                        </td>

                        <td>
                            <div class="actions">

                                <a
                                    class="button"
                                    href="edit_employee.php?id=<?= (int)$employee['id'] ?>"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="delete_employee.php"
                                    onsubmit="return confirm('Are you sure you want to delete this employee record? This action cannot be undone.');"
                                >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$employee['id'] ?>"
                                    >

                                    <button
                                        class="button danger"
                                        type="submit"
                                    >
                                        Delete
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" class="empty">
                        No employee records found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
        </div>

    </section>

</main>
</div>
</body>
</html>

<?php
$stmt->close();
?>
