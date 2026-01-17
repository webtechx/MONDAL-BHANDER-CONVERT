<?php
header("Access-Control-Allow-Methods: POST");

class CreateCCTransactionAPI {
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
        $transaction_date = trim($data['transaction_date'] ?? '');
        $vendor_id = trim($data['vendor_id'] ?? '');
        $description = trim($data['description'] ?? '');
        $transaction_type = trim($data['transaction_type'] ?? '');
        $trans_mode_id = trim($data['trans_mode_id'] ?? '');
        $cheque_no = trim($data['cheque_no'] ?? '');
        $amount = trim($data['amount'] ?? '');

        // Validation checks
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
        if (empty($trans_mode_id) || !is_numeric($trans_mode_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing trans_mode_id']);
        }
        if (empty($amount) || !is_numeric($amount) || $amount <= 0) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid or missing amount']);
        }
        if ($vendor_id !== '' && !is_numeric($vendor_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid vendor_id']);
        }

        // Validate trans_mode_id based on transaction_type
        $valid_modes = [];
        if ($transaction_type === 'Debit') {
            $valid_modes = $this->getTransactionModeIds(['Cheque', 'Bank Charges']);
        } elseif ($transaction_type === 'Credit') {
            $valid_modes = $this->getTransactionModeIds(['Google Pay', 'Cash']);
        }
        if (!in_array($trans_mode_id, $valid_modes)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid trans_mode_id for the selected transaction_type']);
        }

        // Validate cheque_no for Cheque transactions
        $cheque_mode_id = $this->getTransactionModeIds(['Cheque'])[0] ?? null;
        if ($trans_mode_id == $cheque_mode_id && (empty($cheque_no) || $cheque_no == '0')) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Cheque No. is required for Cheque transactions']);
        }

        // Determine status based on cheque_no
        $status = (!empty($cheque_no) && $cheque_no != '0') ? 0 : 1;

        // Start transaction
        mysqli_begin_transaction($this->conn);

        try {
            // Insert into cc_loan_management
            $query = "INSERT INTO `cc_loan_management` (`transaction_date`, `vendor_id`, `description`, `transaction_type`, `trans_mode_id`, `cheque_no`, `amount`, `status`) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($this->conn, $query);
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
            }
            $vendor_id = $vendor_id ?: null; // Convert empty string to NULL
            mysqli_stmt_bind_param($stmt, "sisssidi", $transaction_date, $vendor_id, $description, $transaction_type, $trans_mode_id, $cheque_no, $amount, $status);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
            }
            $transaction_id = mysqli_insert_id($this->conn);
            mysqli_stmt_close($stmt);

            // If vendor_id is provided, update vendor_payment and vendor_due
            if (!empty($vendor_id)) {
                // Prepare remarks for vendor_payment
                $tnx_remarks = $description;
                if (!empty($cheque_no)) {
                    $tnx_remarks = "Cheque No. : " . $cheque_no . " / " . $description;
                }

                // Insert into vendor_payment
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

                // Update vendor_due
                $query = "UPDATE `vendor_due` SET `due_amount` = `due_amount` - ? WHERE `vendor_id` = ?";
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
                    mysqli_stmt_bind_param($stmt, "ds", $amount, $transaction_date);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            // Commit transaction
            mysqli_commit($this->conn);
            http_response_code(201);
            return json_encode(['status' => 'success', 'message' => 'Transaction created successfully', 'transaction_id' => $transaction_id]);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            error_log('Create transaction failed: ' . $e->getMessage());
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to create transaction: ' . $e->getMessage()]);
        }
    }

    private function getTransactionModeIds($mode_names) {
        $ids = [];
        if (empty($mode_names)) {
            return $ids;
        }

        $placeholders = implode(',', array_fill(0, count($mode_names), '?'));
        $query = "SELECT trans_mode_id FROM transaction_modes WHERE mode_name IN ($placeholders)";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            return $ids; // Silently handle error to avoid breaking validation
        }

        $types = str_repeat('s', count($mode_names));
        $params = [];
        foreach ($mode_names as $name) {
            $params[] = $name;
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $ids[] = $row['trans_mode_id'];
        }
        mysqli_stmt_close($stmt);
        return $ids;
    }
}
?>