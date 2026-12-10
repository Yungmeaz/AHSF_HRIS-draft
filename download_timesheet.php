<?php
session_start();
require_once __DIR__ . '/db.php';

if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    !in_array($_SESSION['role'], ['employee', 'supervisor'], true)
) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT
        e.id,
        e.staff_id,
        e.full_name,
        e.job_title,
        e.project_name,
        d.department_name
     FROM users u
     INNER JOIN employees e ON u.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE u.id = ? AND u.role IN ('employee', 'supervisor')
     LIMIT 1"
);

if (!$stmt) {
    exit('Unable to load your employee record.');
}

$stmt->bind_param('i', $user_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    exit('Your account is not linked to an employee record.');
}

$employee_id = (int) $employee['id'];

// Month: YYYY-MM
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$month_start = $month . '-01';
$ts = strtotime($month_start);
if ($ts === false) {
    $month = date('Y-m');
    $month_start = $month . '-01';
    $ts = strtotime($month_start);
}

$month_end = date('Y-m-t', $ts);
$days_in_month = (int) date('t', $ts);
$month_label = date('F Y', $ts);

// Load timesheet data
$stmt = $conn->prepare(
    "SELECT work_date, project_name, regular_hours, overtime_hours, timesheet_status
     FROM timesheets
     WHERE employee_id = ? AND work_date BETWEEN ? AND ?
     ORDER BY work_date ASC"
);

if (!$stmt) {
    exit('Unable to load timesheet data.');
}

$stmt->bind_param('iss', $employee_id, $month_start, $month_end);
$stmt->execute();
$result = $stmt->get_result();

$daily = [];
for ($d = 1; $d <= $days_in_month; $d++) {
    $daily[$d] = ['regular' => 0.0, 'overtime' => 0.0, 'projects' => []];
}

while ($row = $result->fetch_assoc()) {
    $day = (int) date('j', strtotime($row['work_date']));
    if ($day < 1 || $day > $days_in_month) continue;

    $reg = (float) $row['regular_hours'];
    $ot  = (float) $row['overtime_hours'];
    $proj = trim((string) ($row['project_name'] ?? ''));

    $daily[$day]['regular']  += $reg;
    $daily[$day]['overtime'] += $ot;

    if ($proj !== '') {
        if (!isset($daily[$day]['projects'][$proj])) {
            $daily[$day]['projects'][$proj] = 0.0;
        }
        $daily[$day]['projects'][$proj] += ($reg + $ot);
    }
}
$stmt->close();

$projects = [];
foreach ($daily as $dd) {
    foreach (array_keys($dd['projects']) as $p) {
        $projects[$p] = true;
    }
}
$projects = array_keys($projects);
sort($projects);

// Day-of-week names for the real calendar
$dow_names = [];
for ($d = 1; $d <= $days_in_month; $d++) {
    $dow_names[$d] = date('D', strtotime(sprintf('%s-%02d', $month, $d)));
}

