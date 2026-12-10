<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Only administrators can access this dashboard.
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrator permission required.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AHSF HRIS Dashboard</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="container">

    <header class="header">
        <h1>Albarka Health Spring Foundation</h1>
        <p>Human Resource Information System</p>
    </header>

    <nav class="navbar">
        <a href="dashboard.php">Dashboard</a>
        <a href="employees.php">Employees</a>
        <a href="departments.php">Departments</a>
        <a href="attendance.php">Attendance</a>
        <a href="leave.php">Leave Management</a>
        <a href="logout.php">Logout</a>
    </nav>

    <section class="card">
        <h2>Welcome, <?php
            echo htmlspecialchars($_SESSION['username']);
        ?>!</h2>

        <p>You are logged in to the AHSF HRIS administrator dashboard.</p>
    </section>

    <section class="dashboard-grid">

        <div class="stat-card">
            <h3>Total Staff</h3>
            <p>27</p>
        </div>

        <div class="stat-card">
            <h3>Departments</h3>
            <p>--</p>
        </div>

        <div class="stat-card">
            <h3>Attendance</h3>
            <p>--</p>
        </div>

        <div class="stat-card">
            <h3>Leave Requests</h3>
            <p>--</p>
        </div>

    </section>

    <footer class="footer">
        &copy; <?php echo date('Y'); ?>
        Albarka Health Spring Foundation. All rights reserved.
    </footer>

</div>

</body>
</html>