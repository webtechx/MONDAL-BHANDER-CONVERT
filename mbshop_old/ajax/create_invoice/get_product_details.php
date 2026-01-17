<?php
include_once '../../db/conn.php';

if (!empty($_GET['barcode_search'])) {

    $barcode = mysqli_real_escape_string($conn, $_GET['barcode_search']);
    $sql = "SELECT product_id, product_name 
            FROM product_master 
            WHERE barcode = '$barcode'
            LIMIT 1";

} elseif (!empty($_GET['product_id'])) {

    $product_id = (int) $_GET['product_id'];
    $sql = "SELECT product_id, product_name 
            FROM product_master 
            WHERE product_id = $product_id
            LIMIT 1";

} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request'
    ]);
    exit;
}

$res = mysqli_query($conn, $sql);

if ($res && mysqli_num_rows($res) > 0) {
    echo json_encode([
        'status' => 'success',
        'data' => [mysqli_fetch_assoc($res)]
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Product not found'
    ]);
}
