<?php
include_once("./db/conn.php");
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

$data = [];

$sql = "SELECT product_id, product_name 
        FROM product_master ";
$params = [];
$types  = "";

if ($q !== '') {
    $sql .= "WHERE product_name LIKE ? ";
    $like = "%" . $q . "%";
    $params[] = $like;
    $types .= "s";
}
$sql .= "ORDER BY product_name LIMIT 50";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($res)) {
    $data[] = [
        'id'   => $row['product_id'],
        'text' => $row['product_name']
    ];
}

mysqli_stmt_close($stmt);

echo json_encode($data);
