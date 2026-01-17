<?php
include_once '../db/conn.php';
header("Access-Control-Allow-Methods: POST");

class CreatePaymentAPI {
    private $conn;
    private $target_dir = "../uploads/vendor_payment_file/";

    // Ensure the target directory exists
    private function ensureTargetDirExists() {
        if (!is_dir($this->target_dir)) {
            mkdir($this->target_dir, 0777, true);
        }
    }


    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($data, $files = []) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        $required_fields = ['vendor_id', 'tnx_date', 'tnx_amount', 'trans_mode_id'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                http_response_code(400);
                return json_encode(['status' => 'error', 'message' => "$field is required"]);
            }
        }

        $vendor_id = mysqli_real_escape_string($this->conn, $data['vendor_id']);
        $tnx_date = mysqli_real_escape_string($this->conn, $data['tnx_date']);
        $tnx_amount = floatval($data['tnx_amount']);
        $trans_mode_id = mysqli_real_escape_string($this->conn, $data['trans_mode_id']);
        $tnx_remarks = isset($data['tnx_remarks']) ? mysqli_real_escape_string($this->conn, $data['tnx_remarks']) : '';

        $tnx_file = '';
        if (!empty($files['tnx_file']['name'])) {
            // Ensure the target directory exists before file operations
            $this->ensureTargetDirExists();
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
                    $tnx_file = $unique_file_name;
                } else {
                    imagedestroy($image);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Image compression failed']);
                }
                imagedestroy($image);
            } else {
                // For non-JPEG files, just move the file as-is
                if (move_uploaded_file($temp_file, $target_file)) {
                    $tnx_file = $unique_file_name;
                } else {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'File upload failed']);
                }
            }

            // Optional: Include file size in response
            $file_size = round(filesize($target_file) / 1024, 2); // Size in KB
        }

        $sql = "INSERT INTO vendor_payment (vendor_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks, tnx_file) 
                VALUES ('$vendor_id', '$tnx_date', '$tnx_amount', '$trans_mode_id', '$tnx_remarks', '$tnx_file')";
        $query = mysqli_query($this->conn, $sql);

        if ($query) {
            $update_due = mysqli_query($this->conn, "UPDATE vendor_due SET due_amount = due_amount - '$tnx_amount' WHERE vendor_id = '$vendor_id'");
            if ($update_due) {
                // Update daily_sale_report
                $check_existing = mysqli_query($this->conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
                if (mysqli_num_rows($check_existing) == 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$tnx_date', '$tnx_amount')";
                    if (!mysqli_query($this->conn, $sql)) {
                        http_response_code(500);
                        return json_encode(['status' => 'error', 'message' => 'Failed to insert daily sale report: ' . mysqli_error($this->conn)]);
                    }
                } else {
                    $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + '$tnx_amount' WHERE report_date = '$tnx_date'";
                    if (!mysqli_query($this->conn, $sql)) {
                        http_response_code(500);
                        return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report: ' . mysqli_error($this->conn)]);
                    }
                }

                http_response_code(201);
                return json_encode(['status' => 'success', 'message' => 'Payment added successfully']);
            } else {
                http_response_code(500);
                return json_encode(['status' => 'error', 'message' => 'Failed to update vendor due: ' . mysqli_error($this->conn)]);
            }
        } else {
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to create payment: ' . mysqli_error($this->conn)]);
        }
    }
}