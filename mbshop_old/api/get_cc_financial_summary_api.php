<?php
class GetCCFinancialSummaryAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        try {
            // Get credit limit (max allowed balance)
            $loan_query = mysqli_query($this->conn, "SELECT loan_amount_issue FROM cc_loan_limit ORDER BY id DESC LIMIT 1");
            $credit_limit = 0;
            if (mysqli_num_rows($loan_query) > 0) {
                $loan_data = mysqli_fetch_assoc($loan_query);
                $credit_limit = $loan_data['loan_amount_issue'];
            }

            // Calculate total debit transactions (purchases/charges)
            $debits_query = mysqli_query($this->conn, "SELECT SUM(amount) as total_debits 
                                                    FROM cc_loan_management 
                                                    WHERE transaction_type = 'Debit' AND status != 2");
            $total_debits = 0;
            if (mysqli_num_rows($debits_query) > 0) {
                $debit_data = mysqli_fetch_assoc($debits_query);
                $total_debits = $debit_data['total_debits'] ?? 0;
            }

            // Calculate total credit transactions (payments)
            $credits_query = mysqli_query($this->conn, "SELECT SUM(amount) as total_credits 
                                                    FROM cc_loan_management 
                                                    WHERE transaction_type = 'Credit'");
            $total_credits = 0;
            if (mysqli_num_rows($credits_query) > 0) {
                $credit_data = mysqli_fetch_assoc($credits_query);
                $total_credits = $credit_data['total_credits'] ?? 0;
            }

            // Calculate values for credit card system
            $current_outstanding = $total_debits - $total_credits; // Current balance owed
            $current_available_balance = $credit_limit - $current_outstanding; // Remaining credit available

            // Ensure values make sense for a credit card
            $current_outstanding = max(0, $current_outstanding); // Can't have negative balance owed
            $current_available_balance = max(0, $current_available_balance); // Can't have negative available credit

            // Format the response
            $response = [
                'status' => 'success',
                'data' => [
                    'credit_limit' => number_format($credit_limit, 2, '.', ''),
                    'available_balance' => number_format($current_available_balance, 2, '.', ''),
                    'outstanding_amount' => number_format($current_outstanding, 2, '.', '')
                ]
            ];

            return json_encode($response);
        } catch (Exception $e) {
            http_response_code(500);
            return json_encode([
                'status' => 'error',
                'message' => 'Failed to fetch financial summary: ' . $e->getMessage()
            ]);
        }
    }
}