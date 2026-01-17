<?php
class ProductsManagementApiDeleteProduct {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($product_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($product_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Product ID is required']);
        }

        $query = "DELETE FROM product_master WHERE product_id = ?";
        
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }

        mysqli_stmt_bind_param($stmt, "i", $product_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to delete product']);
        }

        mysqli_stmt_close($stmt);
        http_response_code(200);
        return json_encode(['status' => 'success', 'message' => 'Product deleted successfully']);
    }
}
?>