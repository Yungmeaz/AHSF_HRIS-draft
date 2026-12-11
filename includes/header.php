<?php
/**
 * Shared Header - AHSF-HRIS
 * Role-aware navigation based on actual user roles
 * Roles: admin, hr, finance, supervisor, viewer, employee, management
 */

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Basic auth check - redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'employee';
$username = $_SESSION['username'] ?? 'User';
$pageTitle = $pageTitle ?? 'AHSF-HRIS';

// Determine base path for relative links (works whether in root or modules)
$base = (strpos($_SERVER['PHP_SELF'], '/modules/') !== false) ? '../../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - AHSF-HRIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <style>
        .navbar-brand { font-weight: 600; }
        .role-badge { font-size: 0.75rem; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= $base ?>modules/management/dashboard.php">AHSF-HRIS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/management/dashboard.php">Dashboard</a>
                </li>

                <?php if (in_array($role, ['admin', 'hr', 'management'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Employees</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= $base ?>modules/employees/">View Employees</a></li>
                        <?php if (in_array($role, ['admin', 'hr'])): ?>
                        <li><a class="dropdown-item" href="<?= $base ?>modules/employees/add.php">Add Employee</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/attendance/">Attendance</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/leave/">Leave</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/timesheets/">Timesheets</a>
                </li>

                <?php if (in_array($role, ['admin', 'hr', 'finance', 'management'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/contracts/">Contracts</a>
                </li>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'hr'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= $base ?>modules/qualifications/">Qualifications</a>
                </li>
                <?php endif; ?>

                <?php if ($role === 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Admin</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= $base ?>modules/management/users.php">Users</a></li>
                        <li><a class="dropdown-item" href="<?= $base ?>modules/management/departments.php">Departments</a></li>
                        <li><a class="dropdown-item" href="<?= $base ?>modules/management/activity_logs.php">Activity Logs</a></li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center">
                <span class="navbar-text text-white me-3">
                    <?= htmlspecialchars($username) ?>
                    <span class="badge bg-light text-primary role-badge ms-1"><?= htmlspecialchars(ucfirst($role)) ?></span>
                </span>
                <a href="<?= $base ?>logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>
<div class="container mt-4">
