<?php

/**
* AHSF HRIS ACTIVITY LOGGER
*
* Records user activities for administrative
* and management monitoring.
*/

function log_activity(
    $conn,
    $action,
    $details = '',
    $employee_id = null
) {
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role'])
    ) {
        return false;
    }

    $user_id = (int) $_SESSION['user_id'];

    $employee_id = ($employee_id !== null)
        ? (int) $employee_id
        : null;

    $action = trim($action);
    $details = trim($details);

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    if ($action === '') {
        return false;
    }

    $stmt = $conn->prepare("
        INSERT INTO activity_logs
        (
            user_id,
            employee_id,
            action,
            details,
            ip_address
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        error_log("Activity logger error: " . $conn->error);
        return false;
    }

    $stmt->bind_param(
        "iisss",
        $user_id,
        $employee_id,
        $action,
        $details,
        $ip_address
    );

    $success = $stmt->execute();

    if (!$success) {
        error_log("Activity log insert failed: " . $stmt->error);
    }

    $stmt->close();

    return $success;
}