<?php
header("Access-Control-Allow-Methods: GET");

class GetVendorTransactionsReportAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function execute($from_date = '', $to_date = '', $vendor_id = '') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        if (empty($vendor_id)) {
            http_response_code(400);
            return json_encode(['status' => 'error', 'message' => 'Vendor ID is required']);
        }

        // Initialize response data
        $response = [
            'early_balance' => ['receive' => 0, 'payment' => 0, 'difference_receive' => 0, 'difference_payment' => 0],
            'transactions' => [],
            'totals' => ['receive' => 0, 'payment' => 0, 'due' => 0, 'additional' => 0, 'max_value' => 0],
            'from_date_used' => !empty($from_date) ? $from_date : 'all',
            'to_date_used' => !empty($to_date) ? $to_date : 'all',
            'vendor_id_used' => $vendor_id
        ];

        // Trim inputs
        $from_date = trim($from_date);
        $to_date = trim($to_date);
        $vendor_id = trim($vendor_id);

        // Early balance (before from_date)
        if (!empty($from_date)) {
            $early_query = "SELECT 
                COALESCE(SUM(bill_amount), 0) as total_receive,
                COALESCE((SELECT SUM(tnx_amount) FROM vendor_payment WHERE vendor_id = ? AND tnx_date < ?), 0) as total_payment
                FROM vendor_purchase 
                WHERE vendor_id = ? AND purchase_date < ?";
            
            $stmt = mysqli_prepare($this->conn, $early_query);
            if (!$stmt) {
                error_log('Prepare failed: ' . mysqli_error($this->conn));
                http_response_code(500);
                return json_encode(['status' => 'error', 'message' => 'Failed to prepare early balance query']);
            }

            mysqli_stmt_bind_param($stmt, "ssss", $vendor_id, $from_date, $vendor_id, $from_date);
            if (!mysqli_stmt_execute($stmt)) {
                error_log('Execute failed: ' . mysqli_stmt_error($stmt));
                mysqli_stmt_close($stmt);
                http_response_code(500);
                return json_encode(['status' => 'error', 'message' => 'Early balance query execution failed']);
            }

            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            $response['early_balance']['receive'] = floatval($row['total_receive']);
            $response['early_balance']['payment'] = floatval($row['total_payment']);
            mysqli_stmt_close($stmt);

            if ($response['early_balance']['receive'] > $response['early_balance']['payment']) {
                $response['early_balance']['difference_receive'] = $response['early_balance']['receive'] - $response['early_balance']['payment'];
            } elseif ($response['early_balance']['receive'] < $response['early_balance']['payment']) {
                $response['early_balance']['difference_payment'] = $response['early_balance']['payment'] - $response['early_balance']['receive'];
            }
        }

        // Transactions query
        $query = "SELECT purchase_date AS trans_date, bill_amount AS receive_amt, NULL AS payment_amt, 
                         CONCAT('Received/bill no - ', bill_no) AS particulars 
                  FROM vendor_purchase 
                  WHERE vendor_id = ? ";
        $params = [$vendor_id];
        $types = "s";

        if (!empty($from_date)) {
            $query .= " AND purchase_date >= ?";
            $params[] = $from_date;
            $types .= "s";
        }
        if (!empty($to_date)) {
            $query .= " AND purchase_date <= ?";
            $params[] = $to_date;
            $types .= "s";
        }

        $query .= " UNION ALL 
                   SELECT tnx_date AS trans_date, NULL AS receive_amt, tnx_amount AS payment_amt, 
                          CONCAT('Payment/', tm.mode_name, '/', COALESCE(tnx_remarks, '')) AS particulars 
                   FROM vendor_payment 
                   JOIN transaction_modes tm ON tm.trans_mode_id = vendor_payment.trans_mode_id 
                   WHERE vendor_id = ? ";
        $params[] = $vendor_id;
        $types .= "s";

        if (!empty($from_date)) {
            $query .= " AND tnx_date >= ?";
            $params[] = $from_date;
            $types .= "s";
        }
        if (!empty($to_date)) {
            $query .= " AND tnx_date <= ?";
            $params[] = $to_date;
            $types .= "s";
        }

        $query .= " ORDER BY trans_date";

        $stmt = mysqli_prepare($this->conn, $query);
        if (!$stmt) {
            error_log('Prepare failed: ' . mysqli_error($this->conn));
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Failed to prepare transactions query']);
        }

        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }

        if (!mysqli_stmt_execute($stmt)) {
            error_log('Execute failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            return json_encode(['status' => 'error', 'message' => 'Transactions query execution failed']);
        }

        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $response['transactions'][] = [
                'trans_date' => $row['trans_date'],
                'receive_amt' => $row['receive_amt'] !== null ? floatval($row['receive_amt']) : null,
                'payment_amt' => $row['payment_amt'] !== null ? floatval($row['payment_amt']) : null,
                'particulars' => $row['particulars']
            ];
            $response['totals']['receive'] += $row['receive_amt'] !== null ? floatval($row['receive_amt']) : 0;
            $response['totals']['payment'] += $row['payment_amt'] !== null ? floatval($row['payment_amt']) : 0;
        }
        mysqli_stmt_close($stmt);

        // Calculate totals including early balance
        $response['totals']['receive'] += $response['early_balance']['difference_receive'];
        $response['totals']['payment'] += $response['early_balance']['difference_payment'];

        if ($response['totals']['receive'] > $response['totals']['payment']) {
            $response['totals']['due'] = $response['totals']['receive'] - $response['totals']['payment'];
            $response['totals']['max_value'] = $response['totals']['receive'];
        } elseif ($response['totals']['receive'] < $response['totals']['payment']) {
            $response['totals']['additional'] = $response['totals']['payment'] - $response['totals']['receive'];
            $response['totals']['max_value'] = $response['totals']['payment'];
        } else {
            $response['totals']['max_value'] = $response['totals']['receive'];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'data' => $response,
            'total_records' => count($response['transactions'])
        ]);
    }
}
?>