<?php
include_once '../db/conn.php'; // Include your database configuration file

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

// Enable error logging for debugging (optional, remove in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log'); // Update this to your actual log path

class VendorMasterAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getVendors() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT `vendor_id`, `vendor_name` FROM `vendor_master` WHERE 1";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            error_log("Query failed: " . mysqli_error($this->conn));
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $vendors = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $vendors[] = [
                'vendor_id' => $row['vendor_id'],
                'vendor_name' => $row['vendor_name']
            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $vendors,
            'total_records' => count($vendors)
        ]);
    }
}

// Instantiate and execute
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$api = new VendorMasterAPI($conn);
echo $api->getVendors();

$conn->close();