<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

if (isset($_POST['approved_cheque_status'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id']);
        $source_table = mysqli_real_escape_string($conn, $_POST['source_table']);

        // Validate source_table
        if (!in_array($source_table, ['cc_loan_management', 'current_account_management', 'account_management_saveings', 'account_management_ppf'])) {
            throw new Exception("Invalid source table!");
        }

        // Validate transaction exists and is in pending status
        $query = mysqli_query($conn, "SELECT status FROM $source_table WHERE transaction_id = '$transaction_id'");
        if (mysqli_num_rows($query) == 0) {
            throw new Exception("Transaction not found!");
        }
        $row = mysqli_fetch_assoc($query);
        if ($row['status'] != 0) {
            throw new Exception("Transaction is not in pending status!");
        }

        // Update status to approved
        $update_query = "UPDATE $source_table SET status = 1 WHERE transaction_id = '$transaction_id'";
        if (!mysqli_query($conn, $update_query)) {
            throw new Exception("Failed to approve cheque: " . mysqli_error($conn));
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: dashboard.php?msg=Cheque Passing Approved");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: dashboard.php?msg=Error: " . $e->getMessage());
    }
    exit();
}

if (isset($_POST['return_cheque_status'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id']);
        $source_table = mysqli_real_escape_string($conn, $_POST['source_table']);

        // Validate source_table
        if (!in_array($source_table, ['cc_loan_management', 'current_account_management' , 'account_management_saveings', 'account_management_ppf'])) {
            throw new Exception("Invalid source table!");
        }

        // Fetch transaction details
        $query = mysqli_query($conn, "SELECT vendor_id, amount, transaction_date, status FROM $source_table WHERE transaction_id = '$transaction_id'");
        if (mysqli_num_rows($query) == 0) {
            throw new Exception("Transaction not found!");
        }
        $transaction = mysqli_fetch_assoc($query);
        if ($transaction['status'] == 2) {
            throw new Exception("Cheque is already returned!");
        }

        $vendor_id = $transaction['vendor_id'];
        $amount = $transaction['amount'];
        $transaction_date = $transaction['transaction_date'];

        // Fetch vendor_payment details
        $vp_query = mysqli_query($conn, "SELECT vendor_id, tnx_amount, tnx_date FROM vendor_payment WHERE transaction_id = '$transaction_id'");
        if (mysqli_num_rows($vp_query) == 0) {
            throw new Exception("Associated vendor payment not found!");
        }
        $vp_result = mysqli_fetch_assoc($vp_query);
        $vp_vendor_id = $vp_result['vendor_id'];
        $vp_amount = $vp_result['tnx_amount'];
        $vp_tnx_date = $vp_result['tnx_date'];

        // Update vendor_due
        if (!empty($vp_vendor_id)) {
            $sql = "UPDATE vendor_due SET due_amount = due_amount + '$vp_amount' WHERE vendor_id = '$vp_vendor_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update vendor due: " . mysqli_error($conn));
            }
        }

        // Update daily_sale_report
        $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$vp_tnx_date'");
        if (mysqli_num_rows($check_existing) > 0) {
            $sql = "UPDATE daily_sale_report 
                    SET total_vendor_payments = total_vendor_payments - '$vp_amount' 
                    WHERE report_date = '$vp_tnx_date'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
            }
        }

        // Delete vendor_payment record
        $sql = "DELETE FROM vendor_payment WHERE transaction_id = '$transaction_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to delete vendor payment: " . mysqli_error($conn));
        }

        // Update status to returned
        $sql = "UPDATE $source_table SET status = 2 WHERE transaction_id = '$transaction_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update cheque status: " . mysqli_error($conn));
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: dashboard.php?msg=Cheque Returned");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: dashboard.php?msg=Error: " . $e->getMessage());
    }
    exit();
}
?>