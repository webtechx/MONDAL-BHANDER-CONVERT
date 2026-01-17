<?php
include_once '../db/conn.php'; // Include your database configuration file

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

// Enable error logging for debugging (optional, remove in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log'); // Update this to your actual log path

class VendorDueAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getVendorDue() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (!isset($_POST['vendor_id']) || empty($_POST['vendor_id'])) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor ID is required', 'due_amount' => '0.00']);
        }

        $vendor_id = $_POST['vendor_id'];
        
        $stmt = $this->conn->prepare("SELECT due_amount FROM vendor_due WHERE vendor_id = ?");
        if (!$stmt) {
            http_response_code(500);
            error_log("Prepare failed: " . $this->conn->error);
            return json_encode(['status' => 'error', 'message' => 'Database error: ' . $this->conn->error]);
        }

        $stmt->bind_param("i", $vendor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $due_amount = $row['due_amount'] ? number_format($row['due_amount'], 2, '.', '') : '0.00';

        $stmt->close();

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => ['vendor_id' => $vendor_id, 'due_amount' => $due_amount]
        ]);
    }
}

// Instantiate and execute
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$api = new VendorDueAPI($conn);
echo $api->getVendorDue();

$conn->close();