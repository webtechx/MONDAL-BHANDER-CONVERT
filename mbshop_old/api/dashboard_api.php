<?php
include_once '../db/conn.php'; // Include your database configuration file

// Set headers
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

class DashboardController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getDashboardData() {
        try {
            $data = [
                'daily' => $this->getDailyData(),
                'weekly_sales' => $this->getWeeklySales(),
                'monthly_sales' => $this->getMonthlySales(),
                'financial_year_sales' => $this->getFinancialYearSales(),
                'vendor_outstanding' => $this->getVendorOutstanding(),
         
            ];

            http_response_code(200);
            return json_encode([
                'status' => 'success',
                'data' => $data,
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            return json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }

    private function getDailyData() {
        $query = "SELECT * FROM daily_sale_report WHERE report_date = CURDATE()";
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            throw new Exception('Daily data query failed: ' . mysqli_error($this->conn));
        }
        $row = mysqli_fetch_array($result);
        return [
            'opening_balance' => isset($row['opening_cash']) ? floatval($row['opening_cash']) : 0,
            'total_vendor_payments' => isset($row['total_vendor_payments']) ? floatval($row['total_vendor_payments']) : 0,
            'closing_cash' => isset($row['closing_cash']) ? floatval($row['closing_cash']) : 0,
            'total_sales' => isset($row['total_sales']) ? floatval($row['total_sales']) : 0
        ];
    }

    private function getWeeklySales() {
        $query = "SELECT SUM(total_sales) AS weekly_sales 
                 FROM daily_sale_report 
                 WHERE report_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
                 AND report_date <= CURDATE()";
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            throw new Exception('Weekly sales query failed: ' . mysqli_error($this->conn));
        }
        $row = mysqli_fetch_array($result);
        return isset($row['weekly_sales']) ? floatval($row['weekly_sales']) : 0;
    }

    private function getMonthlySales() {
        $query = "SELECT SUM(total_sales) AS monthly_sales 
                 FROM daily_sale_report 
                 WHERE report_date >= DATE_SUB(CURDATE(), INTERVAL DAY(CURDATE()) - 1 DAY) 
                 AND report_date <= CURDATE()";
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            throw new Exception('Monthly sales query failed: ' . mysqli_error($this->conn));
        }
        $row = mysqli_fetch_array($result);
        return isset($row['monthly_sales']) ? floatval($row['monthly_sales']) : 0;
    }

    private function getFinancialYearSales() {
        $query = "SELECT SUM(total_sales) AS fy_sales 
                 FROM daily_sale_report 
                 WHERE report_date >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-04-01'), INTERVAL IF(MONTH(NOW()) < 4, 1, 0) YEAR) 
                 AND report_date <= CURDATE()";
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            throw new Exception('Financial year sales query failed: ' . mysqli_error($this->conn));
        }
        $row = mysqli_fetch_array($result);
        return isset($row['fy_sales']) ? floatval($row['fy_sales']) : 0;
    }

    private function getVendorOutstanding() {
        $query = "SELECT SUM(due_amount) AS total_outstanding FROM vendor_due WHERE 1";
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            throw new Exception('Vendor outstanding query failed: ' . mysqli_error($this->conn));
        }
        $row = mysqli_fetch_array($result);
        return isset($row['total_outstanding']) ? floatval($row['total_outstanding']) : 0;
    }

    private function getDateRanges() {
        $current_year = date('Y');
        $current_month = date('m');
        $fy_start_year = ($current_month < 4) ? $current_year - 1 : $current_year;
        
        return [
            'weekly_from' => date('Y-m-d', strtotime('-6 days')),
            'weekly_to' => date('Y-m-d'),
            'monthly_from' => date('Y-m-01'),
            'monthly_to' => date('Y-m-d'),
            'fy_from' => "$fy_start_year-04-01",
            'fy_to' => date('Y-m-d')
        ];
    }
}

// Create controller instance and execute
$controller = new DashboardController($conn);
echo $controller->getDashboardData();

// Close connection
$conn->close();