<?php
include_once '../db/conn.php'; // Include your database configuration file

class DashboardReportController {
    private $conn;

    // Constructor to initialize database connection
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // Helper function to send JSON response
    private function sendResponse($status, $message, $data = []) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    // Helper function to calculate percentage difference with 2 decimal places
    private function calculatePercentageDifference($current, $previous) {
        if ($previous == 0) {
            return ["value" => "0.00", "text" => "N/A", "direction" => "neutral"];
        }
        $diff = (($current - $previous) / $previous) * 100;
        $abs_diff = abs($diff);
        $direction = $diff >= 0 ? "up" : "down";
        return [
            "value" => (int)round($abs_diff),
            "text" => (int)round($abs_diff) . "% " . ($diff >= 0 ? "Higher" : "Lower"),
            "direction" => $direction
        ];
    }

    // Helper function to get MySQL CURRENT_TIMESTAMP
    private function getMySQLCurrentTimestamp() {
        $query = "SELECT CURRENT_TIMESTAMP() AS curr_timestamp";
        $result = mysqli_query($this->conn, $query);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            return $row['curr_timestamp'];
        } else {
            throw new Exception("MySQL timestamp query failed: " . mysqli_error($this->conn));
        }
    }

    // API Action: Get Consolidated Report with Trends
    public function getConsolidatedReport() {
        try {
            // --- Daily Metrics ---
            $daily_query = "SELECT * FROM daily_sale_report WHERE report_date = CURDATE()";
            $daily_result = mysqli_query($this->conn, $daily_query);
            if (!$daily_result) {
                throw new Exception("Daily query failed: " . mysqli_error($this->conn));
            }
            $daily_row = mysqli_fetch_assoc($daily_result);
            $opening_cash = isset($daily_row['opening_cash']) ? (float)$daily_row['opening_cash'] : 0;
            $total_vendor_purchase = isset($daily_row['total_vendor_purchase']) ? (float)$daily_row['total_vendor_purchase'] : 0;
            $total_vendor_payments = isset($daily_row['total_vendor_payments']) ? (float)$daily_row['total_vendor_payments'] : 0;
            $expenses_amount = isset($daily_row['expenses_amount']) ? (float)$daily_row['expenses_amount'] : 0;
            $closing_cash = isset($daily_row['closing_cash']) ? (float)$daily_row['closing_cash'] : 0;
            $total_sales_daily = isset($daily_row['total_sales']) ? (float)$daily_row['total_sales'] : 0;

            // Yesterday's data for comparison
            $yesterday_query = "SELECT * FROM daily_sale_report WHERE report_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            $yesterday_sales = $yesterday_result = mysqli_query($this->conn, $yesterday_query);
            if (!$yesterday_result) {
                throw new Exception("Yesterday query failed: " . mysqli_error($this->conn));
            }
            $yesterday_row = mysqli_fetch_assoc($yesterday_result);
            $yesterday_opening_cash = isset($yesterday_row['opening_cash']) ? (float)$yesterday_row['opening_cash'] : 0;
            $yesterday_vendor_purchase = isset($yesterday_row['total_vendor_purchase']) ? (float)$yesterday_row['total_vendor_purchase'] : 0;
            $yesterday_vendor_payments = isset($yesterday_row['total_vendor_payments']) ? (float)$yesterday_row['total_vendor_payments'] : 0;
            $yesterday_closing_cash = isset($yesterday_row['closing_cash']) ? (float)$yesterday_row['closing_cash'] : 0;
            $yesterday_sales = isset($yesterday_row['total_sales']) ? (float)$yesterday_row['total_sales'] : 0;

            // Calculate percentage differences for daily metrics
            $opening_cash_diff = $this->calculatePercentageDifference($opening_cash, $yesterday_opening_cash);
            $closing_cash_diff = $this->calculatePercentageDifference($closing_cash, $yesterday_closing_cash);
                $vendor_purchase_diff = $this->calculatePercentageDifference($total_vendor_purchase, $yesterday_vendor_purchase);
            $vendor_payments_diff = $this->calculatePercentageDifference($total_vendor_payments, $yesterday_vendor_payments);
            $daily_sales_diff = $this->calculatePercentageDifference($total_sales_daily, $yesterday_sales);

            // --- Weekly Metrics ---
            $weekly_from_date = date('Y-m-d', strtotime('-6 days'));
            $weekly_to_date = date('Y-m-d');
            $weekly_query = "SELECT SUM(total_sales) AS weekly_sales 
                            FROM daily_sale_report 
                            WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $weekly_query);
            mysqli_stmt_bind_param($stmt, 'ss', $weekly_from_date, $weekly_to_date);
            mysqli_stmt_execute($stmt);
            $weekly_result = mysqli_stmt_get_result($stmt);
            if (!$weekly_result) {
                throw new Exception("Weekly query failed: " . mysqli_error($this->conn));
            }
            $weekly_row = mysqli_fetch_assoc($weekly_result);
            $total_sales_weekly = isset($weekly_row['weekly_sales']) ? (float)$weekly_row['weekly_sales'] : 0;

            // Previous week (days -13 to -7)
            $prev_week_from = date('Y-m-d', strtotime('-13 days'));
            $prev_week_to = date('Y-m-d', strtotime('-7 days'));
            $prev_week_query = "SELECT SUM(total_sales) AS prev_weekly_sales 
                               FROM daily_sale_report 
                               WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $prev_week_query);
            mysqli_stmt_bind_param($stmt, 'ss', $prev_week_from, $prev_week_to);
            mysqli_stmt_execute($stmt);
            $prev_week_result = mysqli_stmt_get_result($stmt);
            if (!$prev_week_result) {
                throw new Exception("Previous week query failed: " . mysqli_error($this->conn));
            }
            $prev_week_row = mysqli_fetch_assoc($prev_week_result);
            $prev_weekly_sales = isset($prev_week_row['prev_weekly_sales']) ? (float)$prev_week_row['prev_weekly_sales'] : 0;
            $weekly_sales_diff = $this->calculatePercentageDifference($total_sales_weekly, $prev_weekly_sales);

            // --- Monthly Metrics ---
            $monthly_from_date = date('Y-m-01');
            $monthly_to_date = date('Y-m-d');
            $monthly_query = "SELECT SUM(total_sales) AS monthly_sales 
                             FROM daily_sale_report 
                             WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $monthly_query);
            mysqli_stmt_bind_param($stmt, 'ss', $monthly_from_date, $monthly_to_date);
            mysqli_stmt_execute($stmt);
            $monthly_result = mysqli_stmt_get_result($stmt);
            if (!$monthly_result) {
                throw new Exception("Monthly query failed: " . mysqli_error($this->conn));
            }
            $monthly_row = mysqli_fetch_assoc($monthly_result);
            $total_sales_monthly = isset($monthly_row['monthly_sales']) ? (float)$monthly_row['monthly_sales'] : 0;

            // Previous month (same day range in the previous month)
            $prev_month_from = date('Y-m-01', strtotime('-1 month'));
            $prev_month_to = date('Y-m-d', strtotime('-1 month', strtotime($monthly_to_date)));
            $prev_month_query = "SELECT SUM(total_sales) AS prev_monthly_sales 
                                FROM daily_sale_report 
                                WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $prev_month_query);
            mysqli_stmt_bind_param($stmt, 'ss', $prev_month_from, $prev_month_to);
            mysqli_stmt_execute($stmt);
            $prev_month_result = mysqli_stmt_get_result($stmt);
            if (!$prev_month_result) {
                throw new Exception("Previous month query failed: " . mysqli_error($this->conn));
            }
            $prev_month_row = mysqli_fetch_assoc($prev_month_result);
            $prev_monthly_sales = isset($prev_month_row['prev_monthly_sales']) ? (float)$prev_month_row['prev_monthly_sales'] : 0;
            $monthly_sales_diff = $this->calculatePercentageDifference($total_sales_monthly, $prev_monthly_sales);

            // --- Financial Year Metrics ---
            $current_year = date('Y');
            $current_month = date('m');
            $fy_start_year = ($current_month < 4) ? $current_year - 1 : $current_year;
            $fy_from_date = "$fy_start_year-04-01";
            $fy_to_date = date('Y-m-d');
            $fy_query = "SELECT SUM(total_sales) AS fy_sales 
                         FROM daily_sale_report 
                         WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $fy_query);
            mysqli_stmt_bind_param($stmt, 'ss', $fy_from_date, $fy_to_date);
            mysqli_stmt_execute($stmt);
            $fy_result = mysqli_stmt_get_result($stmt);
            if (!$fy_result) {
                throw new Exception("Financial year query failed: " . mysqli_error($this->conn));
            }
            $fy_row = mysqli_fetch_assoc($fy_result);
            $total_sales_fy = isset($fy_row['fy_sales']) ? (float)$fy_row['fy_sales'] : 0;

            // Previous financial year (same period last year)
            $prev_fy_start_year = $fy_start_year - 1;
            $prev_fy_from_date = "$prev_fy_start_year-04-01";
            $prev_fy_to_date = date('Y-m-d', strtotime('-1 year', strtotime($fy_to_date)));
            $prev_fy_query = "SELECT SUM(total_sales) AS prev_fy_sales 
                              FROM daily_sale_report 
                              WHERE report_date >= ? AND report_date <= ?";
            $stmt = mysqli_prepare($this->conn, $prev_fy_query);
            mysqli_stmt_bind_param($stmt, 'ss', $prev_fy_from_date, $prev_fy_to_date);
            mysqli_stmt_execute($stmt);
            $prev_fy_result = mysqli_stmt_get_result($stmt);
            if (!$prev_fy_result) {
                throw new Exception("Previous financial year query failed: " . mysqli_error($this->conn));
            }
            $prev_fy_row = mysqli_fetch_assoc($prev_fy_result);
            $prev_fy_sales = isset($prev_fy_row['prev_fy_sales']) ? (float)$prev_fy_row['prev_fy_sales'] : 0;
            $fy_sales_diff = $this->calculatePercentageDifference($total_sales_fy, $prev_fy_sales);

            // --- Vendor Outstanding ---
            $outstanding_query = "SELECT SUM(due_amount) AS total_outstanding FROM vendor_due WHERE 1";
            $outstanding_result = mysqli_query($this->conn, $outstanding_query);
            if (!$outstanding_result) {
                throw new Exception("Vendor outstanding query failed: " . mysqli_error($this->conn));
            }
            $outstanding_row = mysqli_fetch_assoc($outstanding_result);
            $total_outstanding = isset($outstanding_row['total_outstanding']) ? (float)$outstanding_row['total_outstanding'] : 0;

            // Prepare response data
            $data = [
                'php_time_zone' => date_default_timezone_get(),
                'php_current_time' => date('Y-m-d H:i:s'),
                'mysql_current_timestamp' => $this->getMySQLCurrentTimestamp(),
                'current_timestamp' => date('H:i:s'),
                'current_datetime' => date('Y-m-d'),
                'daily_metrics' => [
                    'opening_cash' => number_format($opening_cash, 2, '.', ''),
                    'opening_cash_trend' => $opening_cash_diff,
                    'closing_cash' => number_format($closing_cash, 2, '.', ''),
                    'closing_cash_trend' => $closing_cash_diff,
                    'total_vendor_purchase' => number_format($total_vendor_purchase, 2, '.', ''),
                    'vendor_purchase_trend' => $vendor_purchase_diff,
                    'total_vendor_payments' => number_format($total_vendor_payments, 2, '.', ''),
                    'vendor_payments_trend' => $vendor_payments_diff,
                    'expenses_amount' => number_format($expenses_amount, 2, '.', ''),
                    'total_sales' => number_format($total_sales_daily, 2, '.', ''),
                    'daily_sales_trend' => $daily_sales_diff
                ],
                'weekly_metrics' => [
                    'start_date' => $weekly_from_date,
                    'end_date' => $weekly_to_date,
                    'weekly_sales' => number_format($total_sales_weekly, 2, '.', ''),
                    'weekly_sales_trend' => $weekly_sales_diff
                ],
                'monthly_metrics' => [
                    'start_date' => $monthly_from_date,
                    'end_date' => $monthly_to_date,
                    'total_days' => date('t'),
                    'monthly_sales' => number_format($total_sales_monthly, 2, '.', ''),
                    'monthly_sales_trend' => $monthly_sales_diff
                ],
                'financial_year_metrics' => [
                    'start_date' => $fy_from_date,
                    'end_date' => $fy_to_date,
                    'fy_sales' => number_format($total_sales_fy, 2, '.', ''),
                    'fy_sales_trend' => $fy_sales_diff
                ],
                'vendor_outstanding' => [
                    'total_outstanding' => number_format($total_outstanding, 2, '.', '')
                ]
            ];

            $this->sendResponse('success', 'Consolidated report fetched successfully', $data);
        } catch (Exception $e) {
            $this->sendResponse('error', 'Failed to fetch consolidated report: ' . $e->getMessage());
        }
    }
}

// Example Usage (API Router)
try {
    // Assuming $conn is your MySQLi connection
    $controller = new DashboardReportController($conn);

    // Simple routing based on request parameter (e.g., ?action=consolidated)
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    switch ($action) {
        case 'consolidated':
            $controller->getConsolidatedReport();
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