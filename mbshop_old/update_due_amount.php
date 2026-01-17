<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && 
    isset($_POST['vendor_due_id']) && 
    isset($_POST['due_amount'])) {
    
    $vendor_due_id = intval($_POST['vendor_due_id']);
    $due_amount = floatval($_POST['due_amount']);

    $sql = "UPDATE vendor_due 
            SET due_amount = ?, 
                outstanding_update = 1 
            WHERE vendor_due_id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        die("Database error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "di", $due_amount, $vendor_due_id);

    if (mysqli_stmt_execute($stmt)) {
        echo "success";
    } else {
        echo "Database update failed: " . mysqli_stmt_error($stmt);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    echo "Invalid request!";
}
?>