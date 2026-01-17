<?php
ob_start();
include_once("./db/conn.php");
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/php_errors.log');

if (!$conn) {
    ob_end_clean();
    error_log('Database connection failed: ' . mysqli_connect_error());
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    ob_end_clean();
    error_log('Invalid JSON: ' . $input);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing JSON data']);
    exit;
}

// Basic required fields
if (empty($data['invoice_id']) || !isset($data['customer_name']) || !isset($data['customer_mobile']) ||
    !isset($data['items']) || !is_array($data['items'])) {
    ob_end_clean();
    error_log('Missing fields: ' . print_r($data, true));
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields or invalid items']);
    exit;
}

// sanitize master fields
$invoice_id      = mysqli_real_escape_string($conn, $data['invoice_id']);
$customer_name   = mysqli_real_escape_string($conn, $data['customer_name']);
$customer_mobile = mysqli_real_escape_string($conn, $data['customer_mobile']);
$invoice_date    = isset($data['invoice_date']) ? mysqli_real_escape_string($conn, $data['invoice_date']) : date('Y-m-d H:i:s');
$total_amount    = isset($data['total_amount']) ? floatval($data['total_amount']) : 0.0;
$discount_amount = isset($data['discount_amount']) ? floatval($data['discount_amount']) : 0.0;
$net_amount      = isset($data['net_amount']) ? floatval($data['net_amount']) : 0.0;
$payment_mode    = isset($data['payment_mode']) ? mysqli_real_escape_string($conn, $data['payment_mode']) : 'Cash';
$invoice_no      = isset($data['invoice_no']) ? mysqli_real_escape_string($conn, $data['invoice_no']) : '';

// start transaction
mysqli_begin_transaction($conn);

try {
    // Update master record
    $sql = "UPDATE invoice_master 
            SET customer_name = '$customer_name', customer_mobile = '$customer_mobile', 
                invoice_date = '$invoice_date', total_amount = '$total_amount', 
                discount_amount = '$discount_amount', net_amount = '$net_amount', 
                payment_mode = '$payment_mode'
            WHERE invoice_id = '$invoice_id'";
    if (!mysqli_query($conn, $sql)) {
        throw new Exception('Failed to update invoice_master: ' . mysqli_error($conn));
    }

    // Read existing item_ids for this invoice (so we can detect deletions)
    $existing_ids = [];
    $q = "SELECT item_id FROM invoice_items WHERE invoice_id = '$invoice_id'";
    $res = mysqli_query($conn, $q);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $existing_ids[] = (string)$r['item_id'];
        }
        mysqli_free_result($res);
    }

    // Will be used to track which existing ids remain after processing incoming items
    $remaining_existing_ids = $existing_ids ? $existing_ids : [];

    // For response reporting
    $inserted_item_ids = [];
    $updated_item_ids = [];
    $deleted_item_ids = [];

    // Process incoming items
    foreach ($data['items'] as $idx => $item) {
        // product_id and product_name and qty are required for a valid item
        if (!isset($item['product_id']) || !isset($item['product_name']) || !isset($item['qty'])) {
            throw new Exception('Invalid item data at index ' . $idx . ': missing product_id/product_name/qty');
        }

        $item_id      = isset($item['item_id']) && $item['item_id'] !== '' ? mysqli_real_escape_string($conn, (string)$item['item_id']) : '';
        $product_id   = mysqli_real_escape_string($conn, (string)$item['product_id']);
        $product_name = mysqli_real_escape_string($conn, $item['product_name']);
        $qty          = intval($item['qty']);
        $unit_price   = isset($item['unit_price']) ? floatval($item['unit_price']) : 0.0;
        $total_price  = isset($item['total_price']) ? floatval($item['total_price']) : ($unit_price * $qty);
        $unit_id      = isset($item['unit_id']) && $item['unit_id'] !== '' && $item['unit_id'] !== null ? mysqli_real_escape_string($conn, (string)$item['unit_id']) : '';
        $unit_name    = isset($item['unit_name']) ? mysqli_real_escape_string($conn, $item['unit_name']) : '';

        if ($item_id !== '' && in_array($item_id, $existing_ids, true)) {
            // UPDATE existing row (preserve item_id)
            $update_sql = "UPDATE invoice_items SET
                           product_id = '$product_id',
                           product_name = '$product_name',
                           unit_id = '$unit_id',
                           unit_name = '$unit_name',
                           qty = '$qty',
                           unit_price = '$unit_price',
                           total_price = '$total_price'
                           WHERE item_id = '$item_id' AND invoice_id = '$invoice_id'";
            if (!mysqli_query($conn, $update_sql)) {
                throw new Exception('Failed to update invoice item (item_id='.$item_id.'): ' . mysqli_error($conn));
            }
            $updated_item_ids[] = $item_id;
            // remove from remaining_existing_ids => this row should not be deleted
            $pos = array_search($item_id, $remaining_existing_ids, true);
            if ($pos !== false) unset($remaining_existing_ids[$pos]);
        } else {
            // INSERT new row
            $ins_sql = "INSERT INTO invoice_items (invoice_id, product_id, product_name, unit_id, unit_name, qty, unit_price, total_price)
                        VALUES ('$invoice_id', '$product_id', '$product_name', '$unit_id', '$unit_name', '$qty', '$unit_price', '$total_price')";
            if (!mysqli_query($conn, $ins_sql)) {
                throw new Exception('Failed to insert invoice item at index ' . $idx . ': ' . mysqli_error($conn));
            }
            $new_item_id = mysqli_insert_id($conn);
            $inserted_item_ids[] = (string)$new_item_id;
            // nothing to remove from remaining_existing_ids since it's new
        }
    }

    // Any ids left in $remaining_existing_ids should be deleted (user removed those lines)
    if (!empty($remaining_existing_ids)) {
        $to_delete = array_map(function($v){ return "'" . mysqli_real_escape_string($GLOBALS['conn'], $v) . "'"; }, $remaining_existing_ids);
        $delete_sql = "DELETE FROM invoice_items WHERE invoice_id = '$invoice_id' AND item_id IN (" . implode(',', $to_delete) . ")";
        if (!mysqli_query($conn, $delete_sql)) {
            throw new Exception('Failed to delete removed invoice items: ' . mysqli_error($conn));
        }
        $deleted_item_ids = $remaining_existing_ids;
    }

    mysqli_commit($conn);
    ob_end_clean();
    echo json_encode([
        'status' => 'success',
        'invoice_no' => $invoice_no,
        'message' => 'Invoice updated successfully',
        'updated_item_ids' => $updated_item_ids,
        'inserted_item_ids' => $inserted_item_ids,
        'deleted_item_ids' => $deleted_item_ids
    ]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log('Update Invoice Error: ' . $e->getMessage());
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

mysqli_close($conn);
