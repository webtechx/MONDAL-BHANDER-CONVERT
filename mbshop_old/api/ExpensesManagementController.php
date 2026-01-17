<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");

include_once '../db/conn.php';

class ExpensesManagementController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getAllExpenses() {
        require_once 'get_all_expenses_management_api.php';
        $api = new ExpensesManagementApiGetAllExpenses($this->conn);
        return $api->execute();
    }

    public function getExpense($expenses_id) {
        require_once 'get_expenses_management_api.php';
        $api = new ExpensesManagementApiGetExpense($this->conn);
        return $api->execute($expenses_id);
    }

    public function getLastTenExpenses() {
        require_once 'get_last_ten_expenses_management_api.php';
        $api = new ExpensesManagementApiGetLastTenExpenses($this->conn);
        return $api->execute();
    }

    public function addExpense() {
        require_once 'create_expenses_management_api.php';
        $api = new ExpensesManagementApiAddExpense($this->conn);
        return $api->execute();
    }

    public function updateExpense($expenses_id) {
        require_once 'update_expenses_management_api.php';
        $api = new ExpensesManagementApiUpdateExpense($this->conn);
        return $api->execute($expenses_id);
    }

    public function deleteExpense($expenses_id) {
        require_once 'delete_expenses_management_api.php';
        $api = new ExpensesManagementApiDeleteExpense($this->conn);
        return $api->execute($expenses_id);
    }
}

// Routing
$controller = new ExpensesManagementController($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'get_all':
        if ($method === 'GET') {
            echo $controller->getAllExpenses();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get':
        if ($method === 'GET') {
            $expenses_id = isset($_GET['expenses_id']) ? $_GET['expenses_id'] : '';
            echo $controller->getExpense($expenses_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'get_last_ten':
        if ($method === 'GET') {
            echo $controller->getLastTenExpenses();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'create':
        if ($method === 'POST') {
            if (!isset($_POST['expenses_amount'])) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Expense amount is required']);
                break;
            }
            echo $controller->addExpense();
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;
        
    case 'update':
        if ($method === 'POST') {
            $expenses_id = isset($_POST['expenses_id']) ? $_POST['expenses_id'] : '';
            echo $controller->updateExpense(expenses_id: $expenses_id);
        } else {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }
        break;

    case 'delete':
        if ($method === 'GET') {
            $expenses_id = isset($_GET['expenses_id']) ? $_GET['expenses_id'] : '';
            echo $controller->deleteExpense($expenses_id);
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