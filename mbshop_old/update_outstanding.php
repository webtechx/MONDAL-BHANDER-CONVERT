<?php
include_once("./db/conn.php");

header('Content-Type: application/json');

if(isset($_POST['vendor_id']) && isset($_POST['outstanding_amount'])) {
    $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
    $outstanding_amount = floatval($_POST['outstanding_amount']);
    
    // Check if record exists
    $check_query = mysqli_query($conn, "SELECT * FROM vendor_due WHERE vendor_id = '$vendor_id'");
    
    if(mysqli_num_rows($check_query) > 0) {
        // Update existing record
        $query = mysqli_query($conn, "UPDATE vendor_due 
                                    SET due_amount = '$outstanding_amount',
                                        outstanding_update = 1
                                    WHERE vendor_id = '$vendor_id'");
    } else {
        // Insert new record
        $query = mysqli_query($conn, "INSERT INTO vendor_due (vendor_id, due_amount, outstanding_update) 
                                    VALUES ('$vendor_id', '$outstanding_amount', 1)");
    }
    
    if($query) {
        $response = [
            'success' => true,
            'message' => 'Outstanding amount updated successfully'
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
        'message' => 'Required fields missing'
    ];
}

echo json_encode($response);
?>