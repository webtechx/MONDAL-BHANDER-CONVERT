<?php
include __DIR__ . '/../../../config/conn.php';

if (isset($_POST['add_item'])) {

    $item_name = trim($_POST['item_name']);
    $brand = trim($_POST['brand']);
    $opening_stock = floatval($_POST['opening_stock']);
    $sku = trim($_POST['stock_keeping_unit']);
    $unit_id = (int) $_POST['unit_id'];
    $mrp = floatval($_POST['mrp']);
    $selling_price = floatval($_POST['selling_price']);
    $description = trim($_POST['description']);

    if (empty($item_name) || empty($selling_price)) {
        header("Location: ../../../items?error=Item Name and Selling Price are required");
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO items_listing 
        (item_name, brand, opening_stock, current_stock, stock_keeping_unit, unit_id, mrp, selling_price, description, create_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    // Bind: s(name) s(brand) d(open) d(curr) s(sku) i(unit) d(mrp) d(sp) s(desc)
    $stmt->bind_param("ssddsidss", $item_name, $brand, $opening_stock, $opening_stock, $sku, $unit_id, $mrp, $selling_price, $description);

    if ($stmt->execute()) {
        header("Location: ../../../items?success=Item added successfully");
    } else {
        header("Location: ../../../items?error=Something went wrong: " . $stmt->error);
    }
    exit;
} else {
    header("Location: ../../../items");
    exit;
}
