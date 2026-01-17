<?php
include_once '../db/conn.php'; // Include your database configuration file

class CCLoanManagementController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getAllTransactions($from_date = '', $to_date = '', $vendor_id = '') {
        require_once 'get_all_cc_transactions_api.php';
        $api = new GetAllCCTransactionsAPI($this->conn);
        return $api->execute($from_date, $to_date, $vendor_id);
    }

    public function getLastTenTransactions($vendor_id = '') {
        require_once 'get_last_ten_cc_transactions_api.php';
        $api = new GetLastTenCCTransactionsAPI($this->conn);
        return $api->execute($vendor_id);
    }

    public function getTransaction($transaction_id) {
        require_once 'get_cc_transaction_api.php';
        $api = new GetCCTransactionAPI($this->conn);
        return $api->execute($transaction_id);
    }

    public function createTransaction($data) {
        require_once 'create_cc_transaction_api.php';
        $api = new CreateCCTransactionAPI($this->conn);
        return $api->execute($data);
    }

    public function updateTransaction($data) {
        require_once 'update_cc_transaction_api.php';
        $api = new UpdateCCTransactionAPI($this->conn);
        return $api->execute($data);
    }

    public function deleteTransaction($transaction_id) {
        require_once 'delete_cc_transaction_api.php';
        $api = new DeleteCCTransactionAPI($this->conn);
        return $api->execute($transaction_id);
    }

    public function getFinancialSummary() {
        require_once 'get_cc_financial_summary_api.php';
        $api = new GetCCFinancialSummaryAPI($this->conn);
        return $api->execute();
    }
}

// Routing
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");

$controller = new CCLoanManagementController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get':
        if ($method === 'GET') {
            echo $controller->getTransaction($_GET['transaction_id'] ?? '');
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_all':
        if ($method === 'GET') {
            $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
            $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
            $vendor_id = isset($_GET['vendor_id']) ? $_GET['vendor_id'] : '';
            echo $controller->getAllTransactions($from_date, $to_date, $vendor_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_last_ten':
        if ($method === 'GET') {
            $vendor_id = isset($_GET['vendor_id']) ? $_GET['vendor_id'] : '';
            echo $controller->getLastTenTransactions($vendor_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'create':
        if ($method === 'POST') {
            echo $controller->createTransaction($_POST);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'update':
        if ($method === 'POST') {
            echo $controller->updateTransaction($_POST);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'delete':
        if ($method === 'GET') {
            echo $controller->deleteTransaction($_GET['transaction_id'] ?? '');
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_financial_summary':
        if ($method === 'GET') {
            echo $controller->getFinancialSummary();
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