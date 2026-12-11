<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'] ?? '', ['employee', 'supervisor'], true)
) {
    header('Location: login.php');
    exit;
}

$conn->set_charset('utf8mb4');

$user_id = (int)$_SESSION['user_id'];

function displayValue($value) {
    if ($value === null || trim((string)$value) === '') {
        return 'Not provided';
    }

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatDate($date) {
    if (!$date || $date === '0000-00-00') {
        return 'Not provided';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('d M Y', $timestamp)
        : 'Not provided';
}

function moneyValue($amount) {
    if ($amount === null || $amount === '') {
        return 'Not provided';
    }

    return '₦' . number_format((float)$amount, 2);
}

/*
|--------------------------------------------------------------------------
| LOAD EMPLOYEE PROFILE
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        e.id,
        e.staff_id,
        e.full_name,
        e.job_title,
        e.project_name,
        e.email,
        e.phone,
        e.employment_status,
        d.department_name
    FROM users u
    INNER JOIN employees e ON u.employee_id = e.id
    LEFT JOIN departments d ON e.department_id = d.id
    WHERE u.id = ?
      AND u.role IN ('employee', 'supervisor')
    LIMIT 1
");

if (!$stmt) {
    exit('Unable to load employee profile.');
}

$stmt->bind_param('i', $user_id);
$stmt->execute();

$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    exit('Employee profile not found. Contact HR.');
}

$employee_id = (int)$employee['id'];

/*
|--------------------------------------------------------------------------
| LOAD ACADEMIC QUALIFICATIONS
|--------------------------------------------------------------------------
*/

$academic_records = [];

$stmt = $conn->prepare("
    SELECT *
    FROM employee_qualifications
    WHERE employee_id = ?
      AND record_type = 'Academic'
    ORDER BY date_created DESC
");

if ($stmt) {
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $academic_records[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| LOAD PROFESSIONAL CERTIFICATES
|--------------------------------------------------------------------------
*/

$professional_records = [];

$stmt = $conn->prepare("
    SELECT *
    FROM employee_qualifications
    WHERE employee_id = ?
      AND record_type = 'Professional'
    ORDER BY date_created DESC
");

if ($stmt) {
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $professional_records[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| LOAD OTHER CERTIFICATES
|--------------------------------------------------------------------------
*/

$other_records = [];

$stmt = $conn->prepare("
    SELECT *
    FROM employee_qualifications
    WHERE employee_id = ?
      AND record_type = 'Other'
    ORDER BY date_created DESC
");

if ($stmt) {
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $other_records[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| LOAD EMPLOYMENT CONTRACTS
|--------------------------------------------------------------------------
*/

$contracts = [];

$stmt = $conn->prepare("
    SELECT *
    FROM employee_contracts
    WHERE employee_id = ?
    ORDER BY start_date DESC, id DESC
");

if ($stmt) {
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $contracts[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| LOAD CONTRACT RENEWAL HISTORY
|--------------------------------------------------------------------------
*/

$contract_history = [];

$stmt = $conn->prepare("
    SELECT h.*, c.contract_type
    FROM employee_contract_history h
    LEFT JOIN employee_contracts c
        ON h.contract_id = c.id
    WHERE h.employee_id = ?
    ORDER BY h.action_date DESC
");

if ($stmt) {
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $contract_history[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| EMPLOYEE STATUS
|--------------------------------------------------------------------------
*/

$employment_status = $employee['employment_status'] ?? '';

$status_class = 'status-default';

if (strcasecmp($employment_status, 'Active') === 0) {
    $status_class = 'status-active';
} elseif (
    in_array(
        strtolower($employment_status),
        ['inactive', 'terminated'],
        true
    )
) {
    $status_class = 'status-inactive';
}

/*
|--------------------------------------------------------------------------
| EMPLOYEE INITIALS
|--------------------------------------------------------------------------
*/

$name_parts = preg_split(
    '/\s+/',
    trim($employee['full_name'])
);

$initials = '';

foreach (array_slice($name_parts, 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}

if ($initials === '') {
    $initials = 'E';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>My Employee Profile | AHSF HRIS</title>

<style>

* {
    box-sizing: border-box;
}

:root {
    --navy: #071d55;
    --primary: #123b8f;
    --blue: #168ce0;
    --background: #f4f7fc;
    --text: #172b55;
    --muted: #718096;
    --border: #e1e8f0;
    --white: #ffffff;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--text);
}

a {
    text-decoration: none;
}

.header {
    background: var(--navy);
    color: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.brand h1 {
    margin: 0;
    font-size: 21px;
}

.brand p {
    margin: 5px 0 0;
    font-size: 12px;
    color: #d2e2f4;
}

.header-link {
    color: white;
    border: 1px solid white;
    padding: 10px 15px;
    border-radius: 6px;
}

.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}

.page-intro {
    margin-bottom: 22px;
}

.page-intro h2 {
    color: var(--primary);
    margin-bottom: 8px;
}

.page-intro p {
    color: var(--muted);
    line-height: 1.6;
}

.identity-card {
    display: flex;
    align-items: center;
    gap: 20px;
    background: linear-gradient(120deg, var(--navy), #164f85);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 23px;
}

.avatar {
    width: 65px;
    height: 65px;
    min-width: 65px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: rgba(255,255,255,.15);
    border-radius: 50%;
    font-size: 23px;
    font-weight: bold;
}

.identity-details h3 {
    margin: 0 0 8px;
}

.identity-details p {
    margin: 5px 0;
    color: #e0ebf8;
    font-size: 13px;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status-active,
.verified {
    background: #d9f5df;
    color: #176b34;
}

.status-inactive,
.rejected {
    background: #ffe0e0;
    color: #a11;
}

.pending {
    background: #fff0c2;
    color: #805900;
}

.status-default {
    background: #edf2f7;
    color: #425466;
}

.section-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 23px;
    margin-bottom: 23px;
    box-shadow: 0 3px 12px rgba(0,0,0,.035);
}

.section-heading {
    border-bottom: 1px solid var(--border);
    padding-bottom: 15px;
    margin-bottom: 20px;
}

.section-heading h3 {
    color: var(--primary);
    margin: 0 0 7px;
}

.section-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
    margin: 0;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.profile-item {
    background: #f8fafd;
    border: 1px solid var(--border);
    padding: 16px;
    border-radius: 8px;
    min-width: 0;
}

.label {
    display: block;
    color: var(--muted);
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.value {
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
    line-height: 1.6;
}

.record-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.record-card {
    border: 1px solid var(--border);
    background: #f8fafd;
    border-radius: 9px;
    padding: 18px;
    min-width: 0;
}

.record-card h4 {
    margin: 0 0 13px;
    color: var(--primary);
}

.record-card p {
    font-size: 13px;
    line-height: 1.7;
    margin: 7px 0;
    overflow-wrap: anywhere;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: bold;
}

.btn {
    display: inline-block;
    padding: 11px 15px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    margin: 4px 3px 4px 0;
    text-align: center;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: var(--navy);
}

.btn-blue {
    background: var(--blue);
    color: white;
}

.btn-light {
    background: #e8eef5;
    color: var(--primary);
}

.notice {
    background: #eaf2fb;
    border-left: 4px solid var(--blue);
    color: var(--primary);
    padding: 13px;
    margin-top: 16px;
    font-size: 12px;
    line-height: 1.7;
    border-radius: 5px;
}

.empty-state {
    background: #f8fafd;
    border: 1px dashed #cbd5e1;
    border-radius: 8px;
    padding: 20px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid var(--border);
    text-align: left;
    font-size: 12px;
    vertical-align: top;
}

th {
    background: #edf2f8;
    color: var(--primary);
}

.reason {
    color: #a11;
    max-width: 250px;
    white-space: normal;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 25px 0;
}

.footer {
    text-align: center;
    padding: 22px;
    background: white;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 12px;
}

@media(max-width:650px) {

    .container {
        padding: 0 12px;
    }

    .identity-card {
        align-items: flex-start;
        padding: 18px;
    }

    .record-grid,
    .profile-grid {
        grid-template-columns: 1fr;
    }

    .section-card {
        padding: 17px;
    }

    .btn {
        width: 100%;
    }
}

</style>

</head>

<body>

<header class="header">

    <div class="brand">
        <h1>AHSF HRIS</h1>
        <p>Albarka Health Spring Foundation</p>
    </div>

    <a href="logout.php" class="header-link">
        Log Out
    </a>

</header>

<main class="container">

<div class="page-intro">

    <h2>My Employee Profile</h2>

    <p>
        View your personal information, academic qualifications,
        professional certificates, employment contract and renewal history.
    </p>

</div>


<!-- EMPLOYEE IDENTITY -->

<section class="identity-card">

    <div class="avatar">
        <?= displayValue($initials) ?>
    </div>

    <div class="identity-details">

        <h3><?= displayValue($employee['full_name']) ?></h3>

        <p>
            <?= displayValue($employee['job_title']) ?>
            |
            <?= displayValue($employee['department_name']) ?>
        </p>

        <p>
            Staff ID: <?= displayValue($employee['staff_id']) ?>
        </p>

        <span class="status <?= $status_class ?>">
            <?= displayValue($employment_status) ?>
        </span>

    </div>

</section>


<!-- PERSONAL INFORMATION -->

<section class="section-card">

    <div class="section-heading">
        <h3>Personal Information</h3>
        <p>Your registered employee contact information.</p>
    </div>

    <div class="profile-grid">

        <div class="profile-item">
            <span class="label">Full Name</span>
            <div class="value"><?= displayValue($employee['full_name']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Email</span>
            <div class="value"><?= displayValue($employee['email']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Phone</span>
            <div class="value"><?= displayValue($employee['phone']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Staff ID</span>
            <div class="value"><?= displayValue($employee['staff_id']) ?></div>
        </div>

    </div>

</section>


<!-- EMPLOYMENT INFORMATION -->

<section class="section-card">

    <div class="section-heading">
        <h3>Employment Information</h3>
        <p>Your current role and organisational assignment.</p>
    </div>

    <div class="profile-grid">

        <div class="profile-item">
            <span class="label">Department</span>
            <div class="value"><?= displayValue($employee['department_name']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Job Title</span>
            <div class="value"><?= displayValue($employee['job_title']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Project</span>
            <div class="value"><?= displayValue($employee['project_name']) ?></div>
        </div>

        <div class="profile-item">
            <span class="label">Employment Status</span>
            <div class="value"><?= displayValue($employment_status) ?></div>
        </div>

    </div>

</section>


<!-- ACADEMIC QUALIFICATIONS -->

<section class="section-card">

    <div class="section-heading">

        <h3>Academic Qualifications</h3>

        <p>
            Academic qualifications recorded in your employment file.
        </p>

    </div>

    <?php if (count($academic_records) > 0): ?>

        <div class="record-grid">

        <?php foreach ($academic_records as $record): ?>

            <div class="record-card">

                <h4>
                    <?= displayValue($record['qualification_name']) ?>
                </h4>

                <p>
                    <strong>Institution:</strong>
                    <?= displayValue($record['institution']) ?>
                </p>

                <p>
                    <strong>Course:</strong>
                    <?= displayValue($record['course_of_study']) ?>
                </p>

                <p>
                    <strong>Year obtained:</strong>
                    <?= displayValue($record['graduation_year']) ?>
                </p>

                <p>
                    <strong>Issue date:</strong>
                    <?= formatDate($record['issue_date']) ?>
                </p>

                <p>
                    <strong>Verification:</strong>

                    <span class="badge <?= strtolower($record['verification_status']) ?>">
                        <?= displayValue($record['verification_status']) ?>
                    </span>
                </p>

                <?php if (
                    $record['verification_status'] === 'Rejected' &&
                    !empty($record['rejection_reason'])
                ): ?>

                    <p class="reason">
                        <strong>Rejection reason:</strong>
                        <?= displayValue($record['rejection_reason']) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($record['document_path'])): ?>

                    <a
                        class="btn btn-blue"
                        href="<?= displayValue($record['document_path']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View Certificate
                    </a>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            No academic qualifications have been recorded for your
            employee account yet.
        </div>

    <?php endif; ?>

    <br>

    <a href="qualification_management.php" class="btn btn-primary">
        Submit / Manage Academic Qualifications
    </a>

</section>


<!-- PROFESSIONAL CERTIFICATES -->

<section class="section-card">

    <div class="section-heading">

        <h3>Professional Certificates</h3>

        <p>
            Professional training, licences and certifications recorded
            in your employment file.
        </p>

    </div>

    <?php if (count($professional_records) > 0): ?>

        <div class="record-grid">

        <?php foreach ($professional_records as $record): ?>

            <div class="record-card">

                <h4>
                    <?= displayValue($record['qualification_name']) ?>
                </h4>

                <p>
                    <strong>Issuing organisation:</strong>
                    <?= displayValue($record['institution']) ?>
                </p>

                <p>
                    <strong>Course:</strong>
                    <?= displayValue($record['course_of_study']) ?>
                </p>

                <p>
                    <strong>Certificate number:</strong>
                    <?= displayValue($record['certificate_number']) ?>
                </p>

                <p>
                    <strong>Issue date:</strong>
                    <?= formatDate($record['issue_date']) ?>
                </p>

                <p>
                    <strong>Expiry date:</strong>
                    <?= formatDate($record['expiry_date']) ?>
                </p>

                <p>
                    <strong>Verification:</strong>

                    <span class="badge <?= strtolower($record['verification_status']) ?>">
                        <?= displayValue($record['verification_status']) ?>
                    </span>
                </p>

                <?php if (
                    $record['verification_status'] === 'Rejected' &&
                    !empty($record['rejection_reason'])
                ): ?>

                    <p class="reason">
                        <strong>Rejection reason:</strong>
                        <?= displayValue($record['rejection_reason']) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($record['document_path'])): ?>

                    <a
                        class="btn btn-blue"
                        href="<?= displayValue($record['document_path']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View Certificate
                    </a>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            No professional certificates have been recorded for your
            employee account yet.
        </div>

    <?php endif; ?>

    <br>

    <a href="qualification_management.php" class="btn btn-primary">
        Submit / Manage Professional Certificates
    </a>

</section>


<!-- OTHER CERTIFICATES -->

<section class="section-card">

    <div class="section-heading">

        <h3>Other Certificates</h3>

        <p>
            Other certificates, memberships and credentials recorded
            in your employment file.
        </p>

    </div>

    <?php if (count($other_records) > 0): ?>

        <div class="record-grid">

        <?php foreach ($other_records as $record): ?>

            <div class="record-card">

                <h4>
                    <?= displayValue($record['qualification_name']) ?>
                </h4>

                <p>
                    <strong>Certificate / Membership Number:</strong>
                    <?= displayValue($record['certificate_number']) ?>
                </p>

                <p>
                    <strong>Start date:</strong>
                    <?= formatDate($record['start_date']) ?>
                </p>

                <p>
                    <strong>Issue / Graduation date:</strong>
                    <?= formatDate($record['issue_date']) ?>
                </p>

                <p>
                    <strong>Expiry date:</strong>
                    <?= formatDate($record['expiry_date']) ?>
                </p>

                <p>
                    <strong>Verification:</strong>

                    <span class="badge <?= strtolower($record['verification_status']) ?>">
                        <?= displayValue($record['verification_status']) ?>
                    </span>
                </p>

                <?php if (
                    $record['verification_status'] === 'Rejected' &&
                    !empty($record['rejection_reason'])
                ): ?>

                    <p class="reason">
                        <strong>Rejection reason:</strong>
                        <?= displayValue($record['rejection_reason']) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($record['document_path'])): ?>

                    <a
                        class="btn btn-blue"
                        href="<?= displayValue($record['document_path']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View Certificate
                    </a>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            No other certificates have been recorded for your
            employee account yet.
        </div>

    <?php endif; ?>

    <br>

    <a href="qualification_management.php" class="btn btn-primary">
        Submit / Manage Other Certificates
    </a>

</section>


<!-- EMPLOYMENT CONTRACT -->

<section class="section-card">

    <div class="section-heading">

        <h3>Employment Contract Information</h3>

        <p>
            Your employment agreement, contract period and current status.
        </p>

    </div>

    <?php if (count($contracts) > 0): ?>

        <?php foreach ($contracts as $contract): ?>

            <div class="record-card" style="margin-bottom:18px;">

                <h4>
                    <?= displayValue($contract['contract_type']) ?>
                </h4>

                <div class="profile-grid">

                    <div class="profile-item">
                        <span class="label">Contract Commencement</span>
                        <div class="value">
                            <?= formatDate($contract['start_date']) ?>
                        </div>
                    </div>

                    <div class="profile-item">
                        <span class="label">Contract Expiry</span>
                        <div class="value">
                            <?= formatDate($contract['end_date']) ?>
                        </div>
                    </div>

                    <div class="profile-item">
                        <span class="label">Contract Duration</span>
                        <div class="value">
                            <?= displayValue($contract['contract_duration']) ?>
                        </div>
                    </div>

                    <div class="profile-item">
                        <span class="label">Contract Status</span>
                        <div class="value">
                            <?= displayValue($contract['contract_status']) ?>
                        </div>
                    </div>

                    <div class="profile-item">
                        <span class="label">Renewal Status</span>
                        <div class="value">
                            <?= displayValue($contract['renewal_status']) ?>
                        </div>
                    </div>

                    <div class="profile-item">
                        <span class="label">Monthly Salary</span>
                        <div class="value">
                            <?= moneyValue($contract['monthly_salary']) ?>
                        </div>
                    </div>

                </div>

                <?php if (!empty($contract['benefits'])): ?>

                    <h4>Contract Benefits</h4>

                    <p>
                        <?= nl2br(displayValue($contract['benefits'])) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($contract['contract_terms'])): ?>

                    <h4>Contract Terms</h4>

                    <p>
                        <?= nl2br(displayValue($contract['contract_terms'])) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($contract['renewal_notes'])): ?>

                    <h4>Renewal Notes</h4>

                    <p>
                        <?= nl2br(displayValue($contract['renewal_notes'])) ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($contract['letter_path'])): ?>

                    <a
                        href="<?= displayValue($contract['letter_path']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-blue"
                    >
                        View Contract Letter
                    </a>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            No employment contract has been registered for your
            employee account yet.

            Please contact HR to have your contract information
            entered into the HRIS.
        </div>

    <?php endif; ?>

    <a href="contract_letter.php" class="btn btn-primary">
        View Employment Contract
    </a>

</section>


<!-- CONTRACT RENEWAL HISTORY -->

<section class="section-card">

    <div class="section-heading">

        <h3>Contract Renewal & History</h3>

        <p>
            Previous contract actions, renewal decisions and changes
            recorded by HR.
        </p>

    </div>

    <?php if (count($contract_history) > 0): ?>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Action</th>
                        <th>Contract Type</th>
                        <th>Previous Details</th>
                        <th>New Details</th>
                        <th>Date Recorded</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($contract_history as $history): ?>

                    <tr>

                        <td>
                            <?= displayValue($history['action_type']) ?>
                        </td>

                        <td>
                            <?= displayValue($history['contract_type']) ?>
                        </td>

                        <td>
                            <?= nl2br(displayValue($history['previous_details'])) ?>
                        </td>

                        <td>
                            <?= nl2br(displayValue($history['new_details'])) ?>
                        </td>

                        <td>
                            <?= formatDate($history['action_date']) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-state">
            No contract renewal or modification history has been
            recorded for your employee account yet.

            This section will display information whenever HR records
            a contract renewal or modification.
        </div>

    <?php endif; ?>

    <div class="notice">
        Contract renewal decisions and updates are managed by HR.
        Contact HR if your contract information is missing or incorrect.
    </div>

</section>


<!-- PAGE NAVIGATION -->

<div class="actions">

    <a href="<?= ($_SESSION['role'] ?? '') === 'supervisor' ? 'supervisor_dashboard.php' : 'employee_dashboard.php' ?>" class="btn btn-primary">
        Back to Dashboard
    </a>

    <a href="qualification_management.php" class="btn btn-blue">
        Manage Qualifications
    </a>

    <a href="contract_letter.php" class="btn btn-light">
        Employment Contract
    </a>

    <a href="employee_change_password.php" class="btn btn-light">
        Change Password
    </a>

</div>

</main>

<footer class="footer">

    &copy; <?= date('Y') ?>
    Albarka Health Spring Foundation.
    All rights reserved.

</footer>

</body>
</html>
