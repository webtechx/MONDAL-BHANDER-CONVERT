<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

include_once '../db/conn.php';

class ReportController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

 
    public function getVendorTransactionsReport($from_date = '', $to_date = '', $vendor_id = '') {
        require_once 'get_vendor_transactions_report_api.php';
        $api = new GetVendorTransactionsReportAPI($this->conn);
        return $api->execute($from_date, $to_date, $vendor_id);
    }
}

// Routing
$controller = new ReportController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) { 
    case 'get_vendor_transactions_report':
        if ($method === 'GET') {
            $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
            $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
            $vendor_id = isset($_GET['vendor_id']) ? $_GET['vendor_id'] : '';
            echo $controller->getVendorTransactionsReport($from_date, $to_date, $vendor_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}

$conn->close();
?>