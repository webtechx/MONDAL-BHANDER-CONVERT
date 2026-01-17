<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: POST");

class UpdatePurchaseAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_purchase_files/";

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($data, $files = []) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $required_fields = ['vendor_purchase_id', 'vendor_id', 'purchase_date', 'bill_type_id', 'bill_amount', 'paid_amount'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                http_response_code(400);
                return json_encode(['status' => 'error', 'message' => "$field is required"]);
            }
        }

        mysqli_begin_transaction($this->conn);
        try {
            $vendor_purchase_id = trim(mysqli_real_escape_string($this->conn, $data['vendor_purchase_id']));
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
            $delete_files = isset($data['delete_files']) ? (array)$data['delete_files'] : [];

            // Log received delete_files
            error_log("Received delete_files: " . print_r($delete_files, true));

            // Fetch original values
            $stmt = mysqli_prepare($this->conn, "SELECT bill_amount, paid_amount, bill_file, vendor_id, purchase_date 
                                                FROM vendor_purchase 
                                                WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, "s", $vendor_purchase_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$result) {
                throw new Exception("Purchase record not found");
            }
            $bill_amount_old = floatval($result['bill_amount']);
            $paid_amount_old = floatval($result['paid_amount']);
            $bill_file_old = $result['bill_file'];
            $vendor_id_old = $result['vendor_id'];
            $purchase_date_old = $result['purchase_date'];

            // Decode existing bill files
            $existing_files = !empty($bill_file_old) ? json_decode($bill_file_old, true) : [];
            if (!is_array($existing_files)) {
                $existing_files = [];
            }
            $original_file_count = count($existing_files);

            // Handle file deletions
            $deleted_file_count = 0;
            $failed_deletions = [];
            foreach ($delete_files as $index) {
                // Validate index
                if (!is_numeric($index) || $index < 0 || $index >= $original_file_count) {
                    error_log("Invalid delete_files index: $index (max: " . ($original_file_count - 1) . ")");
                    $failed_deletions[] = "Index $index is invalid";
                    continue;
                }
                $index = (int)$index;
                if (isset($existing_files[$index])) {
                    $file_to_delete = $existing_files[$index];
                    $file_path = $this->target_dir . $file_to_delete;
                    error_log("Attempting to delete file: $file_path");
                    if (file_exists($file_path)) {
                        if (unlink($file_path)) {
                            $deleted_file_count++;
                            error_log("Successfully deleted file: $file_path");
                        } else {
                            error_log("Failed to delete file: $file_path");
                            $failed_deletions[] = "Could not delete $file_to_delete";
                        }
                    } else {
                        error_log("File not found: $file_path");
                        $failed_deletions[] = "File $file_to_delete not found";
                    }
                    unset($existing_files[$index]);
                }
            }
            $existing_files = array_values($existing_files);
            $remaining_file_count = count($existing_files);
            
            // Handle new file uploads
            $new_files = [];
            $new_file_count = 0;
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
                        $unique_file_name = 'VENDOR_BILL_' . $vendor_id . '_' . date('dmY_hisA') . '_' . (count($existing_files) + $i + 1) . '.' . $file_extension;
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
                            $new_files[] = $unique_file_name;
                            $new_file_count++;
                        } else {
                            // For non-JPEG files, just move the file as-is
                            if (!move_uploaded_file($temp_file, $target_file)) {
                                throw new Exception("Failed to upload file $original_file_name");
                            }
                            $new_files[] = $unique_file_name;
                            $new_file_count++;
                        }
                    }
                }
            }
            // Combine existing and new files
            $bill_files = array_merge($existing_files, $new_files);
            $bill_file_json = !empty($bill_files) ? json_encode($bill_files) : '';

            // Update vendor_purchase
            $stmt = mysqli_prepare($this->conn, "UPDATE vendor_purchase 
                                                SET bill_type_id = ?, vendor_id = ?, purchase_date = ?, bill_no = ?, 
                                                    bill_amount = ?, paid_amount = ?, due_amount = ?, status = ?, 
                                                    remarks = ?, bill_file = ? 
                                                WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, "ssssdddssss", $bill_type_id, $vendor_id, $purchase_date, $bill_no, 
                                  $bill_amount, $paid_amount, $due_amount, $status, $remarks, $bill_file_json, $vendor_purchase_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update purchase: " . mysqli_error($this->conn));
            }
            mysqli_stmt_close($stmt);

            // Update vendor_due
            if ($vendor_id_old == $vendor_id) {
                $due_diff = ($bill_amount - $paid_amount) - ($bill_amount_old - $paid_amount_old);
                $stmt = mysqli_prepare($this->conn, "UPDATE vendor_due SET due_amount = due_amount + ? WHERE vendor_id = ?");
                mysqli_stmt_bind_param($stmt, "ds", $due_diff, $vendor_id);
            } else {
                $old_due_diff = $bill_amount_old - $paid_amount_old;
                $stmt = mysqli_prepare($this->conn, "UPDATE vendor_due SET due_amount = due_amount - ? WHERE vendor_id = ?");
                mysqli_stmt_bind_param($stmt, "ds", $old_due_diff, $vendor_id_old);
                if (!mysqli_stmt_execute($stmt) && mysqli_affected_rows($this->conn) == 0) {
                    $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO vendor_due (vendor_id, due_amount) VALUES (?, ?)");
                    $zero = 0.00;
                    mysqli_stmt_bind_param($stmt_insert, "sd", $vendor_id_old, $zero);
                    mysqli_stmt_execute($stmt_insert);
                    mysqli_stmt_close($stmt_insert);
                }
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($this->conn, "UPDATE vendor_due SET due_amount = due_amount + ? WHERE vendor_id = ?");
                mysqli_stmt_bind_param($stmt, "ds", $due_amount, $vendor_id);
            }
            if (!mysqli_stmt_execute($stmt)) {
                $stmt_check = mysqli_prepare($this->conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = ?");
                mysqli_stmt_bind_param($stmt_check, "s", $vendor_id);
                mysqli_stmt_execute($stmt_check);
                if (mysqli_num_rows(mysqli_stmt_get_result($stmt_check)) == 0) {
                    $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO vendor_due (vendor_id, due_amount) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt_insert, "sd", $vendor_id, $due_amount);
                    if (!mysqli_stmt_execute($stmt_insert)) {
                        throw new Exception("Failed to insert vendor_due: " . mysqli_error($this->conn));
                    }
                    mysqli_stmt_close($stmt_insert);
                } else {
                    throw new Exception("Failed to update vendor_due: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt_check);
            }
            mysqli_stmt_close($stmt);

            // Update vendor_payment
            $stmt = mysqli_prepare($this->conn, "DELETE FROM vendor_payment WHERE vendor_purchase_id = ?");
            mysqli_stmt_bind_param($stmt, "s", $vendor_purchase_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete old payment: " . mysqli_error($this->conn));
            }
            mysqli_stmt_close($stmt);

            if ($paid_amount > 0) {
                $stmt = mysqli_prepare($this->conn, "INSERT INTO vendor_payment (vendor_id, vendor_purchase_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks) 
                                                    VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssdss", $vendor_id, $vendor_purchase_id, $purchase_date, $paid_amount, $trans_mode_id, $remarks);
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to insert payment: " . mysqli_error($this->conn));
                }
                mysqli_stmt_close($stmt);
            }

            // Update daily_sale_report for total_vendor_payments
            $amount_diff = $paid_amount - $paid_amount_old;
            if ($amount_diff != 0 || $purchase_date != $purchase_date_old) {
                if ($paid_amount_old > 0) {
                    $stmt = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                        SET total_vendor_payments = total_vendor_payments - ? 
                                                        WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, "ds", $paid_amount_old, $purchase_date_old);
                    if (!mysqli_stmt_execute($stmt) && mysqli_affected_rows($this->conn) == 0) {
                        $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES (?, ?)");
                        $zero = 0.00;
                        mysqli_stmt_bind_param($stmt_insert, "sd", $purchase_date_old, $zero);
                        mysqli_stmt_execute($stmt_insert);
                        mysqli_stmt_close($stmt_insert);
                    }
                    mysqli_stmt_close($stmt);
                }

                if ($paid_amount > 0) {
                    $stmt = mysqli_prepare($this->conn, "SELECT total_vendor_payments FROM daily_sale_report WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, "s", $purchase_date);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    if (mysqli_num_rows($result) == 0) {
                        $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES (?, ?)");
                        mysqli_stmt_bind_param($stmt_insert, "sd", $purchase_date, $paid_amount);
                        if (!mysqli_stmt_execute($stmt_insert)) {
                            throw new Exception("Failed to insert daily_sale_report total_vendor_payments: " . mysqli_error($this->conn));
                        }
                        mysqli_stmt_close($stmt_insert);
                    } else {
                        $stmt_update = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                                   SET total_vendor_payments = total_vendor_payments + ? 
                                                                   WHERE report_date = ?");
                        mysqli_stmt_bind_param($stmt_update, "ds", $paid_amount, $purchase_date);
                        if (!mysqli_stmt_execute($stmt_update)) {
                            throw new Exception("Failed to update daily_sale_report total_vendor_payments: " . mysqli_error($this->conn));
                        }
                        mysqli_stmt_close($stmt_update);
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            // Update daily_sale_report for total_vendor_purchase
            $bill_amount_diff = $bill_amount - $bill_amount_old;
            if ($bill_amount_diff != 0 || $purchase_date != $purchase_date_old) {
                if ($bill_amount_old > 0) {
                    $stmt = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                        SET total_vendor_purchase = total_vendor_purchase - ? 
                                                        WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, "ds", $bill_amount_old, $purchase_date_old);
                    if (!mysqli_stmt_execute($stmt) && mysqli_affected_rows($this->conn) == 0) {
                        $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES (?, ?)");
                        $zero = 0.00;
                        mysqli_stmt_bind_param($stmt_insert, "sd", $purchase_date_old, $zero);
                        mysqli_stmt_execute($stmt_insert);
                        mysqli_stmt_close($stmt_insert);
                    }
                    mysqli_stmt_close($stmt);
                }

                if ($bill_amount > 0) {
                    $stmt = mysqli_prepare($this->conn, "SELECT total_vendor_purchase FROM daily_sale_report WHERE report_date = ?");
                    mysqli_stmt_bind_param($stmt, "s", $purchase_date);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    if (mysqli_num_rows($result) == 0) {
                        $stmt_insert = mysqli_prepare($this->conn, "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES (?, ?)");
                        mysqli_stmt_bind_param($stmt_insert, "sd", $purchase_date, $bill_amount);
                        if (!mysqli_stmt_execute($stmt_insert)) {
                            throw new Exception("Failed to insert daily_sale_report total_vendor_purchase: " . mysqli_error($this->conn));
                        }
                        mysqli_stmt_close($stmt_insert);
                    } else {
                        $stmt_update = mysqli_prepare($this->conn, "UPDATE daily_sale_report 
                                                                   SET total_vendor_purchase = total_vendor_purchase + ? 
                                                                   WHERE report_date = ?");
                        mysqli_stmt_bind_param($stmt_update, "ds", $bill_amount, $purchase_date);
                        if (!mysqli_stmt_execute($stmt_update)) {
                            throw new Exception("Failed to update daily_sale_report total_vendor_purchase: " . mysqli_error($this->conn));
                        }
                        mysqli_stmt_close($stmt_update);
                    }
                    mysqli_stmt_close($stmt);
                }
            }

            mysqli_commit($this->conn);
            http_response_code(200);
            return json_encode([
                'status' => 'success',
                'message' => 'Purchase updated successfully',
                'file_report' => [
                    'original_files' => $original_file_count,
                    'files_deleted' => $deleted_file_count,
                    'new_files_added' => $new_file_count,
                    'remaining_files' => $remaining_file_count,
                    'failed_deletions' => $failed_deletions
                ]
            ]);
        } catch (Exception $e) {
            mysqli_rollback($this->conn);
            foreach ($new_files as $file) {
                if (file_exists($this->target_dir . $file)) {
                    unlink($this->target_dir . $file);
                }
            }
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}