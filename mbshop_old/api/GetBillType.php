<?php
include_once '../db/conn.php'; // Include your database configuration file

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

// Enable error reporting for debugging (optional, remove in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log'); // Update this path

class BillTypeAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }
//SELECT `bill_type_id`, `bill_type_name` FROM `bill_type_master` WHERE 1
    public function getBillType() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT `bill_type_id`, `bill_type_name` FROM `bill_type_master` WHERE 1";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            error_log("Query failed: " . mysqli_error($this->conn));
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $bill_type_master = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $bill_type_master[] = [
                'bill_type_id' => $row['bill_type_id'],
                'bill_type_name' => $row['bill_type_name']
            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $bill_type_master,
            'total_records' => count($bill_type_master)
        ]);
    }
}

// Instantiate and execute
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$api = new BillTypeAPI($conn);
echo $api->getBillType();

$conn->close();