<?php
include_once '../db/conn.php'; // Include your database configuration file

class VendorPaymentController {
    private $conn;
    private $target_dir = "../vendor_payment_file/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        if (!is_dir($this->target_dir)) {
            mkdir($this->target_dir, 0777, true);
        }
    }

    public function getAllPayments() {
        require_once 'get_all_payments_api.php';
        $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
        $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
        $vendor_id = isset($_GET['vendor_id']) ? $_GET['vendor_id'] : '';
        $api = new GetAllPaymentsAPI($this->conn);
        return $api->execute($from_date, $to_date, $vendor_id); // Pass vendor_id
    }

    public function getLastTenPayments() {
        require_once 'get_last_ten_payments_api.php';
        $api = new GetLastTenPaymentsAPI($this->conn);
        return $api->execute();
    }
    

    public function getPaymentDetails($vendor_payment_id) {
        require_once 'get_payment_details_api.php';
        $api = new GetPaymentDetailsAPI($this->conn);
        return $api->execute($vendor_payment_id);
    }

    public function createPayment($data, $files = []) {
        require_once 'create_payment_api.php';
        $api = new CreatePaymentAPI($this->conn);
        return $api->execute($data, $files);
    }

    public function updatePayment($data, $files = []) {
        require_once 'update_payment_api.php';
        $api = new UpdatePaymentAPI($this->conn);
        return $api->execute($data, $files);
    }

    public function deletePayment($vendor_payment_id) {
        require_once 'delete_payment_api.php';
        $api = new DeletePaymentAPI($this->conn);
        return $api->execute($vendor_payment_id);
    }
}

// Routing
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

$controller = new VendorPaymentController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    

    case 'get':
        if ($method === 'GET') {
            echo $controller->getPaymentDetails($_GET['vendor_payment_id'] ?? '');
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_all':
        if ($method === 'GET') {
            echo $controller->getAllPayments();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_last_ten':
        if ($method === 'GET') {
            echo $controller->getLastTenPayments();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;


    case 'create':
        if ($method === 'POST') {
            echo $controller->createPayment($_POST, $_FILES);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'update':
        if ($method === 'POST') {
            echo $controller->updatePayment($_POST, $_FILES);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'delete':
        if ($method === 'POST') {
            echo $controller->deletePayment($_POST['vendor_payment_id'] ?? '');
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