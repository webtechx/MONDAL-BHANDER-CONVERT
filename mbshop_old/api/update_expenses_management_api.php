<?php
class ExpensesManagementApiUpdateExpense {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($expenses_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($expenses_id) || !is_numeric($expenses_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Valid Expense ID is required']);
        }

        // Check for required POST fields
        if (!isset($_POST['expenses_category_id']) || !isset($_POST['expenses_date']) || 
            !isset($_POST['expenses_amount']) || !isset($_POST['trans_mode_id'])) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields missing']);
        }

        $expenses_category_id = trim($_POST['expenses_category_id']);
        $expenses_date = trim($_POST['expenses_date']);
        $expenses_amount = floatval($_POST['expenses_amount']);
        $trans_mode_id = trim($_POST['trans_mode_id']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        // Validate required fields
        if (empty($expenses_category_id) || empty($expenses_date) || $expenses_amount <= 0 || empty($trans_mode_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields cannot be empty or invalid']);
        }

        // Validate expenses_date format (e.g., YYYY-MM-DD)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenses_date) || !strtotime($expenses_date)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Invalid date format']);
        }

        // Initialize variables for file handling
        $expenses_files = null; // Set to null initially to indicate no file update
        $target_dir = "../uploads/expenses_files/";

        // Fetch the existing file name from the database
        $expenses_files_old = null;
        $query = "SELECT expenses_files FROM expenses_master WHERE expenses_id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $expenses_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $expenses_files_old = $row['expenses_files'] ?? null;
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Database error']);
        }

         // Handle file upload only if a new file is provided
        if (isset($_FILES['expenses_files']) && $_FILES['expenses_files']['error'] == UPLOAD_ERR_OK) {
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_ext = strtolower(pathinfo($_FILES["expenses_files"]["name"], PATHINFO_EXTENSION));
            $timestamp = date('YmdHis'); // Format: YYYYMMDDHHMMSS
            // Sanitize expenses_date by removing hyphens
            $sanitized_date = str_replace("-", "", $expenses_date);
            $unique_name = "EXP_IMG_" . $sanitized_date . "_" . $timestamp . "." . $file_ext;
            $target_file = $target_dir . $unique_name;
            $tmp_file = $_FILES["expenses_files"]["tmp_name"];

            // Validate file type
            $allowed_file_types = ['jpg', 'jpeg', 'png', 'pdf'];
            if (!in_array($file_ext, $allowed_file_types)) {
                http_response_code(400);
                return json_encode(['status' => 'error', 'message' => 'Unsupported file type']);
            }

            // Validate file size (e.g., max 5MB)
            if ($_FILES["expenses_files"]["size"] > 5 * 1024 * 1024) {
                http_response_code(400);
                return json_encode(['status' => 'error', 'message' => 'File size exceeds 5MB limit']);
            }

            // Handle JPEG files with rotation and compression
            if (in_array($file_ext, ['jpg', 'jpeg'])) {
                $image = imagecreatefromjpeg($tmp_file);
                if ($image === false) {
                    http_response_code(400);
                    return json_encode(['status' => 'error', 'message' => 'Invalid image file']);
                }

                // Check EXIF orientation and rotate if needed
                if (function_exists('exif_read_data')) {
                    $exif = @exif_read_data($tmp_file);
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
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to compress JPEG file']);
                }
                imagedestroy($image);
                $expenses_files = $unique_name;
            } else {
                // For non-JPEG files, move the file as-is
                if (!move_uploaded_file($tmp_file, $target_file)) {
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
                }
                $expenses_files = $unique_name;
            }

            // If the file was successfully uploaded or compressed, delete old file
            if (!empty($expenses_files_old) && file_exists($target_dir . $expenses_files_old)) {
                error_log("Deleting old file: $target_dir$expenses_files_old");
                unlink($target_dir . $expenses_files_old);
            }
        }

        mysqli_begin_transaction($this->conn);

