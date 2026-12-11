<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

/* =========================================
   AHSF HRIS - EMPLOYMENT CONTRACT GENERATOR
========================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'viewer';

$can_manage = in_array($role, ['admin', 'hr'], true);
$can_view_salary = in_array($role, ['admin', 'hr', 'finance'], true);
$is_employee = in_array($role, ['employee', 'supervisor'], true);

$message = "";
$error = "";

$employee_id = 0;

/* Get logged-in employee's record */
if ($is_employee) {
    $stmt = $conn->prepare(
        "SELECT employee_id FROM users WHERE id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $user_record = $stmt->get_result()->fetch_assoc();
    $employee_id = (int)($user_record['employee_id'] ?? 0);

    if (!$employee_id) {
        die("Your user account is not linked to an employee record. Contact HR.");
    }
}

/* =========================================
   CREATE NEW CONTRACT
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_manage) {

    $staff_employee_id = (int)($_POST['employee_id'] ?? 0);
    $contract_type = trim($_POST['contract_type'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $duration = trim($_POST['contract_duration'] ?? '');
    $benefits = trim($_POST['benefits'] ?? '');
    $terms = trim($_POST['contract_terms'] ?? '');

    $salary_input = $_POST['monthly_salary'] ?? '';
    $salary = ($salary_input === '') ? null : (float)$salary_input;

    if (
        !$staff_employee_id ||
        !$contract_type ||
        !$start_date ||
        !$end_date
    ) {
        $error = "Please complete all required fields.";

    } elseif ($end_date < $start_date) {
        $error = "The contract end date cannot be before the commencement date.";

    } elseif ($salary !== null && $salary < 0) {
        $error = "Salary cannot be negative.";

    } else {

        /* Confirm employee exists */
        $check = $conn->prepare(
            "SELECT id FROM employees WHERE id = ?"
        );
        $check->bind_param("i", $staff_employee_id);
        $check->execute();

        if (!$check->get_result()->num_rows) {
            $error = "Selected employee does not exist.";
        } else {

            $today = date('Y-m-d');

            if ($end_date < $today) {
                $status = 'Expired';
                $renewal_status = 'Expired';

            } elseif ($start_date > $today) {
                $status = 'Draft';
                $renewal_status = 'Pending';

            } else {
                $status = 'Active';
                $renewal_status = 'Pending';
            }

            $stmt = $conn->prepare("
                INSERT INTO employee_contracts
                (
                    employee_id,
                    contract_type,
                    start_date,
                    end_date,
                    monthly_salary,
                    contract_status,
                    created_by,
                    contract_duration,
                    benefits,
                    contract_terms,
                    renewal_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            /*
             Correct parameter types:
             i = employee_id
             s = contract_type
             s = start_date
             s = end_date
             d = monthly_salary
             s = contract_status
             i = created_by
             s = duration
             s = benefits
             s = terms
             s = renewal_status
            */

            $stmt->bind_param(
                "isssdsissss",
                $staff_employee_id,
                $contract_type,
                $start_date,
                $end_date,
                $salary,
                $status,
                $user_id,
                $duration,
                $benefits,
                $terms,
                $renewal_status
            );

            if ($stmt->execute()) {

                $contract_id = $conn->insert_id;

                /* Record contract creation in history */
                $details = json_encode([
                    'contract_type' => $contract_type,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'monthly_salary' => $salary,
                    'contract_status' => $status,
                    'renewal_status' => $renewal_status
                ]);

                $history = $conn->prepare("
                    INSERT INTO employee_contract_history
                    (
                        contract_id,
                        employee_id,
                        action_type,
                        new_details,
                        action_by
                    )
                    VALUES (?, ?, 'Contract Created', ?, ?)
                ");

                $history->bind_param(
                    "iisi",
                    $contract_id,
                    $staff_employee_id,
                    $details,
                    $user_id
                );

                $history->execute();

                header(
                    "Location: contract_letter.php?id=" . $contract_id
                );
                exit;

            } else {
                $error = "Contract could not be created. Please try again.";
            }
        }
    }
}

/* =========================================
   LOAD EMPLOYEES FOR HR
========================================= */

$employees = null;

if ($can_manage) {
    $employees = $conn->query("
        SELECT id, staff_id, full_name, job_title
        FROM employees
        ORDER BY full_name ASC
    ");
}

/* =========================================
   LOAD CONTRACT LIST
========================================= */

if ($is_employee) {

    $stmt = $conn->prepare("
        SELECT id, contract_type, start_date, employee_id
        FROM employee_contracts
        WHERE employee_id = ?
        ORDER BY date_created DESC
    ");

    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $contract_list = $stmt->get_result();

} else {

    $contract_list = $conn->query("
        SELECT
            c.id,
            c.contract_type,
            c.start_date,
            c.employee_id,
            e.full_name,
            e.staff_id
        FROM employee_contracts c
        JOIN employees e ON e.id = c.employee_id
        ORDER BY c.date_created DESC
    ");
}

/* =========================================
   LOAD SELECTED CONTRACT
========================================= */

$selected_id = (int)($_GET['id'] ?? 0);
$contract = null;

if ($selected_id > 0) {

    if ($is_employee) {

        $stmt = $conn->prepare("
            SELECT
                c.*,
                e.full_name,
                e.staff_id,
                e.job_title,
                d.department_name
            FROM employee_contracts c
            JOIN employees e ON e.id = c.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE c.id = ? AND c.employee_id = ?
        ");

        $stmt->bind_param("ii", $selected_id, $employee_id);

    } else {

        $stmt = $conn->prepare("
            SELECT
                c.*,
                e.full_name,
                e.staff_id,
                e.job_title,
                d.department_name
            FROM employee_contracts c
            JOIN employees e ON e.id = c.employee_id
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE c.id = ?
        ");

        $stmt->bind_param("i", $selected_id);
    }

    $stmt->execute();
    $contract = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>AHSF | Employment Contract Generator</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f2f5fa;
    font-family: Arial, sans-serif;
    color: #263348;
}

header {
    background: #102b50;
    color: white;
    padding: 22px 30px;
}

header h2 {
    margin: 0;
    color: white;
}

header p {
    margin-bottom: 0;
    color: #dce7f5;
}

.container {
    max-width: 1150px;
    margin: 25px auto;
    padding: 15px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px #0000000c;
}

h3 {
    color: #102b50;
}

label {
    display: block;
    font-weight: bold;
    margin: 12px 0 6px;
    font-size: 13px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5e1;
    border-radius: 5px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
}

button, .btn {
    background: #123c70;
    color: white;
    padding: 12px 19px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin-top: 15px;
}

button:hover, .btn:hover {
    background: #0b294e;
}

.error {
    background: #ffe4e4;
    color: #a11;
    padding: 13px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.letter {
    background: white;
    padding: 55px;
    max-width: 850px;
    margin: 25px auto;
    box-shadow: 0 2px 12px #0002;
    line-height: 1.8;
}

.letter-header {
    text-align: center;
    border-bottom: 3px solid #123c70;
    padding-bottom: 18px;
}

.letter-header img {
    width: 95px;
    height: auto;
}

.letter-header h2 {
    margin: 8px 0 3px;
    color: #102b50;
}

.letter-header p {
    font-size: 12px;
    line-height: 1.6;
}

.letter-title {
    text-align: center;
    text-decoration: underline;
    margin: 35px 0;
}

.signature-area {
    margin-top: 50px;
}

.letter-footer {
    border-top: 2px solid #123c70;
    margin-top: 45px;
    padding-top: 12px;
    text-align: center;
    font-size: 11px;
    color: #555;
}

@media print {

    body {
        background: white;
    }

    header,
    .no-print {
        display: none !important;
    }

    .letter {
        margin: 0;
        max-width: none;
        box-shadow: none;
        padding: 25px;
    }

}

</style>

</head>

<body>

<header class="no-print">

    <h2>AHSF | EMPLOYMENT CONTRACT GENERATOR</h2>

    <p>Albarka Health Spring Foundation</p>

</header>

<div class="container no-print">

<?php if ($error): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if ($can_manage): ?>

<div class="card">

    <h3>Create New Employment Contract</h3>

    <form method="POST">

        <div class="grid">

            <div>
                <label>Employee *</label>

                <select name="employee_id" required>

                    <option value="">Select Employee</option>

                    <?php while ($e = $employees->fetch_assoc()): ?>

                    <option value="<?= (int)$e['id'] ?>">

                        <?= htmlspecialchars(
                            $e['staff_id'] . " - " . $e['full_name']
                        ) ?>

                    </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div>
                <label>Contract Type *</label>

                <select name="contract_type" required>

                    <option value="">Select Contract Type</option>
                    <option>Permanent Employment</option>
                    <option>Fixed-Term Employment</option>
                    <option>One-Year Renewable</option>
                    <option>Probationary Employment</option>
                    <option>Consultancy</option>
                    <option>Temporary Employment</option>

                </select>
            </div>

            <div>
                <label>Commencement Date *</label>
                <input type="date" name="start_date" required>
            </div>

            <div>
                <label>Contract End Date *</label>
                <input type="date" name="end_date" required>
            </div>

            <div>
                <label>Contract Duration</label>
                <input
                    type="text"
                    name="contract_duration"
                    placeholder="e.g. One Year"
                >
            </div>

            <div>
                <label>Monthly Salary (₦)</label>
                <input
                    type="number"
                    name="monthly_salary"
                    min="0"
                    step="0.01"
                >
            </div>

        </div>

        <label>Benefits and Allowances</label>

        <textarea
            name="benefits"
            rows="3"
            placeholder="Enter approved benefits and allowances"
        ></textarea>

        <label>Employment Terms and Conditions</label>

        <textarea
            name="contract_terms"
            rows="7"
            placeholder="Enter approved employment terms and conditions"
        ></textarea>

        <button type="submit">
            Create Employment Contract
        </button>

    </form>

</div>

<?php endif; ?>

<div class="card">

    <h3>Existing Employment Contracts</h3>

    <form method="GET">

        <label>Select Contract</label>

        <select name="id" required>

            <option value="">Choose Employee Contract</option>

            <?php while ($item = $contract_list->fetch_assoc()): ?>

            <option
                value="<?= (int)$item['id'] ?>"
                <?= $selected_id === (int)$item['id'] ? 'selected' : '' ?>
            >

                <?= htmlspecialchars(
                    ($item['staff_id'] ?? '') . " - " .
                    ($item['full_name'] ?? 'My Contract') . " | " .
                    $item['contract_type'] . " | " .
                    $item['start_date']
                ) ?>

            </option>

            <?php endwhile; ?>

        </select>

        <button type="submit">
            Generate Employment Letter
        </button>

    </form>

</div>

<a class="btn" href="<?= $role === 'supervisor' ? 'supervisor_dashboard.php' : ($is_employee ? 'employee_dashboard.php' : 'dashboard.php') ?>">
    Back to Dashboard
</a>

<?php if ($can_manage): ?>
<a class="btn" href="contract_management.php">
    Contract Management
</a>
<?php endif; ?>

</div>

<?php if ($contract): ?>

<div class="letter">

    <div class="letter-header">

        <img src="assets/ahsf-logo.jpg" alt="AHSF Logo">

        <h2>ALBARKA HEALTH SPRING FOUNDATION</h2>

        <strong>LIVE LIFE ABUNDANTLY</strong>

        <p>
            No. 2, Off Road Safety Quarters, Old Airport,<br>
            Sokoto, Sokoto State, Nigeria.<br>
            08060872000 | 0803 739 9260 | 08038972846<br>
            info@ahsfng.org
        </p>

    </div>

    <p style="text-align:right">
        <strong>Date:</strong> <?= date('d F Y') ?>
    </p>

    <p>
        <strong>To:</strong><br>

        <?= htmlspecialchars($contract['full_name']) ?><br>

        Staff ID: <?= htmlspecialchars($contract['staff_id']) ?>
    </p>

    <h3 class="letter-title">
        LETTER OF EMPLOYMENT / APPOINTMENT
    </h3>

    <p>
        Dear <?= htmlspecialchars($contract['full_name']) ?>,
    </p>

    <p>
        We are pleased to formally offer you employment with
        <strong>Albarka Health Spring Foundation (AHSF)</strong>,
        subject to the following particulars and terms of appointment:
    </p>

    <p>

        <strong>Employee Name:</strong>
        <?= htmlspecialchars($contract['full_name']) ?><br>

        <strong>Staff Identification Number:</strong>
        <?= htmlspecialchars($contract['staff_id']) ?><br>

        <strong>Position:</strong>
        <?= htmlspecialchars($contract['job_title'] ?: 'As assigned by Management') ?><br>

        <strong>Department:</strong>
        <?= htmlspecialchars($contract['department_name'] ?? 'Not specified') ?><br>

        <strong>Contract Type:</strong>
        <?= htmlspecialchars($contract['contract_type']) ?><br>

        <strong>Commencement Date:</strong>
        <?= date('d F Y', strtotime($contract['start_date'])) ?><br>

        <strong>Contract End Date:</strong>
        <?= date('d F Y', strtotime($contract['end_date'])) ?><br>

        <strong>Duration:</strong>
        <?= htmlspecialchars($contract['contract_duration'] ?: 'As stated above') ?>

    </p>

    <?php if ($can_view_salary): ?>

    <p>
        <strong>Monthly Salary:</strong>
        ₦<?= number_format((float)$contract['monthly_salary'], 2) ?>
    </p>

    <?php endif; ?>

    <?php if (!empty($contract['benefits'])): ?>

    <p>
        <strong>Benefits and Allowances:</strong><br>

        <?= nl2br(htmlspecialchars($contract['benefits'])) ?>
    </p>

    <?php endif; ?>

    <?php if (!empty($contract['contract_terms'])): ?>

    <p>
        <strong>Terms and Conditions:</strong><br>

        <?= nl2br(htmlspecialchars($contract['contract_terms'])) ?>
    </p>

    <?php endif; ?>

    <p>
        You are expected to perform your assigned duties diligently,
        maintain professional conduct, uphold the values of the
        Foundation, and comply with all applicable organisational
        policies and regulations.
    </p>

    <p>
        Please signify your acceptance of this appointment by signing
        in the space provided below.
    </p>

    <div class="signature-area">

        <p>
            Yours faithfully,<br>
            <strong>FOR: ALBARKA HEALTH SPRING FOUNDATION</strong>
        </p>

        <br><br>

        <p>
            _______________________________<br>
            <strong>Authorised Signatory</strong><br>
            Management
        </p>

        <br>

        <h3>EMPLOYEE ACCEPTANCE</h3>

        <p>
            I, <?= htmlspecialchars($contract['full_name']) ?>,
            hereby acknowledge and accept this appointment subject
            to the stated terms and conditions.
        </p>

        <br>

        <p>
            Employee Signature: _______________________________
        </p>

        <p>
            Date: _____________________________________________
        </p>

    </div>

    <div class="letter-footer">

        ALBARKA HEALTH SPRING FOUNDATION<br>
        LIVE LIFE ABUNDANTLY

    </div>

</div>

<div class="container no-print" style="text-align:center">

    <button onclick="window.print()">
        PRINT / SAVE AS PDF
    </button>

</div>

<?php elseif ($selected_id > 0): ?>

<div class="container">
    <div class="error">
        Contract not found or you do not have permission to view it.
    </div>
</div>

<?php endif; ?>

</body>
</html>
