<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: GET");

class GetPaymentDetailsAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($vendor_payment_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($vendor_payment_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor payment ID is required']);
        }

        $query = "SELECT vp.`vendor_payment_id`, vm.`vendor_name`, vp.`vendor_purchase_id`, vp.`tnx_date`, vp.`tnx_amount`, 
                        tm.`mode_name`, vp.`tnx_remarks`, vp.`tnx_file`
                  FROM `vendor_payment` vp
                  LEFT JOIN `vendor_master` vm ON vp.`vendor_id` = vm.`vendor_id`
                  LEFT JOIN `transaction_modes` tm ON vp.`trans_mode_id` = tm.`trans_mode_id`
                  WHERE vp.`vendor_payment_id` = ?";
        
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $vendor_payment_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $payment = [
                'vendor_payment_id' => $row['vendor_payment_id'],
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'vendor_name' => $row['vendor_name'],
                'tnx_date' => $row['tnx_date'],
                'tnx_amount' => floatval($row['tnx_amount']),
                'mode_name' => $row['mode_name'],
                'tnx_remarks' => $row['tnx_remarks'],
                'tnx_file' => $row['tnx_file']
            ];
            http_response_code(200);
            return json_encode(['status' => 'success', 'data' => $payment]);
        }

        mysqli_stmt_close($stmt);
        http_response_code(404);
        return json_encode(['status' => 'error', 'message' => 'Payment not found']);
    }
}