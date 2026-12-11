<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Allow only administrators and HR staff.
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'] ?? '', ['admin', 'hr'], true)
) {
    http_response_code(403);
    exit('Access denied. Only administrators and HR staff can manage contracts.');
}

$conn->set_charset('utf8mb4');

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// Register a contract.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = filter_input(
        INPUT_POST,
        'employee_id',
        FILTER_VALIDATE_INT
    );

    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $salary_input = trim($_POST['monthly_salary'] ?? '');

    $salary = null;

    if ($salary_input !== '') {
        if (!is_numeric($salary_input) || (float)$salary_input < 0) {
            $error = 'Enter a valid monthly salary.';
        } else {
            $salary = (float)$salary_input;
        }
    }

    // Validate the dates strictly.
    $start = DateTime::createFromFormat('!Y-m-d', $start_date);
    $end = DateTime::createFromFormat('!Y-m-d', $end_date);

    if (
        !$error &&
        (
            !$employee_id ||
            !$start ||
            !$end ||
            $start->format('Y-m-d') !== $start_date ||
            $end->format('Y-m-d') !== $end_date
        )
    ) {
        $error = 'Select an employee and enter valid contract dates.';
    }

    if (!$error && $end_date < $start_date) {
        $error = 'The end date cannot be earlier than the start date.';
    }

    if (!$error) {
        try {
            // Check that the employee exists.
            $check = $conn->prepare(
                "SELECT id FROM employees WHERE id = ? LIMIT 1"
            );

            if (!$check) {
                throw new Exception('Could not prepare employee query.');
            }

            $check->bind_param('i', $employee_id);
            $check->execute();
            $employee_result = $check->get_result();
            $employee_exists = $employee_result->num_rows > 0;
            $check->close();

            if (!$employee_exists) {
                $error = 'The selected employee does not exist.';
            } else {
                // Prevent duplicate contracts with identical dates.
                $duplicate = $conn->prepare(
                    "SELECT id
                     FROM employee_contracts
                     WHERE employee_id = ?
                       AND start_date = ?
                       AND end_date = ?
                     LIMIT 1"
                );

                if (!$duplicate) {
                    throw new Exception('Could not prepare duplicate check.');
                }

                $duplicate->bind_param(
                    'iss',
                    $employee_id,
                    $start_date,
                    $end_date
                );

                $duplicate->execute();
                $duplicate_result = $duplicate->get_result();
                $already_exists = $duplicate_result->num_rows > 0;
                $duplicate->close();

                if ($already_exists) {
                    $error = 'A contract with these dates already exists for this employee.';
                } else {
                    $today = date('Y-m-d');

                    if ($end_date < $today) {
                        $status = 'Expired';
                    } elseif ($start_date <= $today) {
                        $status = 'Active';
                    } else {
                        $status = 'Draft';
                    }

                    $contract_type = 'One-Year Renewable';
                    $created_by = (int)$_SESSION['user_id'];

                    $insert = $conn->prepare(
                        "INSERT INTO employee_contracts
                        (
                            employee_id,
                            contract_type,
                            start_date,
                            end_date,
                            monthly_salary,
                            contract_status,
                            created_by
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    if (!$insert) {
                        throw new Exception('Could not prepare contract insertion.');
                    }

                    $insert->bind_param(
                        'isssdsi',
                        $employee_id,
                        $contract_type,
                        $start_date,
                        $end_date,
                        $salary,
                        $status,
                        $created_by
                    );

                    if ($insert->execute()) {
                        $message = 'Contract registered successfully.';
                    } else {
                        $error = 'The contract could not be saved.';
                    }

                    $insert->close();
                }
            }
        } catch (Throwable $e) {
            error_log('AHSF contract error: ' . $e->getMessage());
            if (!$error) {
                $error = 'A database error occurred. Check your PHP error log for details.';
            }
        }
    }
}

// Load employees.
$employees = [];

$employee_query = $conn->query(
    "SELECT id, staff_id, full_name, job_title
     FROM employees
     ORDER BY full_name ASC"
);

if ($employee_query) {
    while ($row = $employee_query->fetch_assoc()) {
        $employees[] = $row;
    }
} else {
    $error = $error ?: 'Unable to load employees.';
}

// Load contracts and calculate their display status.
$contracts = [];

$sql = "
    SELECT
        c.id,
        c.start_date,
        c.end_date,
        c.monthly_salary,
        c.contract_status,
        e.staff_id,
        e.full_name,
        e.job_title,
        CASE
            WHEN c.contract_status = 'Terminated' THEN 'Terminated'
            WHEN c.end_date < CURDATE() THEN 'Expired'
            WHEN c.start_date > CURDATE() THEN 'Upcoming'
            WHEN c.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                THEN 'Expiring Soon'
            ELSE 'Active'
        END AS display_status,
        DATEDIFF(c.end_date, CURDATE()) AS days_remaining
    FROM employee_contracts c
    INNER JOIN employees e ON c.employee_id = e.id
    ORDER BY c.end_date ASC
";

$contract_query = $conn->query($sql);

if ($contract_query) {
    while ($row = $contract_query->fetch_assoc()) {
        $contracts[] = $row;
    }
} else {
    $error = $error ?: 'Unable to load contract records.';
}

// Dashboard summary.
$total_contracts = count($contracts);
$active_count = 0;
$expiring_count = 0;
$expired_count = 0;

foreach ($contracts as $contract) {
    if ($contract['display_status'] === 'Active') {
        $active_count++;
    } elseif ($contract['display_status'] === 'Expiring Soon') {
        $expiring_count++;
    } elseif ($contract['display_status'] === 'Expired') {
        $expired_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contract Management | AHSF HRIS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f6fb;
            color: #1e293b;
        }

        .topbar {
            background: #102f5e;
            color: white;
            padding: 24px 5%;
        }

        .topbar h1 {
            margin: 0 0 7px;
            font-size: 25px;
        }

        .topbar p {
            margin: 0;
            color: #dbeafe;
        }

        .container {
            max-width: 1250px;
            margin: 28px auto;
            padding: 0 18px;
        }

        .navigation {
            margin-bottom: 20px;
        }

        .navigation a {
            display: inline-block;
            margin: 0 8px 8px 0;
            padding: 10px 15px;
            background: white;
            color: #123b72;
            border: 1px solid #d7e1ef;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .navigation a:hover {
            background: #eaf2ff;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .summary-card,
        .panel {
            background: white;
            border: 1px solid #e1e8f2;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(16, 47, 94, 0.05);
        }

        .summary-card {
            padding: 20px;
        }

        .summary-card span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .summary-card strong {
            color: #123b72;
            font-size: 27px;
        }

        .panel {
            padding: 23px;
            margin-bottom: 25px;
        }

        .panel h2 {
            margin-top: 0;
            color: #123b72;
            font-size: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
            color: #334155;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        input:focus,
        select:focus {
            outline: 2px solid #bfdbfe;
            border-color: #2563eb;
        }

        .btn {
            margin-top: 20px;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            background: #174b8a;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .btn:hover {
            background: #0f3565;
        }

        .message,
        .error {
            padding: 13px 15px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .message {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th,
        td {
            text-align: left;
            padding: 13px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        th {
            background: #edf3fb;
            color: #123b72;
        }

        .badge {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .Active {
            background: #dcfce7;
            color: #166534;
        }

        .Expiring-Soon {
            background: #fef3c7;
            color: #92400e;
        }

        .Expired,
        .Terminated {
            background: #fee2e2;
            color: #991b1b;
        }

        .Upcoming {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .note {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 600px) {
            .topbar h1 {
                font-size: 21px;
            }

            .panel {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
<header class="topbar">
    <h1>AHSF | Contract Management</h1>
    <p>Albarka Health Spring Foundation — Human Resource Information System</p>
</header>

<main class="container">
    <nav class="navigation">
        <a href="dashboard.php">Main Dashboard</a>
        <a href="employee_profile.php">Employee Profile</a>
        <a href="logout.php">Logout</a>
    </nav>

    <?php if ($message): ?>
        <div class="message"><?= h($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= h($error) ?></div>
    <?php endif; ?>

    <section class="summary">
        <div class="summary-card">
            <span>Total Contracts</span>
            <strong><?= $total_contracts ?></strong>
        </div>

        <div class="summary-card">
            <span>Active Contracts</span>
            <strong><?= $active_count ?></strong>
        </div>

        <div class="summary-card">
            <span>Expiring Within 30 Days</span>
            <strong><?= $expiring_count ?></strong>
        </div>

        <div class="summary-card">
            <span>Expired Contracts</span>
            <strong><?= $expired_count ?></strong>
        </div>
    </section>

    <section class="panel">
        <h2>Register Employment Contract</h2>

        <p class="note">
            Select an employee and enter the approved contract dates.
            Contracts ending within 30 days will be flagged automatically.
        </p>

        <form method="POST" action="">
            <div class="form-grid">
                <div>
                    <label for="employee_id">Employee *</label>

                    <select name="employee_id" id="employee_id" required>
                        <option value="">-- Select Employee --</option>

                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int)$employee['id'] ?>">
                                <?= h($employee['staff_id']) ?> —
                                <?= h($employee['full_name']) ?>
                                (<?= h($employee['job_title']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="start_date">Contract Start Date *</label>
                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        required
                    >
                </div>

                <div>
                    <label for="end_date">Contract End Date *</label>
                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        required
                    >
                </div>

                <div>
                    <label for="monthly_salary">Monthly Salary (₦)</label>
                    <input
                        type="number"
                        name="monthly_salary"
                        id="monthly_salary"
                        min="0"
                        step="0.01"
                        placeholder="Optional"
                    >
                </div>
            </div>

            <button type="submit" class="btn">Save Contract</button>
        </form>
    </section>

    <section class="panel">
        <h2>Contract Records</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Staff ID</th>
                        <th>Employee</th>
                        <th>Job Title</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Days Remaining</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!$contracts): ?>
                    <tr>
                        <td colspan="7">No contracts have been registered yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($contracts as $contract): ?>
                        <?php
                        $status_class = str_replace(
                            ' ',
                            '-',
                            $contract['display_status']
                        );
                        ?>

                        <tr>
                            <td><?= h($contract['staff_id']) ?></td>
                            <td><?= h($contract['full_name']) ?></td>
                            <td><?= h($contract['job_title']) ?></td>
                            <td><?= h($contract['start_date']) ?></td>
                            <td><?= h($contract['end_date']) ?></td>

                            <td>
                                <?php if ((int)$contract['days_remaining'] < 0): ?>
                                    Expired
                                <?php else: ?>
                                    <?= (int)$contract['days_remaining'] ?> days
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge <?= h($status_class) ?>">
                                    <?= h($contract['display_status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p class="note">
            Contract status is based on the contract dates. Renewals and
            renewal-letter generation will be added in a later step.
        </p>
    </section>
</main>

<script>
    // Suggest an end date one year after the selected start date.
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');

    startInput.addEventListener('change', function () {
        if (!this.value) {
            return;
        }

        const parts = this.value.split('-').map(Number);
        const start = new Date(parts[0], parts[1] - 1, parts[2]);

        start.setFullYear(start.getFullYear() + 1);

        const year = start.getFullYear();
        const month = String(start.getMonth() + 1).padStart(2, '0');
        const day = String(start.getDate()).padStart(2, '0');

        endInput.value = `${year}-${month}-${day}`;
    });
</script>
</body>
</html>
