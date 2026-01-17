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
        $trans_mode_id = trim($data['trans_mode_id'] ?? '');
        $cheque_no = trim($data['cheque_no'] ?? '');
        $amount = trim($data['amount'] ?? '');

        // Validation checks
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

        // Fetch old transaction details
        $query = "SELECT vendor_id, amount, transaction_date FROM `cc_loan_management` WHERE `transaction_id` = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }
        mysqli_stmt_bind_param($stmt, "i", $transaction_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $old_data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$old_data) {
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Transaction not found']);
        }

        $old_vendor_id = $old_data['vendor_id'] ?? '';
        $old_amount = $old_data['amount'];
        $old_transaction_date = $old_data['transaction_date'];

        // Determine status based on cheque_no
        $status = (!empty($cheque_no) && $cheque_no != '0') ? 0 : 1;

        // Start transaction
        mysqli_begin_transaction($this->conn);

        try {
            // Update cc_loan_management
            $query = "UPDATE `cc_loan_management` SET 
                        `transaction_date` = ?, `vendor_id` = ?, `description` = ?, 
                        `transaction_type` = ?, `trans_mode_id` = ?, `cheque_no` = ?, 
                        `amount` = ?, `status` = ? 
                      WHERE `transaction_id` = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
            }
            $vendor_id_db = $vendor_id ?: null; // Convert empty string to NULL
            mysqli_stmt_bind_param($stmt, "sisssidi", $transaction_date, $vendor_id_db, $description, $transaction_type, $trans_mode_id, $cheque_no, $amount, $status, $transaction_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            // Handle vendor_payment and vendor_due
            if (!empty($vendor_id)) {
                // Prepare remarks for vendor_payment
                $tnx_remarks = $description;
                if (!empty($cheque_no)) {
                    $tnx_remarks = "Cheque No. : " . $cheque_no . " / " . $description;
                }

                // Check if vendor_payment exists
                $query = "SELECT vendor_payment_id, vendor_id, tnx_amount, tnx_date FROM `vendor_payment` WHERE `transaction_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "i", $transaction_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $vp_data = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($vp_data) {
                    // Update vendor_payment
                    $query = "UPDATE `vendor_payment` SET 
                                `vendor_id` = ?, `tnx_date` = ?, `tnx_amount` = ?, 
                                `trans_mode_id` = ?, `tnx_remarks` = ? 
                              WHERE `transaction_id` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "isdisi", $vendor_id, $transaction_date, $amount, $trans_mode_id, $tnx_remarks, $transaction_id);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    // Insert new vendor_payment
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

                // Revert old vendor_due if old_vendor_id exists
                if (!empty($old_vendor_id)) {
                    $query = "UPDATE `vendor_due` SET `due_amount` = `due_amount` + ? WHERE `vendor_id` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "di", $old_amount, $old_vendor_id);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);
                }

                // Deduct new amount from vendor_due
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

                // Adjust daily_sale_report for old transaction date
                if ($old_transaction_date != $transaction_date || $old_amount != $amount) {
                    $query = "SELECT * FROM `daily_sale_report` WHERE `report_date` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "s", $old_transaction_date);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    mysqli_stmt_close($stmt);

                    if (mysqli_num_rows($result) > 0) {
                        $query = "UPDATE `daily_sale_report` SET `total_vendor_payments` = `total_vendor_payments` - ? WHERE `report_date` = ?";
                        $stmt = mysqli_prepare($this->conn, $query);
                        if (!$stmt) {
                            throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                        }
                        mysqli_stmt_bind_param($stmt, "ds", $old_amount, $old_transaction_date);
                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                        }
                        mysqli_stmt_close($stmt);
                    }
                }

                // Update daily_sale_report for new transaction date
                $query = "SELECT * FROM `daily_sale_report` WHERE `report_date` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "s", $transaction_date);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                mysqli_stmt_close($stmt);

                if (mysqli_num_rows($result) == 0) {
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
            } else {
                // If vendor_id is empty, remove vendor_payment and revert vendor_due
                $query = "SELECT vendor_id, tnx_amount, tnx_date FROM `vendor_payment` WHERE `transaction_id` = ?";
                $stmt = mysqli_prepare($this->conn, $query);
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                }
                mysqli_stmt_bind_param($stmt, "i", $transaction_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $vp_data = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($vp_data) {
                    $vp_vendor_id = $vp_data['vendor_id'];
                    $vp_amount = $vp_data['tnx_amount'];
                    $vp_tnx_date = $vp_data['tnx_date'];

                    // Revert vendor_due
                    $query = "UPDATE `vendor_due` SET `due_amount` = `due_amount` + ? WHERE `vendor_id` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "di", $vp_amount, $vp_vendor_id);
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                    }
                    mysqli_stmt_close($stmt);

                    // Delete vendor_payment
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

                    // Revert daily_sale_report
                    $query = "SELECT * FROM `daily_sale_report` WHERE `report_date` = ?";
                    $stmt = mysqli_prepare($this->conn, $query);
                    if (!$stmt) {
                        throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                    }
                    mysqli_stmt_bind_param($stmt, "s", $vp_tnx_date);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    mysqli_stmt_close($stmt);

                    if (mysqli_num_rows($result) > 0) {
                        $query = "UPDATE `daily_sale_report` SET `total_vendor_payments` = `total_vendor_payments` - ? WHERE `report_date` = ?";
                        $stmt = mysqli_prepare($this->conn, $query);
                        if (!$stmt) {
                            throw new Exception('Prepare failed: ' . mysqli_error($this->conn));
                        }
                        mysqli_stmt_bind_param($stmt, "ds", $vp_amount, $vp_tnx_date);
                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
                        }
                        mysqli_stmt_close($stmt);
                    }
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