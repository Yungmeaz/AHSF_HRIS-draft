<?php
session_start();

require_once "db.php";
require_once "activity_logger.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'viewer';

$can_manage = in_array($role, ['admin', 'hr'], true);
$is_employee = in_array($role, ['employee', 'supervisor'], true);

if (!$can_manage && !$is_employee) {
    http_response_code(403);
    exit("Access denied.");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$employee_id = 0;

if ($is_employee) {
    $stmt = $conn->prepare(
        "SELECT employee_id FROM users WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $employee_id = (int)($user['employee_id'] ?? 0);

    if ($employee_id <= 0) {
        exit("Your account is not linked to an employee record. Contact HR.");
    }
}

if (empty($_SESSION['qualification_csrf'])) {
    $_SESSION['qualification_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['qualification_csrf'];

$message = "";
$error = "";

$upload_dir = __DIR__ . "/uploads/qualifications/";

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
        exit("Unable to create the qualification upload directory.");
    }
}

/*
|--------------------------------------------------------------------------
| HANDLE FORM SUBMISSIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf, $submitted_token)) {
        $error = "Your session has expired. Refresh the page and try again.";

    } else {

        $action = $_POST['action'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | HR/ADMIN VERIFICATION OR REJECTION
        |--------------------------------------------------------------------------
        */

        if ($action === 'review' && $can_manage) {

            $qualification_id = (int)($_POST['qualification_id'] ?? 0);
            $status = $_POST['verification_status'] ?? '';
            $reason = trim($_POST['rejection_reason'] ?? '');

            if ($qualification_id <= 0) {
                $error = "Invalid qualification record.";

            } elseif (!in_array($status, ['Verified', 'Rejected'], true)) {
                $error = "Invalid verification decision.";

            } elseif ($status === 'Rejected' && $reason === '') {
                $error = "Please provide a reason for rejecting this certificate.";

            } else {

                $check = $conn->prepare("
                    SELECT employee_id, qualification_name
                    FROM employee_qualifications
                    WHERE id = ?
                    LIMIT 1
                ");

                $check->bind_param("i", $qualification_id);
                $check->execute();

                $record = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$record) {
                    $error = "Qualification record not found.";

                } else {

                    $reason_db = ($status === 'Rejected') ? $reason : null;

                    $stmt = $conn->prepare("
                        UPDATE employee_qualifications
                        SET verification_status = ?,
                            rejection_reason = ?,
                            verified_by = ?,
                            verified_at = NOW()
                        WHERE id = ?
                    ");

                    $stmt->bind_param(
                        "ssii",
                        $status,
                        $reason_db,
                        $user_id,
                        $qualification_id
                    );

                    if ($stmt->execute()) {

                        try {
                            log_activity(
                                $conn,
                                'QUALIFICATION_' . strtoupper($status),
                                "Qualification: " .
                                $record['qualification_name'] .
                                ". Decision: " . $status .
                                ". Reason: " . $reason,
                                (int)$record['employee_id']
                            );
                        } catch (Throwable $ex) {
                            error_log($ex->getMessage());
                        }

                        $message = "Qualification successfully marked as " . $status . ".";

                    } else {
                        $error = "Unable to update qualification: " . $stmt->error;
                    }

                    $stmt->close();
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | EMPLOYEE OR HR/ADMIN SUBMISSION
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'submit_qualification') {

            $employee = $is_employee
                ? $employee_id
                : (int)($_POST['employee_id'] ?? 0);

            $record_type = $_POST['record_type'] ?? '';
            $qualification = trim($_POST['qualification_name'] ?? '');
            $institution = trim($_POST['institution'] ?? '');
            $course = trim($_POST['course_of_study'] ?? '');
            $start_date = trim($_POST['start_date'] ?? '');
            $issue_date = trim($_POST['issue_date'] ?? '');
            $expiry_date = trim($_POST['expiry_date'] ?? '');
            $year = trim($_POST['graduation_year'] ?? '');
            $certificate_number = trim($_POST['certificate_number'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            // For "Other" certificates, institution is optional
            $institution_required = ($record_type !== 'Other');

            if ($employee <= 0 || $qualification === '' || ($institution_required && $institution === '')) {
                $error = "Please complete all required fields.";

            } elseif (!in_array($record_type, ['Academic', 'Professional', 'Other'], true)) {
                $error = "Invalid qualification category.";

            } else {

                if ($can_manage) {
                    $check = $conn->prepare(
                        "SELECT id FROM employees WHERE id = ? LIMIT 1"
                    );

                    $check->bind_param("i", $employee);
                    $check->execute();

                    $exists = $check->get_result()->num_rows > 0;
                    $check->close();

                    if (!$exists) {
                        $error = "The selected employee does not exist.";
                    }
                }

                $dates = [
                    'Start date' => $start_date,
                    'Issue date' => $issue_date,
                    'Expiry date' => $expiry_date
                ];

                foreach ($dates as $label => $date) {
                    if (
                        $date !== '' &&
                        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                    ) {
                        $error = "Invalid " . $label . ".";
                        break;
                    }
                }

                if (
                    !$error &&
                    $start_date !== '' &&
                    $issue_date !== '' &&
                    $start_date > $issue_date
                ) {
                    $error = "Start date cannot be later than issue date.";
                }

                if (
                    !$error &&
                    $issue_date !== '' &&
                    $expiry_date !== '' &&
                    $expiry_date < $issue_date
                ) {
                    $error = "Expiry date cannot be earlier than issue date.";
                }

                if (
                    !$error &&
                    $year !== '' &&
                    (!ctype_digit($year) ||
                    (int)$year < 1950 ||
                    (int)$year > 2100)
                ) {
                    $error = "Enter a valid graduation year.";
                }

                $document_path = null;

                /*
                 * Certificate upload
                 */

                if (
                    !$error &&
                    isset($_FILES['document']) &&
                    $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                        $error = "Certificate upload failed.";

                    } elseif ($_FILES['document']['size'] > 5 * 1024 * 1024) {
                        $error = "Maximum certificate size is 5MB.";

                    } else {

                        $allowed = [
                            'pdf' => 'application/pdf',
                            'jpg' => 'image/jpeg',
                            'jpeg' => 'image/jpeg',
                            'png' => 'image/png',
                            'doc' => 'application/msword',
                            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                        ];

                        $extension = strtolower(
                            pathinfo(
                                $_FILES['document']['name'],
                                PATHINFO_EXTENSION
                            )
                        );

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($_FILES['document']['tmp_name']);

                        if (
                            !isset($allowed[$extension]) ||
                            $mime !== $allowed[$extension]
                        ) {
                            $error = "Invalid document type.";

                        } else {

                            $filename = bin2hex(random_bytes(16)) . "." . $extension;
                            $destination = $upload_dir . $filename;

                            if (
                                move_uploaded_file(
                                    $_FILES['document']['tmp_name'],
                                    $destination
                                )
                            ) {
                                $document_path =
                                    "uploads/qualifications/" . $filename;
                            } else {
                                $error = "Unable to save certificate.";
                            }
                        }
                    }
                }

                if (!$error) {

                    $start_db = $start_date ?: null;
                    $issue_db = $issue_date ?: null;
                    $expiry_db = $expiry_date ?: null;
                    $year_db = $year ?: null;

                    $stmt = $conn->prepare("
                        INSERT INTO employee_qualifications
                        (
                            employee_id,
                            record_type,
                            qualification_name,
                            institution,
                            course_of_study,
                            start_date,
                            issue_date,
                            expiry_date,
                            graduation_year,
                            certificate_number,
                            document_path,
                            notes,
                            verification_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
                    ");

                    $stmt->bind_param(
                        "isssssssssss",
                        $employee,
                        $record_type,
                        $qualification,
                        $institution,
                        $course,
                        $start_db,
                        $issue_db,
                        $expiry_db,
                        $year_db,
                        $certificate_number,
                        $document_path,
                        $notes
                    );

                    if ($stmt->execute()) {

                        $new_id = $conn->insert_id;

                        if ($expiry_db !== null) {

                            $reminder_date = date(
                                'Y-m-d',
                                strtotime($expiry_db . ' -30 days')
                            );

                            $reminder = $conn->prepare("
                                INSERT INTO certificate_reminders
                                (qualification_id, reminder_date)
                                VALUES (?, ?)
                            ");

                            if ($reminder) {
                                $reminder->bind_param(
                                    "is",
                                    $new_id,
                                    $reminder_date
                                );
                                $reminder->execute();
                                $reminder->close();
                            }
                        }

                        try {
                            log_activity(
                                $conn,
                                'QUALIFICATION_SUBMITTED',
                                "Qualification submitted: " . $qualification,
                                $employee
                            );
                        } catch (Throwable $ex) {
                            error_log($ex->getMessage());
                        }

                        $message = "Qualification submitted successfully. It is awaiting HR verification.";

                    } else {
                        $error = "Unable to save qualification: " . $stmt->error;
                    }

                    $stmt->close();
                }
            }
        }

        else {
            $error = "You are not authorised to perform this action.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD EMPLOYEES FOR HR/ADMIN
|--------------------------------------------------------------------------
*/

$employees = null;

if ($can_manage) {
    $employees = $conn->query("
        SELECT id, staff_id, full_name
        FROM employees
        ORDER BY full_name
    ");
}

/*
|--------------------------------------------------------------------------
| LOAD QUALIFICATION RECORDS
|--------------------------------------------------------------------------
*/

if ($is_employee) {

    $stmt = $conn->prepare("
        SELECT q.*, e.full_name, e.staff_id
        FROM employee_qualifications q
        INNER JOIN employees e ON e.id = q.employee_id
        WHERE q.employee_id = ?
        ORDER BY q.date_created DESC
    ");

    $stmt->bind_param("i", $employee_id);
    $stmt->execute();

    $records = $stmt->get_result();

} else {

    $records = $conn->query("
        SELECT q.*, e.full_name, e.staff_id
        FROM employee_qualifications q
        INNER JOIN employees e ON e.id = q.employee_id
        ORDER BY q.date_created DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>AHSF HRIS | Qualifications</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f7fc;
    font-family: Arial, sans-serif;
    color: #172b55;
}

header {
    background: #071d55;
    color: white;
    padding: 20px 25px;
}

header h2 {
    margin: 0;
}

.container {
    max-width: 1300px;
    margin: 25px auto;
    padding: 15px;
}

.card {
    background: white;
    padding: 22px;
    margin-bottom: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px #0000000c;
}

h3 {
    color: #123b8f;
    margin-top: 0;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
}

label {
    display: block;
    font-weight: bold;
    font-size: 13px;
    margin-bottom: 6px;
}

input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccd5e1;
    border-radius: 5px;
    margin-bottom: 14px;
}

button, .btn {
    background: #123b8f;
    color: white;
    border: 0;
    padding: 10px 14px;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin: 2px;
}

button:hover, .btn:hover {
    background: #071d55;
}

.reject-btn {
    background: #a11;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e4e9f0;
    text-align: left;
    font-size: 13px;
    vertical-align: top;
}

th {
    background: #edf2f8;
}

.success {
    background: #dff5e5;
    color: #176b34;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.error {
    background: #ffe4e4;
    color: #a11;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.badge {
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 11px;
}

.verified {
    background: #d9f5df;
    color: #176b34;
}

.pending {
    background: #fff0c2;
    color: #805900;
}

.rejected {
    background: #ffe0e0;
    color: #a11;
}

.small {
    font-size: 12px;
    color: #667;
}

.reason {
    max-width: 220px;
    white-space: normal;
    color: #a11;
}

.review-form {
    min-width: 210px;
}

@media(max-width:600px) {
    .container {
        padding: 10px;
    }

    .card {
        padding: 15px;
    }
}

</style>
</head>

<body>

<header>
    <h2>ALBARKA HEALTH SPRING FOUNDATION</h2>
    <p>Academic Qualifications, Professional & Other Certificates</p>
</header>

<div class="container">

<?php if ($message): ?>
    <div class="success"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>


<!-- QUALIFICATION SUBMISSION -->

<div class="card">

<h3>
    <?= $is_employee
        ? 'Submit Your Academic / Professional Qualification'
        : 'Register Employee Qualification / Certificate'
    ?>
</h3>

<p class="small">
    Accepted documents: PDF, JPG, PNG, DOC and DOCX.
    Maximum size: 5MB.
</p>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<input type="hidden" name="action" value="submit_qualification">

<div class="grid">

<?php if ($can_manage): ?>

<div>
<label>Employee *</label>

<select name="employee_id" required>
<option value="">Select Employee</option>

<?php if ($employees): ?>
<?php while ($emp = $employees->fetch_assoc()): ?>

<option value="<?= (int)$emp['id'] ?>">
<?= e($emp['staff_id'] . ' - ' . $emp['full_name']) ?>
</option>

<?php endwhile; ?>
<?php endif; ?>

</select>
</div>

<?php endif; ?>

<div>
<label>Record Category *</label>

<select name="record_type" id="record_type" required onchange="toggleOtherFields()">
<option value="Academic">Academic Qualification</option>
<option value="Professional">Professional Certificate</option>
<option value="Other">Other Certificate</option>
</select>
</div>

<div>
<label>Qualification / Certificate Name *</label>
<input type="text" name="qualification_name" maxlength="150" required>
</div>

<div class="field-academic-pro">
<label>Institution / Professional Body <span class="req">*</span></label>
<input type="text" name="institution" maxlength="200">
</div>

<div class="field-academic-pro">
<label>Course / Field of Study</label>
<input type="text" name="course_of_study" maxlength="150">
</div>

<div>
<label>Start Date</label>
<input type="date" name="start_date">
</div>

<div>
<label>Issue / Graduation Date</label>
<input type="date" name="issue_date">
</div>

<div>
<label>Expiry Date</label>
<input type="date" name="expiry_date">
</div>

<div class="field-academic-pro">
<label>Year Obtained</label>
<input type="number" name="graduation_year" min="1950" max="2100">
</div>

<div>
<label>Certificate / Membership Number</label>
<input type="text" name="certificate_number" maxlength="100">
</div>

<div>
<label>Upload Certificate / Result</label>
<input
    type="file"
    name="document"
    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
>
</div>

</div>

<div class="field-academic-pro">
<label>Additional Notes</label>
<textarea name="notes" rows="3"></textarea>
</div>

<button type="submit">Submit Qualification</button>

</form>

</div>


<!-- QUALIFICATION RECORDS -->

<div class="card">

<h3>Academic, Professional & Other Records</h3>

<div class="table-wrap">

<table>

<thead>
<tr>
    <th>Staff ID</th>
    <th>Employee</th>
    <th>Category</th>
    <th>Qualification</th>
    <th>Institution</th>
    <th>Issue Date</th>
    <th>Expiry Date</th>
    <th>Status</th>
    <th>Document</th>
    <th>Rejection Reason</th>

    <?php if ($can_manage): ?>
        <th>Review</th>
    <?php endif; ?>
</tr>
</thead>

<tbody>

<?php if ($records && $records->num_rows > 0): ?>

<?php while ($r = $records->fetch_assoc()): ?>

<tr>

<td><?= e($r['staff_id']) ?></td>

<td><?= e($r['full_name']) ?></td>

<td><?= e($r['record_type']) ?></td>

<td><?= e($r['qualification_name']) ?></td>

<td><?= e($r['institution']) ?></td>

<td><?= e($r['issue_date']) ?></td>

<td><?= e($r['expiry_date']) ?></td>

<td>
<span class="badge <?= strtolower(e($r['verification_status'])) ?>">
<?= e($r['verification_status']) ?>
</span>
</td>

<td>

<?php if (!empty($r['document_path'])): ?>

<a
    href="<?= e($r['document_path']) ?>"
    target="_blank"
    rel="noopener noreferrer"
>
View Certificate
</a>

<?php else: ?>

<span class="small">No document uploaded</span>

<?php endif; ?>

</td>

<td class="reason">

<?php if ($r['verification_status'] === 'Rejected'): ?>

<?= e($r['rejection_reason'] ?? 'No reason provided.') ?>

<?php else: ?>

—

<?php endif; ?>

</td>

<?php if ($can_manage): ?>

<td>

<?php if ($r['verification_status'] === 'Pending'): ?>

<form method="POST" class="review-form">

<input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
<input type="hidden" name="action" value="review">
<input type="hidden" name="qualification_id" value="<?= (int)$r['id'] ?>">

<button
    type="submit"
    name="verification_status"
    value="Verified"
    onclick="return confirm('Verify this qualification?')"
>
Verify
</button>

<label>Reason for rejection</label>

<textarea
    name="rejection_reason"
    rows="2"
    placeholder="Enter the reason before rejecting"
></textarea>

<button
    type="submit"
    name="verification_status"
    value="Rejected"
    class="reject-btn"
    onclick="return confirm('Reject this qualification?')"
>
Reject
</button>

</form>

<?php else: ?>

<span class="small">Reviewed</span>

<?php endif; ?>

</td>

<?php endif; ?>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="<?= $can_manage ? 11 : 10 ?>">
No qualification records found.
</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

<a
    class="btn"
    href="<?= $role === 'supervisor' ? 'supervisor_dashboard.php' : ($is_employee ? 'employee_dashboard.php' : 'dashboard.php') ?>"
>
Back to Dashboard
</a>

</div>


<script>
function toggleOtherFields() {
    const typeSelect = document.getElementById('record_type');
    if (!typeSelect) return;

    const isOther = typeSelect.value === 'Other';

    // Hide only the specific field groups that have the class
    // We mark the wrapping <div> of each extra field
    document.querySelectorAll('.field-academic-pro').forEach(function(div) {
        div.style.display = isOther ? 'none' : '';
    });

    // Institution required only for Academic / Professional
    const inst = document.querySelector('input[name="institution"]');
    if (inst) {
        if (isOther) {
            inst.removeAttribute('required');
            inst.value = '';
        } else {
            inst.setAttribute('required', 'required');
        }
    }
}

document.addEventListener('DOMContentLoaded', toggleOtherFields);
</script>

</body>
</html>
