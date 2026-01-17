<?php
class ExpensesManagementApiDeleteExpense {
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

        mysqli_begin_transaction($this->conn);

        $query = "SELECT expenses_date, expenses_amount, expenses_files FROM expenses_master WHERE expenses_id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $expenses_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $expense = mysqli_fetch_assoc($result);
        if ($expense && !empty($expense['expenses_files']) && file_exists("../uploads/expenses_files/" . $expense['expenses_files'])) {
            unlink("../uploads/expenses_files/" . $expense['expenses_files']);
        }
        mysqli_stmt_close($stmt);

        $query = "DELETE FROM expenses_master WHERE expenses_id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $expenses_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($expense) {
            $query = "SELECT expenses_amount FROM daily_sale_report WHERE report_date = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, "s", $expense['expenses_date']);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($result)) {
                $row = mysqli_fetch_assoc($result);
                $new_amount = $row['expenses_amount'] - $expense['expenses_amount'];
                $query = "UPDATE daily_sale_report SET expenses_amount = ? WHERE report_date = ?";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "ds", $new_amount, $expense['expenses_date']);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);
            }
            mysqli_stmt_close($stmt);
        }

        mysqli_commit($this->conn);
        http_response_code(200);
        return json_encode(['status' => 'success', 'message' => 'Expense deleted successfully']);
    }
}
?>