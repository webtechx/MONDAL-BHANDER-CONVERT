<?php
include_once '../db/conn.php'; // Include your database configuration file

class ChequePaymentController {
    private $conn;

    // Constructor to initialize database connection
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // Helper function to send JSON response
    private function sendResponse($status, $message, $data = []) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    // API Action: Get Cheque Payments (GET)
    public function getChequePayments() {
        try {
            $query = "
                SELECT clm.*, vm.vendor_name, tm.mode_name
                FROM cc_loan_management clm
                JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id
                JOIN transaction_modes tm ON tm.mode_name = 'Cheque'
                WHERE clm.status = 0
                ORDER BY clm.transaction_date
            ";
            $result = mysqli_query($this->conn, $query);

            if (!$result) {
                throw new Exception("Database query failed: " . mysqli_error($this->conn));
            }

            $payments = [];
            while ($payment = mysqli_fetch_assoc($result)) {
                $payments[] = [
                    'transaction_id' => (int)$payment['transaction_id'],
                    'vendor_name' => $payment['vendor_name'],
                    'transaction_date' => (new DateTime($payment['transaction_date']))->format('d/m/Y'),
                    'amount' => (float)$payment['amount'],
                    'mode_name' => $payment['mode_name'],
                    'amount' => number_format((float)$payment['amount'], 2, '.', ''),
                    'remarks' => $payment['description'],
                    'status' => $payment['status'] == 1 ? 'Approved' : 'Processing',
                    'cheque_no' => $payment['cheque_no'] ?? ''
                ];
            }

            $this->sendResponse('success', 'Cheque payments fetched successfully', $payments);
        } catch (Exception $e) {
            $this->sendResponse('error', 'Failed to fetch cheque payments: ' . $e->getMessage());
        }
    }

