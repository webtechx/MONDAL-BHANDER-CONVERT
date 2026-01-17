<?php
ob_start(); // Start output buffering
include_once("./db/conn.php");
session_start();

error_log("logout.php started for session admin_id: " . ($_SESSION['admin_id'] ?? 'none'));

if (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
    // Clear remember_token from cookie and database
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, "/", "", false, true);
        error_log("Cleared remember_token cookie for admin_id: $admin_id");
    }

    $stmt = $conn->prepare("UPDATE admin SET remember_token = NULL, token_exp_time = NULL, verify_otp = NULL, otp_exp_time = NULL WHERE id = ?");
    if ($stmt === false) {
        error_log("Logout query preparation failed: " . $conn->error);
    } else {
        $stmt->bind_param("i", $admin_id);
        if ($stmt->execute()) {
            error_log("Cleared database tokens for admin_id: $admin_id");
        } else {
            error_log("Logout query execution failed: " . $stmt->error);
        }
        $stmt->close();
    }
    
    // Clear session
    session_unset();
    session_destroy();
    error_log("Session destroyed for admin_id: $admin_id");
}

// Redirect to index.php
header("Location: index.php");
ob_end_flush();
exit();
?>