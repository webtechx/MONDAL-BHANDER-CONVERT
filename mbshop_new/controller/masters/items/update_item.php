<?php
include __DIR__ . '/../../../config/auth_guard.php';

if (isset($_POST['update_item'])) {

    $item_id = (int) $_POST['item_id'];
    $item_name = trim($_POST['item_name']);
    $brand = trim($_POST['brand']);
    $opening_stock = floatval($_POST['opening_stock']);
    $sku = trim($_POST['stock_keeping_unit']);
    $unit_id = (int) $_POST['unit_id'];
    $mrp = floatval($_POST['mrp']);
    $selling_price = floatval($_POST['selling_price']);
    $description = trim($_POST['description']);

    if (empty($item_id) || empty($item_name) || empty($selling_price)) {
        header("Location: ../../../items?error=Required fields missing");
        exit;
    }

    // 1. Fetch existing opening_stock to calculate difference
    $query = $conn->prepare("SELECT opening_stock FROM items_listing WHERE item_id = ?");
    $query->bind_param("i", $item_id);
    $query->execute();
    $res = $query->get_result();
    $old_opening_stock = 0;
    if ($row = $res->fetch_assoc()) {
        $old_opening_stock = floatval($row['opening_stock']);
    }
    $query->close();

    // Calculate difference
    $diff = $opening_stock - $old_opening_stock;

    // 2. Update with current_stock adjustment
    $stmt = $conn->prepare("UPDATE items_listing SET 
        item_name = ?, 
        brand = ?, 
        opening_stock = ?,
        current_stock = COALESCE(current_stock, 0) + ?,
        stock_keeping_unit = ?, 
        unit_id = ?, 
        mrp = ?, 
        selling_price = ?, 
        description = ?, 
        update_at = NOW() 
        WHERE item_id = ?");

    // Bind: name(s), brand(s), open(d), diff(d), sku(s), unit(i), mrp(d), sp(d), desc(s), id(i)
    $stmt->bind_param("ssddsidssi", $item_name, $brand, $opening_stock, $diff, $sku, $unit_id, $mrp, $selling_price, $description, $item_id);

    if ($stmt->execute()) {
        header("Location: ../../../items?success=Item updated successfully");
    } else {
        header("Location: ../../../items?error=Update failed: " . $stmt->error);
    }
    exit;
} else {
    header("Location: ../../../items");
    exit;
}
