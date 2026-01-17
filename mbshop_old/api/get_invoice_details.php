<?php
ob_start();
include_once '../db/conn.php';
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

if (isset($_GET['invoice_id']) && !empty($_GET['invoice_id'])) {
    $invoice_id = mysqli_real_escape_string($conn, $_GET['invoice_id']);

    // Fetch invoice master details
    $sql = "SELECT `invoice_id`, `invoice_no`, `customer_name`, `customer_mobile`, `invoice_date`, 
                   `total_amount`, `discount_amount`, `net_amount`, `payment_mode`
            FROM `invoice_master` 
            WHERE `invoice_id` = '$invoice_id' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        ob_end_clean();
        error_log('SQL Error (invoice_master): ' . mysqli_error($conn));
        echo json_encode(['status' => 'error', 'message' => 'Database query failed']);
        exit;
    }

    if (mysqli_num_rows($result) === 0) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Invoice not found']);
        exit;
    }

    $invoice = mysqli_fetch_assoc($result);

    // Fetch invoice items (including unit_id and unit_name)
    $item_sql = "SELECT `item_id`, `product_id`, `product_name`, `unit_id`, `unit_name`, `qty`, `unit_price`, `total_price`
                 FROM `invoice_items`
                 WHERE `invoice_id` = '$invoice_id'
                 ORDER BY `item_id` ASC";
    $item_result = mysqli_query($conn, $item_sql);

    if (!$item_result) {
        ob_end_clean();
        error_log('SQL Error (invoice_items): ' . mysqli_error($conn));
        echo json_encode(['status' => 'error', 'message' => 'Database query failed for items']);
        exit;
    }

    $items = [];
    while ($item = mysqli_fetch_assoc($item_result)) {
        // Normalise values: make sure qty is int and prices are formatted with 2 decimals
        $qty = isset($item['qty']) ? intval($item['qty']) : 0;
        $unit_price = isset($item['unit_price']) ? number_format((float)$item['unit_price'], 2, '.', '') : '0.00';
        $total_price = isset($item['total_price']) ? number_format((float)$item['total_price'], 2, '.', '') : '0.00';
        $unit_id = isset($item['unit_id']) && $item['unit_id'] !== null && $item['unit_id'] !== '' ? (string)$item['unit_id'] : null;
        $unit_name = isset($item['unit_name']) ? $item['unit_name'] : '';

        $items[] = [
            'item_id'      => $item['item_id'],
            'product_id'   => $item['product_id'],
            'product_name' => $item['product_name'],
            'unit_id'      => $unit_id,
            'unit_name'    => $unit_name,
            'qty'          => $qty,
            'unit_price'   => $unit_price,
            'total_price'  => $total_price
        ];
    }

    // Optionally normalise invoice numeric fields for consistency
    $invoice['total_amount'] = isset($invoice['total_amount']) ? number_format((float)$invoice['total_amount'], 2, '.', '') : '0.00';
    $invoice['discount_amount'] = isset($invoice['discount_amount']) ? number_format((float)$invoice['discount_amount'], 2, '.', '') : '0.00';
    $invoice['net_amount'] = isset($invoice['net_amount']) ? number_format((float)$invoice['net_amount'], 2, '.', '') : '0.00';

    ob_end_clean();
    echo json_encode([
        'status'  => 'success',
        'invoice' => $invoice,
        'items'   => $items
    ]);

    mysqli_free_result($result);
    mysqli_free_result($item_result);
} else {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'No invoice ID provided']);
}

mysqli_close($conn);
