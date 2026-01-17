<?php
ob_start(); // Start output buffering to capture stray output
include_once '../db/conn.php'; // Include database configuration

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // Allow CORS for Flutter
header("Access-Control-Allow-Methods: GET");

class GetAllPurchasesAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($from_date = '', $to_date = '', $vendor_id = '') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Base query
        $query = "SELECT vp.vendor_purchase_id, vm.vendor_name, vp.purchase_date, vp.bill_no, vp.bill_amount, 
                        vp.paid_amount, vp.due_amount, vp.status, vp.remarks, vp.bill_file, 
                        bt.bill_type_name
                  FROM vendor_purchase vp
                  LEFT JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id
                  LEFT JOIN bill_type_master bt ON vp.bill_type_id = bt.bill_type_id
                  WHERE 1=1";

        $params = [];
        $types = "";

        // Trim input parameters
        $from_date = trim($from_date);
        $to_date = trim($to_date);
        $vendor_id = trim($vendor_id);

        // Handle vendor_id filter
        if ($vendor_id !== '' && $vendor_id !== ' ' && is_numeric($vendor_id)) {
            $query .= " AND vp.vendor_id = ?";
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
            $query .= " AND vp.purchase_date >= ?";
            $params[] = $from_date;
            $types .= "s";
            $query .= " AND vp.purchase_date <= ?";
            $params[] = $to_date;
            $types .= "s";
        } elseif ($from_date !== '' && $from_date !== ' ') {
            $query .= " AND vp.purchase_date >= ?";
            $params[] = $from_date;
            $types .= "s";
        } elseif ($to_date !== '' && $to_date !== ' ') {
            $query .= " AND vp.purchase_date <= ?";
            $params[] = $to_date;
            $types .= "s";
        }

        // Prepare and execute the query
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Database prepare error']);
        }

        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        if (!mysqli_stmt_execute($stmt)) {
            error_log("Execute failed: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query execution failed']);
        }

        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            error_log("Result failed: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query result failed']);
        }

        $purchases = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $purchases[] = [
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'vendor_name' => $row['vendor_name'],
                'purchase_date' => $row['purchase_date'],
                'bill_no' => $row['bill_no'],
                'bill_amount' => number_format(floatval($row['bill_amount']), 2, '.', ''),
                'paid_amount' => number_format(floatval($row['paid_amount']), 2, '.', ''),
                'due_amount' => number_format(floatval($row['due_amount']), 2, '.', ''),
                'status' => $row['status'],
                'remarks' => $row['remarks'],
                'bill_file' => $row['bill_file'],
                'bill_type_name' => $row['bill_type_name']
            ];
        }

        mysqli_stmt_close($stmt);
        http_response_code(200);
        $response = json_encode([
            'status' => 'success',
            'data' => $purchases,
            'total_records' => count($purchases),
            'from_date_used' => $from_date !== '' && $from_date !== ' ' ? $from_date : 'all',
            'to_date_used' => $to_date !== '' && $to_date !== ' ' ? $to_date : 'all',
            'vendor_id_used' => $vendor_id !== '' && $vendor_id !== ' ' ? $vendor_id : 'all'
        ]);

        // Check for JSON encoding errors
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("JSON encode error: " . json_last_error_msg());
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'JSON encoding failed']);
        }

        return $response;
    }
}



ob_end_flush(); // Send output and clear buffer
?>