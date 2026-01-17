<?php
header("Access-Control-Allow-Methods: DELETE");

class DeleteCCTransactionAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($transaction_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($transaction_id) || !is_numeric($transaction_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing transaction_id']);
        }

        // Fetch transaction details
        $query = "SELECT `transaction_date`, `vendor_id`, `amount`, `transaction_type` FROM `cc_loan_management` WHERE `transaction_id` = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }
        mysqli_stmt_bind_param($stmt, "i", $transaction_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $transaction = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$transaction) {
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Transaction not found']);
        }

        $vendor_id = $transaction['vendor_id'];
        $transaction_date = $transaction['transaction_date'];
        $amount = $transaction['amount'];

        // Start transaction
        mysqli_begin_transaction($this->conn);

        try {
            // Delete from cc_loan_management
            $query = "DELETE FROM `cc_loan_management` WHERE `transaction_id` = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
            }
            mysqli_stmt_bind_param($stmt, "i", $transaction_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            // If vendor_id exists, handle vendor_payment and vendor_due
            if (!empty($vendor_id)) {
                // Delete from vendor_payment
                $query = "DELETE FROM `vendor_payment` WHERE `transaction_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "i", $transaction_id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                // Update vendor_due
                $query = "UPDATE `vendor_due` SET `due_amount` = `due_amount` + ? WHERE `vendor_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "di", $amount, $vendor_id);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                }
                mysqli_stmt_close($stmt);

                // Update or insert into daily_sale_report
                $query = "SELECT * FROM `daily_sale_report` WHERE `report_date` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "s", $transaction_date);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                }
                $result = mysqli_stmt_get_result($stmt);
                mysqli_stmt_close($stmt);

                if (mysqli_num_rows($result) == 0) {
                    // Insert new record into daily_sale_report with negative amount
                    $negative_amount = -$amount;
                    $query = "INSERT INTO `daily_sale_report` (`report_date`, `total_vendor_payments`) VALUES (?, ?)";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "sd", $transaction_date, $negative_amount);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    // Update existing record in daily_sale_report by subtracting amount
                    $query = "UPDATE `daily_sale_report` SET `total_vendor_payments` = `total_vendor_payments` - ? WHERE `report_date` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "ds", $amount, $transaction_date);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            // Commit transaction
            mysqli_commit($this->conn);
            http_response_code(200);
            return json_encode(['status' => 'success', 'message' => 'Transaction deleted successfully']);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            error_log('Delete transaction failed: ' . $e->getMessage());
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to delete transaction: ' . $e->getMessage()]);
        }
    }
}
?>