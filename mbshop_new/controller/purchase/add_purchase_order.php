<?php
require_once '../../config/conn.php';

if (isset($_POST['save_po'])) {
    $vendor_id = intval($_POST['vendor_id']);
    $po_number = $_POST['po_number'];
    $reference_no = $_POST['reference_no'];
    $order_date = $_POST['order_date'];
    $delivery_date = !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : NULL;
    $payment_terms = $_POST['payment_terms'];
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $adjustment = floatval($_POST['adjustment']);
    
    // GST Fields
    $gst_type = $_POST['gst_type'] ?? '';
    $gst_rate = floatval($_POST['gst_rate'] ?? 0);
    $cgst_amount = floatval($_POST['cgst_amount'] ?? 0);
    $sgst_amount = floatval($_POST['sgst_amount'] ?? 0);
    $igst_amount = floatval($_POST['igst_amount'] ?? 0);

    $sub_total = floatval($_POST['sub_total']);
    $total_amount = floatval($_POST['total_amount']);
    $notes = $_POST['notes'];
    $terms_conditions = $_POST['terms_conditions'];
    $status = $_POST['save_po']; // 'draft' or 'sent'

    $items = $_POST['items'] ?? [];

    $conn->begin_transaction();
    try {
        // 1. Insert PO Header
        $sql = "INSERT INTO purchase_orders (vendor_id, po_number, reference_no, order_date, delivery_date, payment_terms, discount_type, discount_value, adjustment, gst_type, gst_rate, cgst_amount, sgst_amount, igst_amount, sub_total, total_amount, status, notes, terms_conditions, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssssddsddddddsss", $vendor_id, $po_number, $reference_no, $order_date, $delivery_date, $payment_terms, $discount_type, $discount_value, $adjustment, $gst_type, $gst_rate, $cgst_amount, $sgst_amount, $igst_amount, $sub_total, $total_amount, $status, $notes, $terms_conditions);
        
        if(!$stmt->execute()){
            throw new Exception("PO Insert Failed: " . $stmt->error);
        }
        $po_id = $conn->insert_id;
        $stmt->close();

        // 2. Insert Items
        if (!empty($items)) {
            $itemSql = "INSERT INTO purchase_order_items (purchase_order_id, item_id, item_name, unit_id, quantity, rate, discount, discount_type, amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $itemStmt = $conn->prepare($itemSql);

            foreach ($items as $item) {
                $item_id = intval($item['item_id']);
                $quantity = floatval($item['quantity']);
                $rate = floatval($item['rate']);
                $discount = floatval($item['discount'] ?? 0);
                $discount_type = $item['discount_type'] ?? 'amount'; // Capture Type
                $amount = floatval($item['amount']);

                // Fetch Item Details (Name, Unit)
                $detSql = "SELECT item_name, unit_id FROM items_listing WHERE item_id = $item_id";
                $detRes = $conn->query($detSql);
                $prod = $detRes->fetch_assoc();
                $item_name = $prod['item_name'] ?? 'Unknown Item';
                $unit_id = $prod['unit_id'] ?? 0;

                $itemStmt->bind_param("iisidddsd", $po_id, $item_id, $item_name, $unit_id, $quantity, $rate, $discount, $discount_type, $amount);
                $itemStmt->execute();
            }
            $itemStmt->close();
        }

        // 3. Handle File Uploads
        if (!empty($_FILES['attachments']['name'][0])) {
            $uploadDir = "../../../uploads/purchase_orders/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $fileSql = "INSERT INTO purchase_order_files (purchase_order_id, file_name, file_path, file_size, uploaded_at) VALUES (?, ?, ?, ?, NOW())";
            $fileStmt = $conn->prepare($fileSql);

            foreach ($_FILES['attachments']['name'] as $key => $name) {
                if ($_FILES['attachments']['error'][$key] === 0) {
                    $tmpName = $_FILES['attachments']['tmp_name'][$key];
                    $size = $_FILES['attachments']['size'][$key];
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $newName = "PO_" . $po_id . "_" . uniqid() . "." . $ext;
                    $targetPath = $uploadDir . $newName;
                    $dbPath = "uploads/purchase_orders/" . $newName; // Relative path for DB

                    if (move_uploaded_file($tmpName, $targetPath)) {
                        $fileStmt->bind_param("issd", $po_id, $name, $dbPath, $size);
                        $fileStmt->execute();
                    }
                }
            }
            $fileStmt->close();
        }
        
        // 4. Activity Log
        $logSql = "INSERT INTO purchase_order_activity_logs (purchase_order_id, action, description, performed_by, created_at) VALUES (?, 'created', 'Purchase Order Created', 1, NOW())";
        $logStmt = $conn->prepare($logSql);
        $logStmt->bind_param("i", $po_id);
        $logStmt->execute();

        $conn->commit();
        header("Location: ../../purchase_orders?success=Purchase Order created successfully");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../../purchase_orders?error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    header("Location: ../../purchase_orders");
    exit;
}
?>
