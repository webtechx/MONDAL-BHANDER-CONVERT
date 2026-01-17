<?php
include_once '../db/conn.php'; // Include your database configuration file

class SaleReportController {
    private $conn;

    // Constructor to initialize database connection
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // Helper function to send JSON response
    private function sendResponse($status, $message, $data = [], $extra = []) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data,
            'extra' => $extra
        ]);
        exit;
    }

    // API Action: Get Sale Report (GET)
    public function getSaleReport() {
        try {
            // Get from_date and to_date from GET parameters
            $from_date = isset($_GET['from_date']) ? mysqli_real_escape_string($this->conn, $_GET['from_date']) : '';
            $to_date = isset($_GET['to_date']) ? mysqli_real_escape_string($this->conn, $_GET['to_date']) : '';

            // Validate date format (YYYY-MM-DD)
            if ($from_date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                throw new Exception("Invalid from_date format. Use YYYY-MM-DD.");
            }
            if ($to_date && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                throw new Exception("Invalid to_date format. Use YYYY-MM-DD.");
            }

            // Base query
            $query = "SELECT * FROM daily_sale_report WHERE 1 = 1";

            // Add date filters if provided
            if ($from_date) {
                $query .= " AND report_date >= '$from_date'";
            }
            if ($to_date) {
                $query .= " AND report_date <= '$to_date'";
            }

            $query .= " ORDER BY report_date DESC";

            $result = mysqli_query($this->conn, $query);

            if (!$result) {
                throw new Exception("Database query failed: " . mysqli_error($this->conn));
            }

            $reports = [];
            $grand_total_sales = 0;
            while ($row = mysqli_fetch_assoc($result)) {
                $grand_total_sales += (float)$row['total_sales'];
                $reports[] = [
                    'report_date' => (new DateTime($row['report_date']))->format('d/m/Y'),
                    'opening_cash' => number_format((float)$row['opening_cash'], 2, '.', ''),
                    'total_vendor_payments' => number_format((float)$row['total_vendor_payments'], 2, '.', ''),
                    'expenses_amount' => number_format((float)$row['expenses_amount'], 2, '.', ''),
                    'closing_cash' => number_format((float)$row['closing_cash'], 2, '.', ''),
                    'total_sales' => number_format((float)$row['total_sales'], 2, '.', '')
                ];
            }

            $extra = [
                'grand_total_sales' => number_format($grand_total_sales, 2, '.', '')
            ];

            $this->sendResponse('success', 'Sale report fetched successfully', $reports, $extra);
        } catch (Exception $e) {
            $this->sendResponse('error', 'Failed to fetch sale report: ' . $e->getMessage());
        }
    }
}

// Example Usage (API Router)
try {
    // Assuming $conn is your MySQLi connection
    $controller = new SaleReportController($conn);

    // Simple routing based on request parameter
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    switch ($action) {
        case 'sale_report':
            $controller->getSaleReport();
            break;
        default:
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            exit;
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}