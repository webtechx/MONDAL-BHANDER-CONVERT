<?php
class ProductsManagementApiUpdateProduct {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($product_id, $data) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($product_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Product ID is required']);
        }

        if (!isset($data['product_name']) || !isset($data['unit_id']) || !isset($data['sales_price'])) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields missing']);
        }

        $product_name = trim($data['product_name']);
        $unit_id = trim($data['unit_id']);
        $product_mrp = isset($data['product_mrp']) ? floatval($data['product_mrp']) : 0;
        $whole_sale_price = isset($data['whole_sale_price']) ? floatval($data['whole_sale_price']) : 0;
        $old_purchas_price = isset($data['old_purchas_price']) ? floatval($data['old_purchas_price']) : 0;
        $new_purchas_price = isset($data['new_purchas_price']) ? floatval($data['new_purchas_price']) : 0;
        $sales_price = floatval($data['sales_price']);

        if (empty($product_name) || empty($unit_id) || empty($sales_price)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields cannot be empty']);
        }

        $query = "UPDATE product_master 
                  SET product_name = ?, unit_id = ?, product_mrp = ?, whole_sale_price = ?, old_purchas_price = ?, new_purchas_price = ?, sales_price = ? 
                  WHERE product_id = ?";
        
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }

        mysqli_stmt_bind_param($stmt, "sisddddi", $product_name, $unit_id, $product_mrp, $whole_sale_price, $old_purchas_price, $new_purchas_price, $sales_price, $product_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to update product']);
        }

        mysqli_stmt_close($stmt);
        http_response_code(200);
        return json_encode(['status' => 'success', 'message' => 'Product updated successfully']);
    }
}
?>