    // API Action: Approve Cheque Payment (POST)
    public function approveChequePayment() {
        try {
            // Check if request is POST and has transaction_id
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Invalid request method. Use POST.");
            }

            $transaction_id = isset($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
            if (!$transaction_id) {
                throw new Exception("Transaction ID is required.");
            }

            // Fetch payment details for validation and response
            $query = "
                SELECT clm.transaction_id, clm.cheque_no, clm.amount, vm.vendor_name
                FROM cc_loan_management clm
                JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id
                WHERE clm.transaction_id = ? AND clm.status = 0
            ";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, 'i', $transaction_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 0) {
                throw new Exception("Invalid or already approved transaction ID.");
            }

            $payment = mysqli_fetch_assoc($result);

            // Update status to Approved (1)
            $update_query = "UPDATE cc_loan_management SET status = 1 WHERE transaction_id = ?";
            $update_stmt = mysqli_prepare($this->conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'i', $transaction_id);
            $success = mysqli_stmt_execute($update_stmt);

            if (!$success) {
                throw new Exception("Failed to approve cheque: " . mysqli_error($this->conn));
            }

            $data = [
                'transaction_id' => $transaction_id,
                'vendor_name' => $payment['vendor_name'],
                'cheque_no' => $payment['cheque_no'] ?? '',
                'amount' => (float)$payment['amount']
            ];

            $this->sendResponse('success', 'Cheque payment approved successfully', $data);
        } catch (Exception $e) {
            $this->sendResponse('error', 'Failed to approve cheque payment: ' . $e->getMessage());
        }
    }

        // API Action: Return Cheque Payment (POST)
    public function returnChequePayment() {
        try {
            // Check if request is POST and has transaction_id
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception("Invalid request method. Use POST.");
            }

            $transaction_id = isset($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
            if (!$transaction_id) {
                throw new Exception("Transaction ID is required.");
            }

            // Start transaction
            mysqli_begin_transaction($this->conn);

            // Fetch transaction details
            $query = "
                SELECT clm.vendor_id, clm.amount, clm.transaction_date, clm.status, vm.vendor_name, clm.cheque_no
                FROM cc_loan_management clm
                JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id
                WHERE clm.transaction_id = ?
            ";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, 'i', $transaction_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 0) {
                throw new Exception("Transaction not found!");
            }

            $transaction = mysqli_fetch_assoc($result);
            if ($transaction['status'] == 2) {
                throw new Exception("Cheque is already returned!");
            }

            // Fetch vendor_payment details
            $vp_query = "
                SELECT vendor_id, tnx_amount, tnx_date
                FROM vendor_payment
                WHERE transaction_id = ?
            ";
            $vp_stmt = mysqli_prepare($this->conn, $vp_query);
            mysqli_stmt_bind_param($vp_stmt, 'i', $transaction_id);
            mysqli_stmt_execute($vp_stmt);
            $vp_result = mysqli_stmt_get_result($vp_stmt);

            if (mysqli_num_rows($vp_result) === 0) {
                throw new Exception("Associated vendor payment not found!");
            }

            $vp_data = mysqli_fetch_assoc($vp_result);
            $vp_vendor_id = $vp_data['vendor_id'];
            $vp_amount = $vp_data['tnx_amount'];
            $vp_tnx_date = $vp_data['tnx_date'];

            // Update vendor_due
            if (!empty($vp_vendor_id)) {
                $due_query = "UPDATE vendor_due SET due_amount = due_amount + ? WHERE vendor_id = ?";
                $due_stmt = mysqli_prepare($this->conn, $due_query);
                mysqli_stmt_bind_param($due_stmt, 'di', $vp_amount, $vp_vendor_id);
                if (!mysqli_stmt_execute($due_stmt)) {
                    throw new Exception("Failed to update vendor due: " . mysqli_error($this->conn));
                }
            }

            // Update daily_sale_report
            $check_query = "SELECT * FROM daily_sale_report WHERE report_date = ?";
            $check_stmt = mysqli_prepare($this->conn, $check_query);
            mysqli_stmt_bind_param($check_stmt, 's', $vp_tnx_date);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);

            if (mysqli_num_rows($check_result) > 0) {
                $update_sale_query = "
                    UPDATE daily_sale_report 
                    SET total_vendor_payments = total_vendor_payments - ? 
                    WHERE report_date = ?
                ";
                $sale_stmt = mysqli_prepare($this->conn, $update_sale_query);
                mysqli_stmt_bind_param($sale_stmt, 'ds', $vp_amount, $vp_tnx_date);
                if (!mysqli_stmt_execute($sale_stmt)) {
                    throw new Exception("Failed to update daily sale report: " . mysqli_error($this->conn));
                }
            }

            // Delete vendor_payment record
            $delete_vp_query = "DELETE FROM vendor_payment WHERE transaction_id = ?";
            $delete_vp_stmt = mysqli_prepare($this->conn, $delete_vp_query);
            mysqli_stmt_bind_param($delete_vp_stmt, 'i', $transaction_id);
            if (!mysqli_stmt_execute($delete_vp_stmt)) {
                throw new Exception("Failed to delete vendor payment: " . mysqli_error($this->conn));
            }

            // Update cc_loan_management status to Returned (2)
            $update_clm_query = "UPDATE cc_loan_management SET status = 2 WHERE transaction_id = ?";
            $update_clm_stmt = mysqli_prepare($this->conn, $update_clm_query);
            mysqli_stmt_bind_param($update_clm_stmt, 'i', $transaction_id);
            if (!mysqli_stmt_execute($update_clm_stmt)) {
                throw new Exception("Failed to update cheque status: " . mysqli_error($this->conn));
            }

            mysqli_commit($this->conn);

            $data = [
                'transaction_id' => $transaction_id,
                'vendor_name' => $transaction['vendor_name'],
                'cheque_no' => $transaction['cheque_no'] ?? '',
                'amount' => (float)$transaction['amount']
            ];

            $this->sendResponse('success', 'Cheque payment returned successfully', $data);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            $this->sendResponse('error', 'Failed to return cheque payment: ' . $e->getMessage());
        }
    }

    // New API Action: Get Cheque Payment Report (POST or GET)
    public function getChequePaymentReport() {
        try {
            // Allow both GET and POST methods for flexibility
            $from_date = isset($_REQUEST['from_date']) ? mysqli_real_escape_string($this->conn, $_REQUEST['from_date']) : '';
            $to_date = isset($_REQUEST['to_date']) ? mysqli_real_escape_string($this->conn, $_REQUEST['to_date']) : '';

            // Validate date format (YYYY-MM-DD)
            if ($from_date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                throw new Exception("Invalid from_date format. Use YYYY-MM-DD.");
            }
            if ($to_date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                throw new Exception("Invalid to_date format. Use YYYY-MM-DD.");
            }

            // Base query
            $query = "
                SELECT vp.*, vm.vendor_name, tm.mode_name
                FROM vendor_payment vp
                JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id
                JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id
                WHERE tm.mode_name = 'Cheque'
            ";

            // Add date filters if provided
            if ($from_date) {
                $query .= " AND vp.tnx_date >= '$from_date'";
            }
            if ($to_date) {
                $query .= " AND vp.tnx_date <= '$to_date'";
            }

            $query .= " ORDER BY vp.tnx_date DESC";

            $result = mysqli_query($this->conn, $query);

            if (!$result) {
                throw new Exception("Database query failed: " . mysqli_error($this->conn));
            }

            $payments = [];
            while ($payment = mysqli_fetch_assoc($result)) {
                $payments[] = [
                    'transaction_id' => (int)$payment['transaction_id'],
                    'vendor_name' => $payment['vendor_name'],
                    'transaction_date' => (new DateTime($payment['tnx_date']))->format('d/m/Y'),
                    'amount' => number_format((float)$payment['tnx_amount'], 2, '.', ''),
                    'mode_name' => $payment['mode_name'],
                    'remarks' => $payment['tnx_remarks'] ?? ''
                ];
            }

            $this->sendResponse('success', 'Cheque payment report fetched successfully', $payments);
        } catch (Exception $e) {
            $this->sendResponse('error', 'Failed to fetch cheque payment report: ' . $e->getMessage());
        }
    }
}

// Example Usage (API Router)
try {
    // Assuming $conn is your MySQLi connection
    $controller = new ChequePaymentController($conn);

    // Simple routing based on request parameter (e.g., ?action=get_payments)
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    switch ($action) {
        case 'get_payments':
            $controller->getChequePayments();
            break;
        case 'approve_payment':
            $controller->approveChequePayment();
            break;
        case 'return_payment':
            $controller->returnChequePayment();
            break;
        case 'cheque_payment_report':
            $controller->getChequePaymentReport();
            break;
        default:
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            exit;
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}