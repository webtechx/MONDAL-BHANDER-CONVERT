<?php
include_once '../db/conn.php'; // Include your database configuration file

class VendorPurchaseController {
    private $conn;
    private $target_dir = "../vendor_purchase_files/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        if (!is_dir($this->target_dir)) {
            mkdir($this->target_dir, 0777, true);
        }
    }

    public function getPurchase($vendor_purchase_id) {
        require_once 'get_purchase_api.php';
        $api = new GetPurchaseAPI($this->conn);
        return $api->execute($vendor_purchase_id);
    }

    public function getAllPurchases() {
        require_once 'get_all_purchases_api.php';
        $api = new GetAllPurchasesAPI($this->conn);
        // Pass from_date and to_date from GET parameters, default to empty strings
        $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
        $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
        $vendor_id = isset($_GET['vendor_id']) ? $_GET['vendor_id'] : '';
        return $api->execute($from_date, $to_date, $vendor_id); // Pass vendor_id
    }

    public function getLastTenPurchases() {
        require_once 'get_last_ten_purchases_api.php';
        $api = new GetLastTenPurchasesAPI($this->conn);
        return $api->execute();
    }
    public function createPurchase($data, $files = []) {
        require_once 'create_purchase_api.php';
        $api = new CreatePurchaseAPI($this->conn);
        return $api->execute($data, $files);
    }

    public function updatePurchase($data, $files = []) {
        require_once 'update_purchase_api.php';
        $api = new UpdatePurchaseAPI($this->conn);
        return $api->execute($data, $files);
    }

    public function deletePurchase($vendor_purchase_id) {
        require_once 'delete_purchase_api.php';
        $api = new DeletePurchaseAPI($this->conn);
        return $api->execute($vendor_purchase_id);
    }
}

// Routing
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");

$controller = new VendorPurchaseController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get':
        if ($method === 'GET') {
            echo $controller->getPurchase($_GET['vendor_purchase_id'] ?? '');
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_all':
        if ($method === 'GET') {
            echo $controller->getAllPurchases();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_last_ten':
        if ($method === 'GET') {
            echo $controller->getLastTenPurchases();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;
    
     

    case 'create':
        if ($method === 'POST') {
            echo $controller->createPurchase($_POST, $_FILES);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'update':
        if ($method === 'POST') {
            echo $controller->updatePurchase($_POST, $_FILES);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'delete':
        if ($method === 'DELETE') {
            $vendor_purchase_id = $_GET['vendor_purchase_id'] ?? '';
            echo $controller->deletePurchase($vendor_purchase_id);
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