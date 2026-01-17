<?php
class ProductsManagementApiGetProduct {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($product_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($product_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Product ID is required']);
        }

        $query = "SELECT pm.*, um.unit_name 
                  FROM product_master pm 
                  LEFT JOIN unit_master um ON pm.unit_id = um.unit_id 
                  WHERE pm.product_id = ?";
        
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
            return json_encode(['status' => 'error', 'message' => 'Failed to fetch product']);
        }

        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $product = [
                'product_id' => $row['product_id'],
                'product_name' => $row['product_name'],
                'unit_id' => $row['unit_id'],
                'unit_name' => $row['unit_name'],
                'product_mrp' => floatval($row['product_mrp']),
                'whole_sale_price' => floatval($row['whole_sale_price']),
                'old_purchas_price' => floatval($row['old_purchas_price']),
                'new_purchas_price' => floatval($row['new_purchas_price']),
                'sales_price' => floatval($row['sales_price'])
            ];
            mysqli_stmt_close($stmt);
            http_response_code(200);
            return json_encode(['status' => 'success', 'data' => $product]);
        } else {
            mysqli_stmt_close($stmt);
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Product not found']);
        }
    }
}
?>