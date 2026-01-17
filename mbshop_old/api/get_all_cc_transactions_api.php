<?php
header("Access-Control-Allow-Methods: GET");

class GetAllCCTransactionsAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($from_date = '', $to_date = '', $vendor_id = '') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Base query with join to vendor_master
        $query = "SELECT clm.`transaction_id`, clm.`transaction_date`, clm.`vendor_id`, clm.`description`, 
                        clm.`transaction_type`, clm.`cheque_no`, clm.`amount`, clm.`status`, 
                        vm.`vendor_name`,
                        tm.`mode_name`
                  FROM `cc_loan_management` clm
                  LEFT JOIN `vendor_master` vm ON clm.`vendor_id` = vm.`vendor_id`
                  LEFT JOIN `transaction_modes` tm ON clm.`trans_mode_id` = tm.`trans_mode_id`
                  WHERE 1=1";

        $params = [];
        $types = "";

        // Trim input parameters
        $from_date = trim($from_date);
        $to_date = trim($to_date);
        $vendor_id = trim($vendor_id);

        // Handle vendor_id filter
        if ($vendor_id !== '' && $vendor_id !== ' ' && is_numeric($vendor_id)) {
            $query .= " AND clm.`vendor_id` = ?";
            $params[] = $vendor_id;
            $types .= "i";
        }

        // Handle date filters
        if ($from_date !== '' && $from_date !== ' ' && $to_date !== '' && $to_date !== ' ') {
            if (strtotime($from_date) > strtotime($to_date)) {
                $temp = $from_date;
                $from_date = $to_date;
                $to_date = $temp;
            }
            $query .= " AND clm.`transaction_date` >= ?";
            $params[] = $from_date;
            $types .= "s";
            $query .= " AND clm.`transaction_date` <= ?";
            $params[] = $to_date;
            $types .= "s";
        } elseif ($from_date !== '' && $from_date !== ' ') {
            $query .= " AND clm.`transaction_date` >= ?";
            $params[] = $from_date;
            $types .= "s";
        } elseif ($to_date !== '' && $to_date !== ' ') {
            $query .= " AND clm.`transaction_date` <= ?";
            $params[] = $to_date;
            $types .= "s";
        }

        // Order by transaction_date and transaction_id descending
        $query .= " ORDER BY clm.`transaction_date` DESC, clm.`transaction_id` DESC";

        // Prepare and execute the query
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }

        if (!empty($params)) {
            if (!mysqli_stmt_bind_param($stmt, $types, ...$params)) {
                error_log('Bind failed: ' . mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                http_response_code(500);
                return json_encode(['status' => 'error', 'message' => 'Failed to bind parameters']);
            }
        }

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

        $transactions = [];
        while ($row = mysqli_fetch_assoc($result)) {
            // Add status_label based on status value
            $status_value = (int)$row['status'];
            $status_label = ($status_value === 1) ? 'Approved' : 'Processing';

            // Format display_description based on vendor_name and cheque_no
            $vendor_name = $row['vendor_name'] ?? '';
            $cheque_no = $row['cheque_no'] ?? '';
            $description = $row['description'] ?? '';
            if (!empty($cheque_no) && !empty($vendor_name)) {
                $display_description = $vendor_name . " / Cheque No. : " . $cheque_no . " / " . $description;
            } elseif (!empty($cheque_no)) {
                $display_description = "Cheque No. : " . $cheque_no . " / " . $description;
            } else {
                $display_description = ($vendor_name ? $vendor_name . " / " : '') . $description;
            }

            $transactions[] = [
                'transaction_id' => $row['transaction_id'],
                'transaction_date' => $row['transaction_date'],
                'vendor_id' => $row['vendor_id'],
                'vendor_name' => $vendor_name,
                'description' => $description,
                'display_description' => $display_description,
                'transaction_type' => $row['transaction_type'],
                'mode_name' => $row['mode_name'],
                'cheque_no' => $cheque_no,
                'amount' => number_format(floatval($row['amount']), 2, '.', ''),
                'status' => $status_value,
                'status_label' => $status_label
            ];
        }

        mysqli_stmt_close($stmt);
        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $transactions,
            'total_records' => count($transactions),
            'from_date_used' => $from_date !== '' && $from_date !== ' ' ? $from_date : 'all',
            'to_date_used' => $to_date !== '' && $to_date !== ' ' ? $to_date : 'all',
            'vendor_id_used' => $vendor_id !== '' && $vendor_id !== ' ' ? $vendor_id : 'all'
        ]);
    }
}
?>