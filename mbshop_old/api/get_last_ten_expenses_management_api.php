<?php
class ExpensesManagementApiGetLastTenExpenses {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT e.*, ec.category_name, tm.mode_name 
                  FROM expenses_master e 
                  LEFT JOIN expenses_categories ec ON e.expenses_category_id = ec.expenses_category_id 
                  LEFT JOIN transaction_modes tm ON e.trans_mode_id = tm.trans_mode_id 
                  ORDER BY e.expenses_date DESC, e.expenses_id DESC LIMIT 20";
        
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            error_log('Query failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed']);
        }

        $expenses = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $expenses[] = [
                'expenses_id' => $row['expenses_id'],
                'expenses_date' => $row['expenses_date'],
                'category_name' => $row['category_name'],
                'expenses_category_id' => $row['expenses_category_id'],
                'expenses_amount' => number_format(floatval($row['expenses_amount']), 2, '.', ''), // Changed 'amount' to 'expenses_amount'
                'mode_name' => $row['mode_name'],
                'trans_mode_id' => $row['trans_mode_id'],
                'description' => $row['description'],
                'expenses_files' => $row['expenses_files']
            ];
        }

        mysqli_free_result($result);
        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $expenses,
            'total_records' => count($expenses)
        ]);
    }
}
?>