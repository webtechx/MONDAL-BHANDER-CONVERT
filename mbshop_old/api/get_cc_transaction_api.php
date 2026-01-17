<?php
header("Access-Control-Allow-Methods: GET");

class GetCCTransactionAPI {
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

        $query = "SELECT clm.`transaction_id`, clm.`transaction_date`, clm.`vendor_id`, clm.`description`, 
                        clm.`transaction_type`, clm.`trans_mode_id`, clm.`cheque_no`, clm.`amount`, clm.`status`, 
                        vm.`vendor_name`,
                        tm.`mode_name`
                  FROM `cc_loan_management` clm
                  LEFT JOIN `vendor_master` vm ON clm.`vendor_id` = vm.`vendor_id`
                LEFT JOIN `transaction_modes` tm ON clm.`trans_mode_id` = tm.`trans_mode_id`
                  WHERE clm.`transaction_id` = ?";

        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }

        mysqli_stmt_bind_param($stmt, "i", $transaction_id);
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query execution failed']);
        }

        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            error_log('Get result failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        if ($row = mysqli_fetch_assoc($result)) {
            // Add status_label based on status value
            $status_value = (int)$row['status'];
            $status_label = ($status_value === 1) ? 'Approved' : 'Processing';

            $transaction = [
                'transaction_id' => $row['transaction_id'],
                'transaction_date' => $row['transaction_date'],
                'vendor_id' => $row['vendor_id'],
                'description' => $row['description'],
                'transaction_type' => $row['transaction_type'],
                'trans_mode_id' => $row['trans_mode_id'],
                'mode_name' => $row['mode_name'],
                'cheque_no' => $row['cheque_no'],
                'amount' => number_format(floatval($row['amount']), 2, '.', ''),

            ];

            mysqli_stmt_close($stmt);
            http_response_code(200);
            return json_encode(['status' => 'success', 'data' => $transaction]);
        }

        mysqli_stmt_close($stmt);
        http_response_code(404);
        return json_encode(['status' => 'error', 'message' => 'Transaction not found']);
    }
}
?>