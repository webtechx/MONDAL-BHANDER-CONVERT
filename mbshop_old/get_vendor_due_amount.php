<?php
include_once("./db/conn.php");

if(isset($_POST['vendor_id']) && !empty($_POST['vendor_id'])) {
    $vendor_id = $_POST['vendor_id'];
    //SELECT `vendor_due_id`, `vendor_id`, `due_amount` FROM `vendor_due` WHERE 1
    $stmt = $conn->prepare("SELECT due_amount
                           FROM vendor_due 
                           WHERE vendor_id = ?");
    $stmt->bind_param("i", $vendor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    echo $row['due_amount'] ? number_format($row['due_amount'], 2, '.', '') : '0.00';
    
    $stmt->close();
} else {
    echo '0.00';
}

mysqli_close($conn);
?>