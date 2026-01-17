<?php
class ExpensesManagementApiAddExpense {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (!isset($_POST['expenses_category_id']) || !isset($_POST['expenses_date']) || 
            !isset($_POST['expenses_amount']) || !isset($_POST['trans_mode_id'])) { // Changed 'amount' to 'expenses_amount'
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields missing']);
        }

        $expenses_category_id = trim($_POST['expenses_category_id']);
        $expenses_date = trim($_POST['expenses_date']);
        $expenses_amount = floatval($_POST['expenses_amount']); // Changed 'amount' to 'expenses_amount'
        $trans_mode_id = trim($_POST['trans_mode_id']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if (empty($expenses_category_id) || empty($expenses_date) || empty($expenses_amount) || empty($trans_mode_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Required fields cannot be empty']);
        }
        // Initialize variables for file handling
        $expenses_files = '';
        $target_dir = "../uploads/expenses_files/";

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
        }

        mysqli_begin_transaction($this->conn);

        $query = "INSERT INTO expenses_master (expenses_category_id, expenses_date, expenses_amount, trans_mode_id, description, expenses_files) 
                  VALUES (?, ?, ?, ?, ?, ?)"; // Changed 'amount' to 'expenses_amount'
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "isdiss", $expenses_category_id, $expenses_date, $expenses_amount, $trans_mode_id, $description, $expenses_files);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $query = "SELECT expenses_amount FROM daily_sale_report WHERE report_date = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $expenses_date);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (!mysqli_num_rows($result)) {
            $query = "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES (?, ?)";
            $stmt2 = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt2, "sd", $expenses_date, $expenses_amount);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        } else {
            $row = mysqli_fetch_assoc($result);
            $new_amount = $row['expenses_amount'] + $expenses_amount;
            $query = "UPDATE daily_sale_report SET expenses_amount = ? WHERE report_date = ?";
            $stmt2 = mysqli_prepare($this->conn, $query);
            mysqli_stmt_bind_param($stmt2, "ds", $new_amount, $expenses_date);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }
        mysqli_stmt_close($stmt);

        mysqli_commit($this->conn);
        http_response_code(201);
        return json_encode(['status' => 'success', 'message' => 'Expense added successfully']);
    }
}
?>