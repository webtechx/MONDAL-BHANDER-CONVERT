<?php
class ExpensesManagementApiGetExpense {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($expenses_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($expenses_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Expense ID is required']);
        }

        $query = "SELECT e.*, ec.category_name, tm.mode_name 
                  FROM expenses_master e 
                  LEFT JOIN expenses_categories ec ON e.expenses_category_id = ec.expenses_category_id 
                  LEFT JOIN transaction_modes tm ON e.trans_mode_id = tm.trans_mode_id 
                  WHERE e.expenses_id = ?";
        
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare query']);
        }

        mysqli_stmt_bind_param($stmt, "i", $expenses_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to fetch expense']);
        }

        $result = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($result)) {
            $expense = [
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
            mysqli_stmt_close($stmt);
            http_response_code(200);
            return json_encode(['status' => 'success', 'data' => $expense]);
        } else {
            mysqli_stmt_close($stmt);
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Expense not found']);
        }
    }
}
?>