<?php
include_once '../db/conn.php'; // Include your database configuration file
header("Access-Control-Allow-Methods: GET");

class GetAllPaymentsAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($from_date = '', $to_date = '', $vendor_id = '') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Base query with LEFT JOIN to vendor_master and transaction_modes
        $query = "SELECT vp.`vendor_payment_id`, vp.`vendor_id`, vp.`vendor_purchase_id`, vp.`tnx_date`, vp.`tnx_amount`, 
                        vp.`trans_mode_id`, vp.`tnx_remarks`, vp.`tnx_file`, vm.`vendor_name`, tm.`mode_name` AS tnx_mode_name
                  FROM `vendor_payment` vp
                  LEFT JOIN `vendor_master` vm ON vp.`vendor_id` = vm.`vendor_id`
                  LEFT JOIN `transaction_modes` tm ON vp.`trans_mode_id` = tm.`trans_mode_id`
                  WHERE 1=1";

        $params = [];
        $types = "";

        // Trim input parameters
        $from_date = trim($from_date);
        $to_date = trim($to_date);
        $vendor_id = trim($vendor_id);

        // Handle vendor_id filter
        if ($vendor_id !== '' && $vendor_id !== ' ' && is_numeric($vendor_id)) {
            $query .= " AND vp.`vendor_id` = ?";
            $params[] = $vendor_id;
            $types .= "i";
        }

        // Handle date filters
        if ($from_date !== '' && $from_date !== ' ' && $to_date !== '' && $to_date !== ' ') {
            // Both dates provided: fetch records within date range
            if (strtotime($from_date) > strtotime($to_date)) {
                $temp = $from_date;
                $from_date = $to_date;
                $to_date = $temp;
            }
            $query .= " AND vp.`tnx_date` >= ?";
            $params[] = $from_date;
            $types .= "s";

            $query .= " AND vp.`tnx_date` <= ?";
            $params[] = $to_date;
            $types .= "s";
        } elseif ($from_date !== '' && $from_date !== ' ') {
            // Only from_date provided: fetch records on or after from_date
            $query .= " AND vp.`tnx_date` >= ?";
            $params[] = $from_date;
            $types .= "s";
        } elseif ($to_date !== '' && $to_date !== ' ') {
            // Only to_date provided: fetch records on or before to_date
            $query .= " AND vp.`tnx_date` <= ?";
            $params[] = $to_date;
            $types .= "s";
        }
        // If both are empty or spaces, no date filter is applied (fetch all records)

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

        $payments = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $payments[] = [
                'vendor_payment_id' => $row['vendor_payment_id'],
                'vendor_name' => $row['vendor_name'],
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'tnx_date' => $row['tnx_date'],
                'tnx_amount' => number_format(floatval($row['tnx_amount']), 2, '.', ''),
                'tnx_mode_name' => $row['tnx_mode_name'],
                'tnx_remarks' => $row['tnx_remarks'],
                'tnx_file' => $row['tnx_file']
            ];
        }

        mysqli_stmt_close($stmt);
        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $payments,
            'total_records' => count($payments),
            'from_date_used' => $from_date !== '' && $from_date !== ' ' ? $from_date : 'all',
            'to_date_used' => $to_date !== '' && $to_date !== ' ' ? $to_date : 'all',
            'vendor_id_used' => $vendor_id !== '' && $vendor_id !== ' ' ? $vendor_id : 'all'
        ]);
    }
}