<?php
include_once '../db/conn.php'; // Include your database configuration file
include_once 'VendorPurchaseController.php';
header("Access-Control-Allow-Methods: GET");

class GetLastTenPurchasesAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $query = "SELECT vp.`vendor_purchase_id`, vm.`vendor_name`, vp.`purchase_date`, vp.`bill_no`, vp.`bill_amount`, 
                        vp.`paid_amount`, vp.`due_amount`, vp.`status`, vp.`remarks`, vp.`bill_file`, 
                        bt.`bill_type_name`, tm.`mode_name`
                  FROM `vendor_purchase` vp
                  LEFT JOIN `vendor_master` vm ON vp.`vendor_id` = vm.`vendor_id`
                  LEFT JOIN `bill_type_master` bt ON vp.`bill_type_id` = bt.`bill_type_id`
                  LEFT JOIN `vendor_payment` vpay ON vp.`vendor_purchase_id` = vpay.`vendor_purchase_id`
                  LEFT JOIN `transaction_modes` tm ON vpay.`trans_mode_id` = tm.`trans_mode_id`
                  WHERE 1
                  ORDER BY vp.`purchase_date` DESC, vp.`vendor_purchase_id` DESC LIMIT 20";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $purchases = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $purchases[] = [
                'vendor_purchase_id' => $row['vendor_purchase_id'],
                'vendor_name' => $row['vendor_name'],
                'purchase_date' => $row['purchase_date'],
                'bill_no' => $row['bill_no'],
                'bill_amount' => number_format(floatval($row['bill_amount']), 2, '.', ''),
                'paid_amount' => number_format(floatval($row['paid_amount']), 2, '.', ''),
                'due_amount' => number_format(floatval($row['due_amount']), 2, '.', ''),
                'status' => $row['status'],
                'remarks' => $row['remarks'],
                'bill_file' => $row['bill_file'],
                'bill_type_name' => $row['bill_type_name'],
                'mode_name' => $row['mode_name']
            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $purchases,
            'total_records' => count($purchases)
        ]);
    }
}