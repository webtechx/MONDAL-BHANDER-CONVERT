<?php
require_once '../../../config/conn.php';

if (isset($_GET['id'])) {
    $vendor_id = intval($_GET['id']);
    
    if($vendor_id <= 0){
        header("Location: ../../../vendors?error=Invalid Vendor ID");
        exit;
    }

    $conn->begin_transaction();

    try {
        // Delete child records first (if no CASCADE ON DELETE in DB)
        $conn->query("DELETE FROM vendors_addresses WHERE vendor_id = $vendor_id");
        $conn->query("DELETE FROM vendors_bank_accounts WHERE vendor_id = $vendor_id");
        $conn->query("DELETE FROM vendors_contacts WHERE vendor_id = $vendor_id");
        $conn->query("DELETE FROM vendors_remarks WHERE vendor_id = $vendor_id");


        // Delete Main Record
        $sql = "DELETE FROM vendors_listing WHERE vendor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $vendor_id);
        
        if ($stmt->execute()) {
             $conn->commit();
             header("Location: ../../../vendors?success=Vendor deleted successfully");
             exit;
        } else {
             throw new Exception("Error deleting vendor");
        }
        $stmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../../../vendors?error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    header("Location: ../../../vendors");
    exit;
}
?>