$filename = 'AHSF_Timesheet_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $employee['full_name']) . '_' . $month . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function cell($val, $extra = '') {
    if ($val === '' || $val === null || (is_numeric($val) && (float)$val == 0)) {
        return '<td' . $extra . '></td>';
    }
    if (is_numeric($val)) {
        return '<td' . $extra . '>' . round((float)$val, 2) . '</td>';
    }
    return '<td' . $extra . '>' . h($val) . '</td>';
}
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Arial, sans-serif; }
    .title { font-size: 18px; font-weight: bold; color: #0A2A6B; text-align: center; }
    .subtitle { font-size: 14px; font-weight: bold; color: #123B8F; text-align: center; }
    table { border-collapse: collapse; }
    th { background: #0A2A6B; color: white; font-weight: bold; text-align: center; padding: 6px 4px; border: 1px solid #ccc; font-size: 11px; }
    td { border: 1px solid #ddd; padding: 4px; text-align: center; font-size: 11px; }
    .label { background: #E8EEF8; font-weight: bold; text-align: left; padding-left: 8px; }
    .total { background: #F0F4FA; font-weight: bold; color: #0A2A6B; }
    .weekend { background: #FFF8E6; }
    .info-label { font-weight: bold; text-align: left; border: none; }
    .info-value { text-align: left; border: none; }
    .sig { text-align: left; border: none; padding-top: 12px; font-size: 12px; }
</style>
</head>
<body>

<table>
    <tr>
        <td colspan="<?= $days_in_month + 3 ?>" class="title">ALBARKA HEALTH SPRING FOUNDATION</td>
    </tr>
    <tr>
        <td colspan="<?= $days_in_month + 3 ?>" class="subtitle">EMPLOYEE MONTHLY TIMESHEET — AHSF HRIS</td>
    </tr>
    <tr><td colspan="<?= $days_in_month + 3 ?>" style="border:none;"></td></tr>

    <tr>
        <td class="info-label">Month:</td>
        <td colspan="5" class="info-value"><?= h($month_label) ?></td>
    </tr>
    <tr>
        <td class="info-label">Employee Name:</td>
        <td colspan="5" class="info-value"><?= h($employee['full_name']) ?></td>
        <td class="info-label">Staff ID:</td>
        <td colspan="4" class="info-value"><?= h($employee['staff_id']) ?></td>
    </tr>
    <tr>
        <td class="info-label">Position:</td>
        <td colspan="5" class="info-value"><?= h($employee['job_title'] ?? '') ?></td>
        <td class="info-label">Department:</td>
        <td colspan="4" class="info-value"><?= h($employee['department_name'] ?? '') ?></td>
    </tr>
    <tr>
        <td class="info-label">Project / Assignment:</td>
        <td colspan="5" class="info-value"><?= h($employee['project_name'] ?? '') ?></td>
    </tr>
    <tr><td colspan="<?= $days_in_month + 3 ?>" style="border:none;"></td></tr>

    <!-- Day number header -->
    <tr>
        <th>Description</th>
        <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
            <th><?= $d ?></th>
        <?php endfor; ?>
        <th>Total Hours</th>
        <th>Days</th>
    </tr>
    <!-- Day of week header (real calendar) -->
    <tr>
        <th>Day</th>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $is_we = in_array($dow_names[$d], ['Sat', 'Sun']);
        ?>
            <th<?= $is_we ? ' style="background:#8a6d00;"' : '' ?>><?= h($dow_names[$d]) ?></th>
        <?php endfor; ?>
        <th></th>
        <th></th>
    </tr>

    <?php
    // Project rows
    foreach ($projects as $proj):
        $total = 0; $days = 0;
    ?>
    <tr>
        <td class="label">Project: <?= h($proj) ?></td>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $v = $daily[$d]['projects'][$proj] ?? 0;
            $total += $v;
            if ($v > 0) $days++;
            $we = in_array($dow_names[$d], ['Sat', 'Sun']) ? ' class="weekend"' : '';
            echo cell($v, $we);
        endfor; ?>
        <td class="total"><?= round($total, 2) ?></td>
        <td class="total"><?= $days ?></td>
    </tr>
    <?php endforeach; ?>

    <?php
    // Regular hours
    $total = 0; $days = 0;
    ?>
    <tr>
        <td class="label">Regular Hours</td>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $v = $daily[$d]['regular'];
            $total += $v;
            if ($v > 0) $days++;
            $we = in_array($dow_names[$d], ['Sat', 'Sun']) ? ' class="weekend"' : '';
            echo cell($v, $we);
        endfor; ?>
        <td class="total"><?= round($total, 2) ?></td>
        <td class="total"><?= $days ?></td>
    </tr>

    <?php
    // Overtime hours
    $total = 0; $days = 0;
    ?>
    <tr>
        <td class="label">Overtime Hours</td>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $v = $daily[$d]['overtime'];
            $total += $v;
            if ($v > 0) $days++;
            $we = in_array($dow_names[$d], ['Sat', 'Sun']) ? ' class="weekend"' : '';
            echo cell($v, $we);
        endfor; ?>
        <td class="total"><?= round($total, 2) ?></td>
        <td class="total"><?= $days ?></td>
    </tr>

    <?php
    // Total hours
    $total = 0; $days = 0;
    ?>
    <tr>
        <td class="label">Total Hours</td>
        <?php for ($d = 1; $d <= $days_in_month; $d++):
            $v = $daily[$d]['regular'] + $daily[$d]['overtime'];
            $total += $v;
            if ($v > 0) $days++;
            $we = in_array($dow_names[$d], ['Sat', 'Sun']) ? ' class="weekend"' : '';
            echo cell($v > 0 ? $v : '', $we);
        endfor; ?>
        <td class="total"><?= round($total, 2) ?></td>
        <td class="total"><?= $days ?></td>
    </tr>

    <tr><td colspan="<?= $days_in_month + 3 ?>" style="border:none; height:20px;"></td></tr>

    <tr>
        <td colspan="8" class="sig">Employee Signature: ___________________________</td>
        <td colspan="10" class="sig">Approved by (Name): ___________________________</td>
    </tr>
    <tr>
        <td colspan="8" class="sig">Date: <?= h($month_label) ?></td>
        <td colspan="10" class="sig">Approval Signature: ___________________________</td>
    </tr>
    <tr>
        <td colspan="8" class="sig"></td>
        <td colspan="10" class="sig">Date: ___________________________</td>
    </tr>
    <tr><td colspan="<?= $days_in_month + 3 ?>" style="border:none; height:10px;"></td></tr>
    <tr>
        <td colspan="<?= $days_in_month + 3 ?>" style="border:none; font-size:10px; color:#666; text-align:left;">
            Generated from AHSF HRIS on <?= date('d F Y, h:i A') ?>. Days follow the real calendar for <?= h($month_label) ?>.
        </td>
    </tr>
</table>

</body>
</html>
<?php
exit;
