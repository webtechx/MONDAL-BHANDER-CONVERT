<?php
class ProductsManagementApiGetAllProduct {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT pm.*, um.unit_name 
                  FROM product_master pm 
                  LEFT JOIN unit_master um ON pm.unit_id = um.unit_id 
                  ORDER BY pm.product_name";
        
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            error_log('Query failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed']);
        }

        $products = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = [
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
        }

        mysqli_free_result($result);
        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $products,
            'total_records' => count($products)
        ]);
    }
}
?>