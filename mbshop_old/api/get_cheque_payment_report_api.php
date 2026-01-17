<?php
header("Access-Control-Allow-Methods: GET");

class GetChequePaymentReportAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($from_date = '', $to_date = '') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Base query
        $query = "SELECT vp.*, vm.vendor_name, tm.mode_name 
                  FROM vendor_payment vp 
                  JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                  JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                  WHERE tm.mode_name = 'Cheque'";

        // Trim and escape input parameters
        $from_date = mysqli_real_escape_string($this->conn, trim($from_date));
        $to_date = mysqli_real_escape_string($this->conn, trim($to_date));

        // Append date filters if provided
        if (!empty($from_date) && !empty($to_date)) {
            if (strtotime($from_date) > strtotime($to_date)) {
                $temp = $from_date;
                $from_date = $to_date;
                $to_date = $temp;
            }
            $query .= " AND vp.tnx_date >= '$from_date' AND vp.tnx_date <= '$to_date'";
        } elseif (!empty($from_date)) {
            $query .= " AND vp.tnx_date >= '$from_date'";
        } elseif (!empty($to_date)) {
            $query .= " AND vp.tnx_date <= '$to_date'";
        }

        // Order by tnx_date descending
        $query .= " ORDER BY vp.tnx_date DESC";

        // Execute the query
        $result = mysqli_query($this->conn, $query);
        if (!$result) {
            error_log('Query failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $payments = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $payments[] = [
                'tnx_date' => $row['tnx_date'],
                'vendor_name' => $row['vendor_name'],
                'tnx_amount' => number_format(floatval(value: $row['tnx_amount']), 2, '.', ''),
                'mode_name' => $row['mode_name'],
                'tnx_remarks' => $row['tnx_remarks'] ?? ''
            ];
        }

        mysqli_free_result($result);
        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $payments,
            'total_records' => count($payments),
            'from_date_used' => !empty($from_date) ? $from_date : 'all',
            'to_date_used' => !empty($to_date) ? $to_date : 'all'
        ]);
    }
}
?>