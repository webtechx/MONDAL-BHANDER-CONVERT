<?php
header("Access-Control-Allow-Methods: POST");

class UpdateCCTransactionAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($data) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Validate input data
        $transaction_id = trim($data['transaction_id'] ?? '');
        $transaction_date = trim($data['transaction_date'] ?? '');
        $vendor_id = trim($data['vendor_id'] ?? '');
        $description = trim($data['description'] ?? '');
        $transaction_type = trim($data['transaction_type'] ?? '');
        $cheque_no = trim($data['cheque_no'] ?? '');
        $amount = trim($data['amount'] ?? '');

        if (empty($transaction_id) || !is_numeric($transaction_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing transaction_id']);
        }
        if (empty($transaction_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $transaction_date)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing transaction_date']);
        }
        if (empty($description)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Description is required']);
        }
        if (!in_array($transaction_type, ['Debit', 'Credit'])) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid transaction_type']);
        }
        if (empty($amount) || !is_numeric($amount) || $amount <= 0) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing amount']);
        }
        if ($vendor_id !== '' && !is_numeric($vendor_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid vendor_id']);
        }

        // Fetch old amount
        $query = "SELECT `amount` AS old_amount FROM `cc_loan_management` WHERE `transaction_id` = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }
        mysqli_stmt_bind_param($stmt, "i", $transaction_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $old_amount = mysqli_fetch_assoc($result)['old_amount'] ?? 0;
        mysqli_stmt_close($stmt);

        if ($old_amount === 0) {
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Transaction not found']);
        }

        // Start transaction
        mysqli_begin_transaction($this->conn);

        try {
            // Update cc_loan_management
            $query = "UPDATE `cc_loan_management` SET 
                        `transaction_date` = ?, `vendor_id` = ?, `description` = ?, 
                        `transaction_type` = ?, `cheque_no` = ?, `amount` = ? 
                      WHERE `transaction_id` = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
            }
            mysqli_stmt_bind_param($stmt, "sisssdi", $transaction_date, $vendor_id, $description, $transaction_type, $cheque_no, $amount, $transaction_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            // If vendor_id is provided, update vendor_payment and vendor_due
            if (!empty($vendor_id)) {
                $trans_mode_id = 3; // Hardcoded for Cheque
                $tnx_remarks = $description;
                if (!empty($cheque_no)) {
                    $tnx_remarks = "Cheque No. : " . $cheque_no . " / " . $description;
                }

                // Check if vendor_payment exists
                $query = "SELECT COUNT(*) AS count FROM `vendor_payment` WHERE `transaction_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $transaction_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $exists = mysqli_fetch_assoc($result)['count'] > 0;
                mysqli_stmt_close($stmt);

                if ($exists) {
                    // Update vendor_payment
                    $query = "UPDATE `vendor_payment` SET 
                                `tnx_date` = ?, `tnx_amount` = ?, `tnx_remarks` = ? 
                              WHERE `transaction_id` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "sdsi", $transaction_date, $amount, $tnx_remarks, $transaction_id);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    // Insert vendor_payment
                    $query = "INSERT INTO `vendor_payment` (`vendor_id`, `tnx_date`, `tnx_amount`, `trans_mode_id`, `tnx_remarks`, `transaction_id`) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "isdisi", $vendor_id, $transaction_date, $amount, $trans_mode_id, $tnx_remarks, $transaction_id);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }

                // Update vendor_due
                $amount_difference = $amount - $old_amount;
                $query = "UPDATE `vendor_due` SET `due_amount` = `due_amount` + ? WHERE `vendor_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "di", $amount_difference, $vendor_id);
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
                    // Insert new record into daily_sale_report
                    $query = "INSERT INTO `daily_sale_report` (`report_date`, `total_vendor_payments`) VALUES (?, ?)";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "sd", $transaction_date, $amount);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    // Update existing record in daily_sale_report
                    $query = "UPDATE `daily_sale_report` SET `total_vendor_payments` = `total_vendor_payments` + ? WHERE `report_date` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "ds", $amount_difference, $transaction_date);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            // Commit transaction
            mysqli_commit($this->conn);
            http_response_code(200);
            return json_encode(['status' => 'success', 'message' => 'Transaction updated successfully']);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            error_log('Update transaction failed: ' . $e->getMessage());
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to update transaction: ' . $e->getMessage()]);
        }
    }
}
?>