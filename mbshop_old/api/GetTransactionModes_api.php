<?php
include_once '../db/conn.php'; // Include your database configuration file

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

// Enable error reporting for debugging (optional, remove in production)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log'); // Update this path

class TransactionModesAPI {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    public function getTransactionModes() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        }

        // Define valid modes
        $validModes = ['AllModes', 'ExcludeBankAndCheque', 'ExcludeBank'];

        // Get mode parameter (default to 'AllModes' if not provided)
        $mode = isset($_GET['mode']) && in_array($_GET['mode'], $validModes) ? $_GET['mode'] : 'AllModes';

        // Base query
        $query = "SELECT `trans_mode_id`, `mode_name` FROM `transaction_modes` WHERE 1";
        
        $result = mysqli_query($this->conn, $query);
        
        if (!$result) {
            http_response_code(500);
            error_log("Query failed: " . mysqli_error($this->conn));
            return json_encode(['status' => 'error', 'message' => 'Query failed: ' . mysqli_error($this->conn)]);
        }

        $transaction_modes = [];
        while ($row = mysqli_fetch_assoc($result)) {
            // Filter based on mode parameter
            if ($mode === 'ExcludeBankAndCheque' && in_array($row['mode_name'], ['Bank Charges', 'Bank Transfer', 'Cheque'])) {
                continue;
            }
            if ($mode === 'ExcludeBank' && in_array($row['mode_name'], ['Bank Charges', 'Bank Transfer'])) {
                continue;
            }
            $transaction_modes[] = [
                'trans_mode_id' => $row['trans_mode_id'],
                'mode_name' => $row['mode_name']
            ];
        }

        http_response_code(200);
        return json_encode([
            'status' => 'success',
            'mode' => $mode,
            'data' => $transaction_modes,
            'total_records' => count($transaction_modes)
        ]);
    }
}

// Instantiate and execute
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$api = new TransactionModesAPI($conn);
echo $api->getTransactionModes();

$conn->close();
?>