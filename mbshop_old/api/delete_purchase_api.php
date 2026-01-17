<?php
include_once '../db/conn.php';

class DeletePurchaseAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_purchase_files/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        if (!is_dir($this->target_dir) || !is_writable($this->target_dir)) {
            throw new Exception("Upload directory is not accessible");
        }
    }

    public function execute($vendor_purchase_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty(trim($vendor_purchase_id)) || !is_numeric($vendor_purchase_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Valid vendor purchase ID is required']);
        }

        mysqli_begin_transaction($this->conn);
        try {
            // Fetch purchase details
            $stmt = mysqli_prepare($this->conn, "SELECT bill_amount, paid_amount, bill_file, vendor_id, purchase_date 
                                                FROM vendor_purchase 
                                                WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $vendor_purchase_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$result) {
                throw new Exception("Record not found");
            }

            $bill_amount = floatval($result['bill_amount']);
            $paid_amount = floatval($result['paid_amount']);
            $bill_file = $result['bill_file'];
            $vendor_id = $result['vendor_id'];
            $purchase_date = $result['purchase_date'];

            // Delete files if they exist
            if (!empty($bill_file)) {
                $bill_files = json_decode($bill_file, true);
                if (is_array($bill_files)) {
                    foreach ($bill_files as $file) {
                        $file_path = $this->target_dir . $file;
                        if (file_exists($file_path) && is_writable($file_path)) {
                            unlink($file_path);
                        }
                    }
                }
            }

            // Delete vendor_payment records
            $this->conn->query("SET FOREIGN_KEY_CHECKS=0");
            $stmt = mysqli_prepare($this->conn, "DELETE FROM vendor_payment WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $vendor_purchase_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete payments: " . mysqli_error($this->conn));
            }
            $this->conn->query("SET FOREIGN_KEY_CHECKS=1");
            mysqli_stmt_close($stmt);

            // Delete purchase record
            $stmt = mysqli_prepare($this->conn, "DELETE FROM vendor_purchase WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $vendor_purchase_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete purchase: " . mysqli_error($this->conn));
            }
            mysqli_stmt_close($stmt);

            // Update vendor_due
            $stmt = mysqli_prepare($this->conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = ?");
            mysqli_stmt_bind_param($stmt, 's', $vendor_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $due_diff = $bill_amount - $paid_amount;
            if ($result) {
                $new_due_amount = $result['due_amount'] - $due_diff;
                $stmt = mysqli_prepare($this->conn, "UPDATE vendor_due SET due_amount = ? WHERE vendor_id = ?");
                mysqli_stmt_bind_param($stmt, 'ds', $new_due_amount, $vendor_id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to update vendor_due: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare($this->conn, "INSERT INTO vendor_due (vendor_id, due_amount) VALUES (?, ?)");
                $zero_due = 0;
                mysqli_stmt_bind_param($stmt, 'sd', $vendor_id, $zero_due);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to insert vendor_due: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt);
            }

            // Update daily_sale_report
            if ($paid_amount > 0) {
                $stmt = mysqli_prepare($this->conn, "SELECT total_vendor_payments FROM daily_sale_report WHERE report_date = ?");
                mysqli_stmt_bind_param($stmt, 's', $purchase_date);
                mysqli_stmt_execute($stmt);
                $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if ($result) {
                    $new_total = $result['total_vendor_payments'] - $paid_amount;
                    $stmt = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                        SET total_vendor_payments = ? 
                                                        WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, 'ds', $new_total, $purchase_date);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to update daily_sale_report: " . mysqli_error($this->conn));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $stmt = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_payments) 
                                                        VALUES (?, ?)");
                    $zero_payment = 0;
                    mysqli_stmt_bind_param($stmt, 'sd', $purchase_date, $zero_payment);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to insert daily_sale_report: " . mysqli_error($this->conn));
                    }
                    mysqli_stmt_close($stmt);
                }
            }
            
            // Update daily_sale_report for total_vendor_purchase
            if ($bill_amount > 0) {
                $stmt = mysqli_prepare($this->conn, "SELECT total_vendor_purchase FROM daily_sale_report WHERE report_date = ?");
                mysqli_stmt_bind_param($stmt, 's', $purchase_date);
                mysqli_stmt_execute($stmt);
                $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if ($result) {
                    $new_total_purchase = $result['total_vendor_purchase'] - $bill_amount;
                    $stmt = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                        SET total_vendor_purchase = ? 
                                                        WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, 'ds', $new_total_purchase, $purchase_date);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to update daily_sale_report total_vendor_purchase: " . mysqli_error($this->conn));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $stmt = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) 
                                                        VALUES (?, ?)");
                    $zero_purchase = 0;
                    mysqli_stmt_bind_param($stmt, 'sd', $purchase_date, $zero_purchase);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception("Failed to insert daily_sale_report total_vendor_purchase: " . mysqli_error($this->conn));
                    }
                    mysqli_stmt_close($stmt);
                }
            }
            mysqli_commit($this->conn);
            http_response_code(200);
            return json_encode(['status' => 'success', 'message' => 'Purchase deleted successfully']);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}