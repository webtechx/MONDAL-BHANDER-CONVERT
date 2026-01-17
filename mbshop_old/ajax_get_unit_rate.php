<?php
include_once("./db/conn.php");

header('Content-Type: application/json');

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$unit_id    = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;

$response = [
    'success'        => false,
    'rate'           => 0.00,  // you can treat this as sale rate
    'purchase_rate'  => 0.00,  // optional extra
    'sale_rate'      => 0.00,  // optional extra
    'units'          => []
];
if ($product_id > 0) {

    // If UNIT NOT provided → return only unit list
    if ($unit_id == 0) {

        $sql = "SELECT u.unit_id, u.unit_name
                FROM product_unit_price_master pupm
                JOIN unit_master u ON u.unit_id = pupm.unit_id
                WHERE pupm.product_id = ?
                ORDER BY u.unit_name ASC";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $response['units'][] = $row;
        }

        $response['success'] = true;
        mysqli_stmt_close($stmt);
    }

    // If UNIT provided → return rate also
    if ($unit_id > 0) {

        $sql = "SELECT new_purchas_price , sale_price
                FROM product_unit_price_master
                WHERE product_id = ? AND unit_id = ?
                LIMIT 1";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $product_id, $unit_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $response['success'] = true;
            $response['purchase_rate'] = (float)$row['new_purchas_price'];
            $response['sale_rate'] = (float)$row['sale_price'];
        }

        mysqli_stmt_close($stmt);
    }
}

echo json_encode($response);
exit;
