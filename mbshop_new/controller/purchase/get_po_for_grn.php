<?php
require_once '../../config/conn.php';

header('Content-Type: application/json');

if (isset($_GET['po_number'])) {
    $po_number = $conn->real_escape_string($_GET['po_number']);
    $response = [];

    // Header
    $sql = "SELECT po.*, v.display_name as vendor_name, v.vendor_id 
            FROM purchase_orders po
            LEFT JOIN vendors_listing v ON po.vendor_id = v.vendor_id
            WHERE po.po_number = ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $po_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $po = $result->fetch_assoc();
        
        // Status checks
        if ($po['status'] === 'received') {
            $response['status'] = 'error';
            $response['message'] = "This Purchase Order is already fully received.";
        } elseif ($po['status'] === 'draft' || $po['status'] === 'sent' || $po['status'] === 'cancelled') {
             $response['status'] = 'error';
             $response['message'] = "Purchase Order is " . $po['status'] . ". It must be Confirmed or Partially Received.";
        } else {
             // Status is 'confirmed' or 'partially_received' - Allow
             $response['po'] = $po;
             $po_id = $po['purchase_orders_id'];

            // Items
            // We join with items_listing and units_listing to get unit names
            $itemSql = "SELECT poi.*, il.item_name, u.unit_name 
                        FROM purchase_order_items poi
                        LEFT JOIN items_listing il ON poi.item_id = il.item_id
                        LEFT JOIN units_listing u ON il.unit_id = u.unit_id
                        WHERE poi.purchase_order_id = ?";
                        
            $itemStmt = $conn->prepare($itemSql);
            $itemStmt->bind_param("i", $po_id);
            $itemStmt->execute();
            $itemRes = $itemStmt->get_result();
            $items = [];
            while($row = $itemRes->fetch_assoc()){
                // Optional: Calculate remaining qty here if needed, but the frontend does logic too. 
                // For now just sending items.
                $items[] = $row;
            }
            $response['items'] = $items;
            $response['status'] = 'success';
        }

    } else {
        $response['status'] = 'error';
        $response['message'] = "Purchase Order not found.";
    }

    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'PO Number is required']);
}
?>
