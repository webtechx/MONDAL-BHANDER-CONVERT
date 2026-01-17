<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: GET");

class GetLastTenPaymentsAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT vp.`vendor_payment_id`, vm.`vendor_name`, vp.`vendor_purchase_id`, vp.`tnx_date`, vp.`tnx_amount`, 
                        vp.`trans_mode_id`, vp.`tnx_remarks`, vp.`tnx_file`, vp.transaction_id
                  FROM `vendor_payment` vp
                  LEFT JOIN `vendor_master` vm ON vp.`vendor_id` = vm.`vendor_id`
                  WHERE 1
                  ORDER BY vp.`tnx_date` DESC, vp.`vendor_payment_id` DESC LIMIT 20";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $payments = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $payments[] = [
                'vendor_payment_id' => $row['vendor_payment_id'],
                'vendor_name' => $row['vendor_name'],
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'tnx_date' => $row['tnx_date'],
                'tnx_amount' => number_format(floatval($row['tnx_amount']), 2, '.', ''),
                'trans_mode_id' => $row['trans_mode_id'],
                'tnx_remarks' => $row['tnx_remarks'],
                'tnx_file' => $row['tnx_file'],
                'transaction_id' => $row['transaction_id']

            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $payments,
            'total_records' => count($payments)
        ]);
    }
}