<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");

include_once '../db/conn.php';

class ProductManagementController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getProducts() {
        require_once 'products_management_api_get_all_product.php';
        $api = new ProductsManagementApiGetAllProduct($this->conn);
        return $api->execute();
    }

    public function addProduct($data) {
        require_once 'products_management_api_add_product.php';
        $api = new ProductsManagementApiAddProduct($this->conn);
        return $api->execute($data);
    }

    public function updateProduct($product_id, $data) {
        require_once 'products_management_api_update_product.php';
        $api = new ProductsManagementApiUpdateProduct($this->conn);
        return $api->execute($product_id, $data);
    }

    public function deleteProduct($product_id) {
        require_once 'products_management_api_delete_product.php';
        $api = new ProductsManagementApiDeleteProduct($this->conn);
        return $api->execute($product_id);
    }

    public function getProduct($product_id) {
        require_once 'products_management_api_get_product.php';
        $api = new ProductsManagementApiGetProduct($this->conn);
        return $api->execute($product_id);
    }
}

// Routing
$controller = new ProductManagementController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'products_management_get_all_products':
        if ($method === 'GET') {
            echo $controller->getProducts();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'products_management_add_product':
        if ($method === 'POST') {
            $data = json_decode(file_get_contents("php://input"), true);
            echo $controller->addProduct($data);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'products_management_update_product':
        if ($method === 'POST') {
            $product_id = isset($_GET['product_id']) ? $_GET['product_id'] : '';
            $data = json_decode(file_get_contents("php://input"), true);
            echo $controller->updateProduct($product_id, $data);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'products_management_delete_product':
        if ($method === 'POST') {
            $product_id = isset($_GET['product_id']) ? $_GET['product_id'] : '';
            echo $controller->deleteProduct($product_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'products_management_get_product':
        if ($method === 'GET') {
            $product_id = isset($_GET['product_id']) ? $_GET['product_id'] : '';
            echo $controller->getProduct($product_id);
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