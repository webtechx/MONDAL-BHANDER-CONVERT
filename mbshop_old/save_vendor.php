<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
date_default_timezone_set('Asia/Kolkata');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $vendor_name = trim($_POST['vendor_name']);
    $vendor_phone = trim($_POST['vendor_phone']);

    if (!empty($vendor_name)) {
        // Check if vendor already exists by vendor_name only
        $checkQuery = "SELECT vendor_id FROM vendor_master WHERE vendor_name = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $vendor_name);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "Vendor name already exists"]);
        } else {
            // Insert new vendor
            $insertQuery = "INSERT INTO vendor_master (vendor_name, vendor_phone) VALUES (?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("ss", $vendor_name, $vendor_phone);

            if ($stmt->execute()) {
                $vendor_id = $stmt->insert_id;

                // Insert default due amount into vendor_due
                $due_amount = 0;
                $outstanding_update=1;// new vendor no out standing
                $query = $conn->prepare("INSERT INTO vendor_due (vendor_id, due_amount, outstanding_update) VALUES (?, ?, ?)");
                $query->bind_param("idi", $vendor_id, $due_amount, $outstanding_update);
                
                if ($query->execute()) {
                    echo json_encode(["status" => "success", "vendor_id" => $vendor_id, "vendor_name" => $vendor_name]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Failed to set due amount"]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Database error"]);
            }
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Vendor name cannot be empty"]);
    }
}
?>
