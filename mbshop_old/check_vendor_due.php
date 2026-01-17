<?php
include_once("./db/conn.php");

header('Content-Type: application/json');

if(isset($_POST['vendor_id'])) {
    $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
    
    $query = mysqli_query($conn, "SELECT * FROM vendor_due WHERE vendor_id = '$vendor_id'");
    $result = mysqli_fetch_assoc($query);
    
    if($query) {
        $response = [
            'success' => true,
            'outstanding_update' => $result ? $result['outstanding_update'] : 0,
            'due_amount' => $result ? $result['due_amount'] : '0.00'
        ];
    } else {
        $response = [
            'success' => false,
            'message' => mysqli_error($conn)
        ];
    }
} else {
    $response = [
        'success' => false,
        'message' => 'Vendor ID not provided'
    ];
}

echo json_encode($response);
?>