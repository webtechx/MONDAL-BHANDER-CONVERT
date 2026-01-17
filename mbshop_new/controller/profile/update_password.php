<?php
require_once '../../config/conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit;
}

if (isset($_POST['change_password'])) {
    $userId = $_SESSION['user_id'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        header("Location: ../../account_settings?error=New passwords do not match");
        exit;
    }

    // Verify Old Password
    // Note: Use 'employee_id' as key to find user
    $sql = "SELECT password, password_view FROM employees WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $hash = $row['password'];

        // Verify hash or plain text (legacy support if hash is empty or old system)
        $verified = false;
        if (!empty($hash)) {
            if (password_verify($current_password, $hash)) {
                $verified = true;
            }
        } else {
             // Fallback to comparing plain text if hash not set (though not recommended, handling legacy data)
             if($row['password_view'] === $current_password) {
                 $verified = true;
             }
        }

        if ($verified) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update both hash and view field (as per user schema showing password_view column)
            // It is insecure to store password_view, but sticking to existing schema convention for now.
            $updateSql = "UPDATE employees SET password = ?, password_view = ? WHERE employee_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("ssi", $new_hash, $new_password, $userId);
            
            if ($updateStmt->execute()) {
                header("Location: ../../account_settings?success=Password updated successfully");
            } else {
                header("Location: ../../account_settings?error=Database error");
            }
        } else {
            header("Location: ../../account_settings?error=Incorrect current password");
        }
    } else {
        header("Location: ../../account_settings?error=User not found");
    }
} else {
    header("Location: ../../account_settings");
}
?>
