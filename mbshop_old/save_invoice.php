<?php
ob_start();
include_once("./db/conn.php");
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/php_errors.log');

// Test database connection
if (!$conn) {
    ob_end_clean();
    error_log('Database connection failed: ' . mysqli_connect_error());
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Read JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    ob_end_clean();
    error_log('Invalid JSON: ' . $input);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing JSON data']);
    exit;
}

// Validate required fields
if (empty($data['customer_name']) || empty($data['customer_mobile']) || empty($data['items']) || !is_array($data['items'])) {
    ob_end_clean();
    error_log('Missing fields: ' . print_r($data, true));
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields or invalid items']);
    exit;
}

// Sanitize and prepare data
$customer_name = mysqli_real_escape_string($conn, $data['customer_name']);
$customer_mobile = mysqli_real_escape_string($conn, $data['customer_mobile']);
$invoice_date = mysqli_real_escape_string($conn, $data['invoice_date']);
$total_amount = floatval($data['total_amount']);
$discount_amount = floatval($data['discount_amount']);
$net_amount = floatval($data['net_amount']);
$payment_mode = mysqli_real_escape_string($conn, $data['payment_mode']);

// Generate invoice number starting from 001 and looping up to 999
$sql = "SELECT MAX(CAST(SUBSTRING(invoice_no, 4, 3) AS UNSIGNED)) AS max_seq FROM invoice_master WHERE invoice_no LIKE 'MB-%'";
$result = mysqli_query($conn, $sql);
$seq = 1;
if ($result && $row = mysqli_fetch_assoc($result)) {
    if (!is_null($row['max_seq'])) {
        $seq = $row['max_seq'] + 1;
        if ($seq > 999) $seq = 1;
    }
}
$invoice_no = 'MB-' . str_pad($seq, 3, '0', STR_PAD_LEFT);

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Insert into invoice_master
    $sql = "INSERT INTO invoice_master (invoice_no, customer_name, customer_mobile, invoice_date, total_amount, discount_amount, net_amount, payment_mode)
            VALUES ('$invoice_no', '$customer_name', '$customer_mobile', '$invoice_date', '$total_amount', '$discount_amount', '$net_amount', '$payment_mode')";
    
    if (!mysqli_query($conn, $sql)) {
        throw new Exception('Failed to save invoice: ' . mysqli_error($conn));
    }

    $invoice_id = mysqli_insert_id($conn);

    // Insert items into invoice_items
    foreach ($data['items'] as $item) {
        // Validate essential item fields
        if (empty($item['product_id']) || !isset($item['product_name']) || $item['product_name'] === '' || !isset($item['qty']) || !isset($item['unit_price']) || !isset($item['total_price'])) {
            throw new Exception('Invalid item data: ' . print_r($item, true));
        }

        $product_id   = mysqli_real_escape_string($conn, (string)$item['product_id']);
        $product_name = mysqli_real_escape_string($conn, $item['product_name']);
        $qty          = intval($item['qty']);
        $unit_price   = floatval($item['unit_price']);
        $total_price  = floatval($item['total_price']);

        // Optional unit fields (use empty string if not provided)
        $unit_id      = isset($item['unit_id']) ? mysqli_real_escape_string($conn, (string)$item['unit_id']) : '';
        $unit_name    = isset($item['unit_name']) ? mysqli_real_escape_string($conn, $item['unit_name']) : '';

        // Insert respecting your table structure:
        // (invoice_id, product_id, product_name, unit_id, unit_name, qty, unit_price, total_price)
        $item_sql = "INSERT INTO invoice_items (invoice_id, product_id, product_name, unit_id, unit_name, qty, unit_price, total_price)
                     VALUES ('$invoice_id', '$product_id', '$product_name', '$unit_id', '$unit_name', '$qty', '$unit_price', '$total_price')";


        if (!mysqli_query($conn, $item_sql)) {
            throw new Exception('Failed to save invoice item: ' . mysqli_error($conn));
        }

        /* ================= STOCK UPDATE START ================= */

        // 1. Fetch current stock
        $stock_sql = "SELECT available_qty 
                    FROM product_stock 
                    WHERE product_id = '$product_id' 
                    AND unit_id = '$unit_id'
                    FOR UPDATE";

        $stock_res = mysqli_query($conn, $stock_sql);

        if (!$stock_res || mysqli_num_rows($stock_res) == 0) {
            throw new Exception("Stock not found for Product ID: $product_id");
        }

        $stock_row = mysqli_fetch_assoc($stock_res);
        $current_qty = floatval($stock_row['available_qty']);

        // 2. Check sufficient stock
        if ($current_qty < $qty) {
            throw new Exception("Insufficient stock for $product_name");
        }

        // 3. Calculate new balance
        $new_balance = $current_qty - $qty;

        // 4. Update product_stock
        $update_stock_sql = "UPDATE product_stock 
                            SET available_qty = '$new_balance',
                                last_updated = NOW()
                            WHERE product_id = '$product_id'
                            AND unit_id = '$unit_id'";

        if (!mysqli_query($conn, $update_stock_sql)) {
            throw new Exception('Stock update failed: ' . mysqli_error($conn));
        }

        // 5. Insert stock ledger (SALE)
        $ledger_sql = "INSERT INTO product_stock_ledger
                    (product_id, unit_id, ref_type, ref_id, in_qty, out_qty, balance_qty, created_at)
                    VALUES
                    ('$product_id', '$unit_id', 'sale', '$invoice_id', 0, '$qty', '$new_balance', NOW())";

        if (!mysqli_query($conn, $ledger_sql)) {
            throw new Exception('Stock ledger insert failed: ' . mysqli_error($conn));
        }

        /* ================= STOCK UPDATE END ================= */

    }

    // Commit transaction
    mysqli_commit($conn);
    ob_end_clean();
    echo json_encode(['status' => 'success', 'invoice_id' => $invoice_id, 'invoice_no' => $invoice_no]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log('Save Invoice Error: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

mysqli_close($conn);
?>
