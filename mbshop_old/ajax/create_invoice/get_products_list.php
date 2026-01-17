<?php
include_once("../../db/conn.php");

$sql = "SELECT product_id, product_name FROM product_master WHERE  1";
$res = mysqli_query($conn, $sql);

$data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $data[] = $row;
}

echo json_encode([
    'status' => 'success',
    'data' => $data
]);
