<?php
include_once '../db/conn.php'; // Include your database configuration file
include_once 'VendorPurchaseController.php';
header("Access-Control-Allow-Methods: GET");

class GetPurchaseAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($vendor_purchase_id) {
        // Check request method
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Validate vendor_purchase_id
        if (empty($vendor_purchase_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor purchase ID is required']);
        }

        // Main query using prepared statement
        $query = "SELECT vp.`vendor_purchase_id`, vp.`vendor_id`, vp.`bill_type_id`, vp.`purchase_date`, 
                        vp.`bill_no`, vp.`bill_amount`, vp.`paid_amount`, vp.`due_amount`, 
                        vp.`status`, vp.`remarks`, vp.`bill_file`, bt.`bill_type_name`
                  FROM `vendor_purchase` vp
                  LEFT JOIN `vendor_master` vm ON vp.`vendor_id` = vm.`vendor_id`
                  LEFT JOIN `bill_type_master` bt ON vp.`bill_type_id` = bt.`bill_type_id`
                  WHERE vp.`vendor_purchase_id` = ?";

        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $vendor_purchase_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            // Fetch trans_mode_id using prepared statement (safer than direct query)
            $payment_query = "SELECT trans_mode_id FROM vendor_payment WHERE vendor_purchase_id = ?";
            $payment_stmt = mysqli_prepare($this->conn, $payment_query);
            mysqli_stmt_bind_param($payment_stmt, "s", $vendor_purchase_id);
            mysqli_stmt_execute($payment_stmt);
            $payment_result = mysqli_stmt_get_result($payment_stmt);
            $trans_mode_id = ($payment_row = mysqli_fetch_assoc($payment_result)) ? (int)$payment_row['trans_mode_id'] : null;
            mysqli_stmt_close($payment_stmt);

            $purchase = [
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'vendor_id' => $row['vendor_id'],
                'purchase_date' => $row['purchase_date'],
                'bill_no' => $row['bill_no'],
                'bill_amount' => floatval($row['bill_amount']),
                'paid_amount' => floatval($row['paid_amount']),
                'due_amount' => floatval($row['due_amount']),
                'remarks' => $row['remarks'],
                'status' => $row['status'], // Note: You had status listed twice in original code
                'bill_file' => $row['bill_file'],
                'bill_type_id' => $row['bill_type_id'],
                'trans_mode_id' => $trans_mode_id // Now guaranteed to be integer or null
            ];

            mysqli_stmt_close($stmt);
            http_response_code(200);
            return json_encode(['status' => 'success', 'data' => $purchase]);
        }

        mysqli_stmt_close($stmt);
        http_response_code(404);
        return json_encode(['status' => 'error', 'message' => 'Purchase not found']);
    }
}

// Example usage:
// $api = new GetPurchaseAPI($conn);
// echo $api->execute($_GET['vendor_purchase_id']);