        // Fetch original expense record
        $query = "SELECT expenses_date, expenses_amount FROM expenses_master WHERE expenses_id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            mysqli_rollback($this->conn);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Database error']);
        }
        mysqli_stmt_bind_param($stmt, "i", $expenses_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $original = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // Check if expense exists
        if (!$original) {
            mysqli_rollback($this->conn);
            http_response_code(404);
            return json_encode(['status' => 'error', 'message' => 'Expense not found']);
        }

        // Build the UPDATE query dynamically based on whether a new file was uploaded
        $query = "UPDATE expenses_master SET 
                  expenses_category_id = ?, expenses_date = ?, expenses_amount = ?, 
                  trans_mode_id = ?, description = ?" . 
                  ($expenses_files !== null ? ", expenses_files = ?" : "") . 
                  " WHERE expenses_id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            mysqli_rollback($this->conn);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Database error']);
        }

        // Bind parameters dynamically
        if ($expenses_files !== null) {
            mysqli_stmt_bind_param($stmt, "isdissi", $expenses_category_id, $expenses_date, $expenses_amount, 
                                  $trans_mode_id, $description, $expenses_files, $expenses_id);
        } else {
            mysqli_stmt_bind_param($stmt, "isdisi", $expenses_category_id, $expenses_date, $expenses_amount, 
                                  $trans_mode_id, $description, $expenses_id);
        }

        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            // Clean up uploaded file if database update fails
            if ($expenses_files !== null && file_exists($target_file)) {
                unlink($target_file);
            }
            mysqli_rollback($this->conn);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to update expense']);
        }
        mysqli_stmt_close($stmt);

        // Update daily_sale_report
        if ($original['expenses_date'] == $expenses_date) {
            $query = "SELECT expenses_amount FROM daily_sale_report WHERE report_date = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, "s", $expenses_date);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $new_amount = $row['expenses_amount'] - $original['expenses_amount'] + $expenses_amount;
                $query = "UPDATE daily_sale_report SET expenses_amount = ? WHERE report_date = ?";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "ds", $new_amount, $expenses_date);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            } else {
                $query = "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES (?, ?)";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "sd", $expenses_date, $expenses_amount);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to insert daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            }
            mysqli_stmt_close($stmt);
        } else {
            // Update or insert for original date
            $query = "SELECT expenses_amount FROM daily_sale_report WHERE report_date = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, "s", $original['expenses_date']);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $new_old_amount = $row['expenses_amount'] - $original['expenses_amount'];
                $query = "UPDATE daily_sale_report SET expenses_amount = ? WHERE report_date = ?";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "ds", $new_old_amount, $original['expenses_date']);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            } else {
                $neg_amount = -$original['expenses_amount'];
                $query = "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES (?, ?)";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "sd", $original['expenses_date'], $neg_amount);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to insert daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            }
            mysqli_stmt_close($stmt);

            // Update or insert for new date
            $query = "SELECT expenses_amount FROM daily_sale_report WHERE report_date = ?";
            $stmt = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt, "s", $expenses_date);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $new_amount = $row['expenses_amount'] + $expenses_amount;
                $query = "UPDATE daily_sale_report SET expenses_amount = ? WHERE report_date = ?";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "ds", $new_amount, $expenses_date);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to update daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            } else {
                $query = "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES (?, ?)";
                $stmt2 = mysqli_prepare($this->conn, $query);
                mysqli_stmt_bind_param($stmt2, "sd", $expenses_date, $expenses_amount);
                if (!mysqli_stmt_execute($stmt2)) {
                    error_log('Execute failed: ' . mysqli_stmt_error($stmt2));
                    mysqli_rollback($this->conn);
                    http_response_code(500);
                    return json_encode(['status' => 'error', 'message' => 'Failed to insert daily sale report']);
                }
                mysqli_stmt_close($stmt2);
            }
            mysqli_stmt_close($stmt);
        }

        mysqli_commit($this->conn);
        http_response_code(200);
        return json_encode(['status' => 'success', 'message' => 'Expense updated successfully']);
    }
}
?>