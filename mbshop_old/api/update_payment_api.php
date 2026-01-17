<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: POST");

class UpdatePaymentAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_payment_file/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($data, $files = []) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (!isset($data['vendor_payment_id']) || empty($data['vendor_payment_id'])) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor payment ID is required']);
        }

        $vendor_payment_id = mysqli_real_escape_string($this->conn, $data['vendor_payment_id']);
        $vendor_id = mysqli_real_escape_string($this->conn, $data['vendor_id'] ?? '');
        $tnx_date = mysqli_real_escape_string($this->conn, $data['tnx_date'] ?? '');
        $tnx_amount = floatval($data['tnx_amount'] ?? 0);
        $trans_mode_id = isset($data['trans_mode_id']) ? mysqli_real_escape_string($this->conn, $data['trans_mode_id']) : null;
        $tnx_remarks = mysqli_real_escape_string($this->conn, $data['tnx_remarks'] ?? '');

        // Get original values for file handling and updates
        $original = mysqli_fetch_assoc(mysqli_query($this->conn, "SELECT vendor_id, vendor_purchase_id, tnx_amount, tnx_file 
                                                                FROM vendor_payment 
                                                                WHERE vendor_payment_id = '$vendor_payment_id'"));
        if (!$original) {
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Payment not found']);
        }

        $vendor_id_old = $original['vendor_id'];
        $vendor_purchase_id = $original['vendor_purchase_id'];
        $tnx_amount_old = $original['tnx_amount'];
        $old_file_name = $original['tnx_file'];

        // Handle file upload
        $tnx_file_query = "";
        if (!empty($files['tnx_file']['name'])) {
            $original_file_name = $files['tnx_file']['name'];
            $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
            $unique_file_name = 'VENDOR_TNX_' . $vendor_id . '_' . date('YmdHis') . '_' . uniqid() . '.' . $file_extension;
            $target_file = $this->target_dir . $unique_file_name;
            $temp_file = $files['tnx_file']['tmp_name'];

            // Handle JPEG files with rotation and compression
            if (in_array($file_extension, ['jpg', 'jpeg'])) {
                $image = imagecreatefromjpeg($temp_file);
                if ($image === false) {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to process image']);
                }

                // Check EXIF orientation and rotate if needed
                if (function_exists('exif_read_data')) {
                    $exif = @exif_read_data($temp_file);
                    if ($exif && isset($exif['Orientation'])) {
                        switch ($exif['Orientation']) {
                            case 3:
                                $image = imagerotate($image, 180, 0);
                                break;
                            case 6:
                                $image = imagerotate($image, -90, 0);
                                break;
                            case 8:
                                $image = imagerotate($image, 90, 0);
                                break;
                        }
                    }
                }

                // Compress the image to 50% quality
                if (imagejpeg($image, $target_file, 50)) {
                    // Delete old file if it exists
                    if (!empty($old_file_name) && file_exists($this->target_dir . $old_file_name)) {
                        unlink($this->target_dir . $old_file_name);
                    }
                    $tnx_file_query = ", tnx_file='$unique_file_name'";
                } else {
                    imagedestroy($image);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Image compression failed']);
                }
                imagedestroy($image);
            } else {
                // For non-JPEG files, just move the file as-is
                if (move_uploaded_file($temp_file, $target_file)) {
                    // Delete old file if it exists
                    if (!empty($old_file_name) && file_exists($this->target_dir . $old_file_name)) {
                        unlink($this->target_dir . $old_file_name);
                    }
                    $tnx_file_query = ", tnx_file='$unique_file_name'";
                } else {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'File upload failed']);
                }
            }
        }

        $update_query = "UPDATE vendor_payment 
                         SET vendor_id='$vendor_id', 
                             tnx_date='$tnx_date', 
                             tnx_amount='$tnx_amount', 
                             trans_mode_id='$trans_mode_id', 
                             tnx_remarks='$tnx_remarks'
                             $tnx_file_query
                         WHERE vendor_payment_id='$vendor_payment_id'";
        
        if (mysqli_query($this->conn, $update_query)) {
            // Update vendor_due: revert old amount, apply new amount
            $revert_due = mysqli_query($this->conn, "UPDATE vendor_due 
                                                    SET due_amount = due_amount + '$tnx_amount_old' 
                                                    WHERE vendor_id = '$vendor_id_old'");
            $deduct_due = mysqli_query($this->conn, "UPDATE vendor_due 
                                                    SET due_amount = due_amount - '$tnx_amount' 
                                                    WHERE vendor_id = '$vendor_id'");
            
            if ($vendor_purchase_id) {
                // Update vendor_purchase: revert old payment, apply new payment
                mysqli_query($this->conn, "UPDATE vendor_purchase 
                                          SET paid_amount = paid_amount - '$tnx_amount_old' 
                                          WHERE vendor_purchase_id = '$vendor_purchase_id'");
                mysqli_query($this->conn, "UPDATE vendor_purchase 
                                          SET paid_amount = paid_amount + '$tnx_amount',
                                              due_amount = bill_amount - paid_amount,
                                              status = CASE WHEN due_amount = 0 THEN 'FULL PAID' ELSE 'DUE' END
                                          WHERE vendor_purchase_id = '$vendor_purchase_id'");
                
                // If payment details changed significantly, recreate payment linkage
                mysqli_query($this->conn, "DELETE FROM vendor_payment 
                                          WHERE vendor_purchase_id = '$vendor_purchase_id' 
                                          AND vendor_payment_id != '$vendor_payment_id'");
                if ($tnx_amount > 0) {
                    $this->createPayment($vendor_id, $vendor_purchase_id, $tnx_date, $tnx_amount, $trans_mode_id, $tnx_remarks);
                }
            }
            // Update daily_sale_report (adjust for the difference)
            $amount_diff = $tnx_amount - $tnx_amount_old; // New amount - old amount
            $check_existing = mysqli_query($this->conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
            if (mysqli_num_rows($check_existing) == 0) {
                if ($amount_diff != 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$tnx_date', '$amount_diff')";
                    if (!mysqli_query($this->conn, $sql)) {
                        http_response_code(500);
                        return json_encode(['status' => 'error', 'message' => 'Failed to insert daily sale report: ' . mysqli_error($this->conn)]);
                    }
                }
            } else {
                $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + '$amount_diff' WHERE report_date = '$tnx_date'";
                if (!mysqli_query($this->conn, $sql)) {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report: ' . mysqli_error($this->conn)]);
                }
            }


            http_response_code(200);
            return json_encode(['status' => 'success', 'message' => 'Payment updated successfully']);
        }
        
        http_response_code(500);
        return json_encode(['status' => 'error', 'message' => 'Failed to update: ' . mysqli_error($this->conn)]);
    }

    private function createPayment($vendor_id, $vendor_purchase_id, $tnx_date, $tnx_amount, $trans_mode_id, $remarks) {
        $sql = "INSERT INTO vendor_payment (vendor_id, vendor_purchase_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks) 
                VALUES ('$vendor_id', '$vendor_purchase_id', '$tnx_date', '$tnx_amount', '$trans_mode_id', '$remarks')";
        mysqli_query($this->conn, $sql);
    }
}