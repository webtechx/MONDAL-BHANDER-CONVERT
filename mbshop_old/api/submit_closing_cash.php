<?php
include_once '../db/conn.php'; // Include database configuration file

// Helper function to send JSON response
function sendResponse($status, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

try {
    // Check if request is POST and has submit_closing_shop
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit_closing_shop'])) {
        sendResponse('error', 'Invalid request method or missing submit parameter');
    }

    // Validate input
    $closing_cash = isset($_POST['closing_cash']) ? floatval($_POST['closing_cash']) : null;
    $report_date = date('Y-m-d');

    if ($closing_cash === null || $closing_cash < 0) {
        sendResponse('error', 'Invalid closing cash amount');
    }

    // Check if today's record exists
    $query = "SELECT * FROM daily_sale_report WHERE report_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $report_date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        sendResponse('error', 'Database query failed: ' . mysqli_error($conn));
    }

    if (mysqli_num_rows($result) > 0) {
        // Update closing cash
        $query = "UPDATE daily_sale_report SET closing_cash = ? WHERE report_date = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ds', $closing_cash, $report_date);
        if (!mysqli_stmt_execute($stmt)) {
            sendResponse('error', 'Failed to update closing cash: ' . mysqli_error($conn));
        }
    } else {
        // Insert new record with closing cash
        $query = "INSERT INTO daily_sale_report (report_date, closing_cash) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'sd', $report_date, $closing_cash);
        if (!mysqli_stmt_execute($stmt)) {
            sendResponse('error', 'Failed to insert new daily report: ' . mysqli_error($conn));
        }
    }

    sendResponse('success', 'Shop closed successfully', [
        'closing_cash' => $closing_cash,
        'report_date' => $report_date
    ]);
} catch (Exception $e) {
    sendResponse('error', 'Server error: ' . $e->getMessage());
}
?>