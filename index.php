<?php
/**
 * AHSF-HRIS - Main Entry Point
 */
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: modules/management/dashboard.php');
    exit;
}

// Otherwise show login
header('Location: login.php');
exit;
?>
