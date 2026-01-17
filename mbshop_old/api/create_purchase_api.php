<?php
header("Access-Control-Allow-Methods: POST");

class CreatePurchaseAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_purchase_files/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($data, $files) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $required_fields = ['bill_type_id', 'vendor_id', 'purchase_date', 'bill_no', 'bill_amount', 'paid_amount'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                http_response_code(400);
                return json_encode(['status' => 'error', 'message' => "$field is required"]);
            }
        }

        mysqli_begin_transaction($this->conn);
        try {
            $bill_type_id = trim(mysqli_real_escape_string($this->conn, $data['bill_type_id']));
            $vendor_id = trim(mysqli_real_escape_string($this->conn, $data['vendor_id']));
            $purchase_date = trim(mysqli_real_escape_string($this->conn, $data['purchase_date']));
            $bill_no = trim(mysqli_real_escape_string($this->conn, $data['bill_no']));
            $bill_amount = floatval(trim(mysqli_real_escape_string($this->conn, $data['bill_amount'])));
            $paid_amount = floatval(trim(mysqli_real_escape_string($this->conn, $data['paid_amount'])));
            $due_amount = $bill_amount - $paid_amount;
            $remarks = isset($data['remarks']) ? trim(mysqli_real_escape_string($this->conn, $data['remarks'])) : '';
            $trans_mode_id = isset($data['trans_mode_id']) ? mysqli_real_escape_string($this->conn, $data['trans_mode_id']) : null;
            $status = ($due_amount > 0) ? "DUE" : "FULL PAID";

                  // File Upload Handling for Multiple Files
            $bill_files = [];
            if (!is_dir($this->target_dir)) {
                if (!mkdir($this->target_dir, 0777, true)) {
                    throw new Exception("Could not create directory {$this->target_dir}");
                }
            }

            if (!empty($files['bill_file']['name'][0])) {
                $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                $file_count = count($files['bill_file']['name']);

                for ($i = 0; $i < $file_count; $i++) {
                    if (!empty($files['bill_file']['name'][$i])) {
                        $original_file_name = $files['bill_file']['name'][$i];
                        $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
                        if (!in_array($file_extension, $allowed_extensions)) {
                            throw new Exception("Invalid file type for $original_file_name. Only PDF, JPG, JPEG, PNG allowed.");
                        }
                        $unique_file_name = 'VENDOR_BILL_' . $vendor_id . '_' . date('dmY_hisA') . '_' . ($i + 1) . '.' . $file_extension;
                        $target_file = $this->target_dir . $unique_file_name;
                        $temp_file = $files['bill_file']['tmp_name'][$i];

                        // Handle JPEG files with rotation and compression
                        if (in_array($file_extension, ['jpg', 'jpeg'])) {
                            $image = imagecreatefromjpeg($temp_file);
                            if ($image === false) {
                                throw new Exception("Failed to process image $original_file_name");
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
                            if (!imagejpeg($image, $target_file, 50)) {
                                imagedestroy($image);
                                throw new Exception("Image compression failed for $original_file_name");
                            }
                            imagedestroy($image);
                            $bill_files[] = $unique_file_name;
                        } else {
                            // For non-JPEG files, just move the file as-is
                            if (!move_uploaded_file($temp_file, $target_file)) {
                                throw new Exception("Failed to upload file $original_file_name");
                            }
                            $bill_files[] = $unique_file_name;
                        }
                    }
                }
            }

            // Convert bill_files array to JSON
            $bill_file_json = !empty($bill_files) ? json_encode($bill_files) : '';

            // Insert into vendor_purchase
            $sql = "INSERT INTO vendor_purchase (bill_type_id, vendor_id, purchase_date, bill_no, bill_amount, paid_amount, due_amount, status, remarks, bill_file) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($this->conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssdddsss', $bill_type_id, $vendor_id, $purchase_date, $bill_no, $bill_amount, $paid_amount, $due_amount, $status, $remarks, $bill_file_json);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to insert purchase: " . mysqli_error($this->conn));
            }
            $vendor_purchase_id = mysqli_insert_id($this->conn);
            mysqli_stmt_close($stmt);

            // Update vendor_due
            $check_due_query = mysqli_query($this->conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = '$vendor_id'");
            if (mysqli_num_rows($check_due_query) > 0) {
                $existing_due = mysqli_fetch_assoc($check_due_query);
                $new_due_amount = $existing_due['due_amount'] + $due_amount;
                $sql = "UPDATE vendor_due SET due_amount = ? WHERE vendor_id = ?";
                $stmt = mysqli_prepare($this->conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ds', $new_due_amount, $vendor_id);
            } else {
                $new_due_amount = $due_amount;
                $sql = "INSERT INTO vendor_due (vendor_id, due_amount) VALUES (?, ?)";
                $stmt = mysqli_prepare($this->conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sd', $vendor_id, $new_due_amount);
            }
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update vendor_due: " . mysqli_error($this->conn));
            }
            mysqli_stmt_close($stmt);

              $tnx_date = $purchase_date;


            // Update daily_sale_report purchase
            $check_existing_1 = mysqli_query($this->conn, "SELECT total_vendor_purchase FROM daily_sale_report WHERE report_date = '$tnx_date'");
            if (mysqli_num_rows($check_existing_1) == 0) {
                $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES ('$tnx_date', '$bill_amount')";
            } else {
                $sql = "UPDATE daily_sale_report SET total_vendor_purchase = total_vendor_purchase + '$bill_amount' WHERE report_date = '$tnx_date'";
            }
            if (!mysqli_query($this->conn, $sql)) {
                throw new Exception("Failed to update daily_sale_report: " . mysqli_error($this->conn));
            }

            // Insert vendor payment record if paid_amount > 0
            if ($paid_amount > 0) {
                $sql = "INSERT INTO vendor_payment (vendor_id, vendor_purchase_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($this->conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sisdss', $vendor_id, $vendor_purchase_id, $tnx_date, $paid_amount, $trans_mode_id, $remarks);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to insert payment: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt);

                // Update daily_sale_report
                $check_existing_2 = mysqli_query($this->conn, "SELECT total_vendor_payments FROM daily_sale_report WHERE report_date = '$tnx_date'");
                if (mysqli_num_rows($check_existing_2) == 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES (?, ?)";
                    $stmt = mysqli_prepare($this->conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sd', $tnx_date, $paid_amount);
                } else {
                    $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + ? WHERE report_date = ?";
                    $stmt = mysqli_prepare($this->conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ds', $paid_amount, $tnx_date);
                }
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to update daily_sale_report: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt);
            }

            mysqli_commit($this->conn);
            http_response_code(201);
            return json_encode([
                'status' => 'success',
                'message' => 'Purchase created successfully',
                'vendor_purchase_id' => $vendor_purchase_id
            ]);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            foreach ($bill_files as $file) {
                if (file_exists($this->target_dir . $file)) {
                    unlink($this->target_dir . $file);
                }
            }
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}