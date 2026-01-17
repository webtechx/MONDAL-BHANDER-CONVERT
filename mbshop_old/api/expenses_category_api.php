<?php
include_once '../db/conn.php'; // Include your database configuration file

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

// Enable error reporting for debugging (optional, remove in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log'); // Update this path

class ExpensesCategoryAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getExpensesCategory() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT `expenses_category_id`, `category_name` FROM `expenses_categories` WHERE 1";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            error_log("Query failed: " . mysqli_error($this->conn));
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $expenses_categories = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $expenses_categories[] = [
                'expenses_category_id' => $row['expenses_category_id'],
                'category_name' => $row['category_name']
            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $expenses_categories,
            'total_records' => count($expenses_categories)
        ]);
    }
}

// Instantiate and execute
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$api = new ExpensesCategoryAPI($conn);
echo $api->getExpensesCategory();

$conn->close();