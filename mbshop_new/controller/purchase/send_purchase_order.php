<?php
require_once '../../config/conn.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $conn->begin_transaction();
    try {
        // Update Status to 'sent'
        $sql = "UPDATE purchase_orders SET status = 'sent', updated_at = NOW() WHERE purchase_orders_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if($stmt->execute()){
            // Log it
            $logSql = "INSERT INTO purchase_order_activity_logs (purchase_order_id, action, description, performed_by, created_at) VALUES (?, 'status_update', 'Status updated to Sent', 1, NOW())";
            $logStmt = $conn->prepare($logSql);
            $logStmt->bind_param("i", $id);
            $logStmt->execute();
            
            $conn->commit();
            header("Location: ../../purchase_orders?success=Marked as Sent successfully");
            exit;
        } else {
            throw new Exception("Update status failed");
        }

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../../purchase_orders?error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    header("Location: ../../purchase_orders");
    exit;
}
?>
