<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: POST");

class DeletePaymentAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_payment_file/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($vendor_payment_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($vendor_payment_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor payment ID is required']);
        }

        $vendor_payment_id = mysqli_real_escape_string($this->conn, $vendor_payment_id);
        $query = mysqli_query($this->conn, "SELECT vendor_id, vendor_purchase_id, tnx_amount, tnx_file, tnx_date FROM vendor_payment WHERE vendor_payment_id = '$vendor_payment_id'");
        $result = mysqli_fetch_assoc($query);

        if (!$result) {
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Payment record not found']);
        }

        $vendor_id = $result['vendor_id'];
        $vendor_purchase_id = $result['vendor_purchase_id'];
        $tnx_amount = $result['tnx_amount'];
        $file_name = $result['tnx_file'];
        $tnx_date = $result['tnx_date'];

        if (!empty($file_name) && file_exists($this->target_dir . $file_name)) {
            unlink($this->target_dir . $file_name);
        }

        $delete_query = mysqli_query($this->conn, "DELETE FROM `vendor_payment` WHERE vendor_payment_id = '$vendor_payment_id'");

        if ($delete_query) {
            mysqli_query($this->conn, "UPDATE vendor_due 
                                SET due_amount = due_amount + '$tnx_amount' 
                                WHERE vendor_id = '$vendor_id'");

            if ($vendor_purchase_id) {
                mysqli_query($this->conn, "UPDATE vendor_purchase 
                                    SET paid_amount = paid_amount - '$tnx_amount',
                                        due_amount = bill_amount - paid_amount,
                                        status = CASE WHEN due_amount = 0 THEN 'FULL PAID' ELSE 'DUE' END
                                    WHERE vendor_purchase_id = '$vendor_purchase_id'");
            }

            // Update daily_sale_report
            $check_existing = mysqli_query($this->conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
            if (mysqli_num_rows($check_existing) > 0) {
                $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments - '$tnx_amount' WHERE report_date = '$tnx_date'";
                if (!mysqli_query($this->conn, $sql)) {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report: ' . mysqli_error($this->conn)]);
                }
            }

            http_response_code(200);
            return json_encode(['status' => 'success', 'message' => 'Payment deleted successfully']);
        } else {
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Error deleting record: ' . mysqli_error($this->conn)]);
        }
    }
}