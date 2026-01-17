<?php
include __DIR__ . '/../../../config/conn.php';

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    // 1. Get Image to unlink
    $q = $conn->query("SELECT employee_image FROM employees WHERE employee_id=$id");
    if($r = $q->fetch_assoc()){
        if(!empty($r['employee_image'])){
            $path = __DIR__ . "/../../../uploads/employees/" . $r['employee_image'];
            if(file_exists($path)) unlink($path);
        }
    }

    // 2. Delete (Cascade will handle sub-tables if configured, otherwise we delete manually or rely on DB)
    // Assuming DB has ON DELETE CASCADE for addresses/bank
    // But to be safe if no FK, delete children first
    $conn->query("DELETE FROM employee_addresses WHERE employee_id=$id");
    $conn->query("DELETE FROM employee_bank_details WHERE employee_id=$id");

    $stmt = $conn->prepare("DELETE FROM employees WHERE employee_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: ../../../employees?success=Employee deleted successfully");
    } else {
        header("Location: ../../../employees?error=Failed to delete employee: " . $conn->error);
    }
    exit;
} else {
    header("Location: ../../../employees?error=Invalid request");
    exit;
}
