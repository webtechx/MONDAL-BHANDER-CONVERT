<?php
// Debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Robust path
require_once __DIR__ . '/../../../config/conn.php';

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';

$sql = "SELECT vendor_id as id, display_name, email, company_name 
        FROM vendors_listing 
        WHERE (status='Active' OR status='active') 
        AND (display_name LIKE ? OR email LIKE ? OR company_name LIKE ?) 
        LIMIT 10";

$stmt = $conn->prepare($sql);
$param = "%$q%";
$stmt->bind_param("sss", $param, $param, $param);
$stmt->execute();
$result = $stmt->get_result();

$vendors = [];
while($row = $result->fetch_assoc()){
    $vendors[] = $row;
}

echo json_encode($vendors);
?>
