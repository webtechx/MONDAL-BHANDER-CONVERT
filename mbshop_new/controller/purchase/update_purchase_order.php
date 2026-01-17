<?php
require_once '../../config/conn.php';

if (isset($_POST['update_po']) || isset($_POST['status_action']) || isset($_POST['save_po'])) {
    $po_id = intval($_POST['purchase_orders_id']);
    
    // Sanitize inputs
    $vendor_id = intval($_POST['vendor_id']);
    $po_number = $_POST['po_number'];
    $reference_no = $_POST['reference_no'];
    $order_date = $_POST['order_date'];
    $delivery_date = !empty($_POST['delivery_date']) ? $_POST['delivery_date'] : NULL;
    $payment_terms = $_POST['payment_terms'];
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $adjustment = floatval($_POST['adjustment']);
    
    // GST Fields
    $gst_type = $_POST['gst_type'] ?? '';
    $gst_rate = floatval($_POST['gst_rate'] ?? 0);
    $cgst_amount = floatval($_POST['cgst_amount'] ?? 0);
    $sgst_amount = floatval($_POST['sgst_amount'] ?? 0);
    $igst_amount = floatval($_POST['igst_amount'] ?? 0);

    $sub_total = floatval($_POST['sub_total']);
    $total_amount = floatval($_POST['total_amount']);
    $notes = $_POST['notes'];
    $terms_conditions = $_POST['terms_conditions'];
    
    $items = $_POST['items'] ?? [];

    $conn->begin_transaction();
    try {
        // 1. Update Header
        $sql = "UPDATE purchase_orders SET 
                vendor_id=?, po_number=?, reference_no=?, order_date=?, delivery_date=?, payment_terms=?, 
                discount_type=?, discount_value=?, adjustment=?, gst_type=?, gst_rate=?, cgst_amount=?, 
                sgst_amount=?, igst_amount=?, sub_total=?, total_amount=?, 
                notes=?, terms_conditions=?, updated_at=NOW() 
                WHERE purchase_orders_id=?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssssddsddddddssi", $vendor_id, $po_number, $reference_no, $order_date, $delivery_date, $payment_terms, $discount_type, $discount_value, $adjustment, $gst_type, $gst_rate, $cgst_amount, $sgst_amount, $igst_amount, $sub_total, $total_amount, $notes, $terms_conditions, $po_id);
        
        if(!$stmt->execute()){
             throw new Exception("Update Failed: " . $conn->error);
        }
        $stmt->close();

        // ---------------------------------------------------------
        // HANDLE STATUS ACTIONS (Confirm/Cancel/Draft/Sent)
        // ---------------------------------------------------------
        $new_status = '';
        if (isset($_POST['status_action']) && !empty($_POST['status_action'])) {
            $status_action = $_POST['status_action'];
            
            if ($status_action === 'confirmed') {
                $new_status = 'confirmed';
            } elseif ($status_action === 'cancelled') {
                $new_status = 'cancelled';
            }
        } elseif (isset($_POST['save_po']) && !empty($_POST['save_po'])) {
            $action = $_POST['save_po'];
            if ($action === 'draft') {
                $new_status = 'draft';
            } elseif ($action === 'sent') {
                $new_status = 'sent';
            }
        }

            if ($new_status) {
                // Update Status
                $conn->query("UPDATE purchase_orders SET status = '$new_status' WHERE purchase_orders_id = $po_id");

                // Log Status Change
                $logSql = "INSERT INTO purchase_order_activity_logs (purchase_order_id, action, description, performed_by, created_at) VALUES (?, 'status_update', ?, 1, NOW())";
                $logDesc = "Status updated to " . ucfirst($new_status);
                $logStmt = $conn->prepare($logSql);
                $logStmt->bind_param("is", $po_id, $logDesc);
                $logStmt->execute();

                // -----------------------------------------------------
                // SEND EMAIL IF CONFIRMED
                // -----------------------------------------------------
                if ($new_status === 'confirmed') {
                    // Fetch Vendor Email
                    $vSql = "SELECT email, display_name FROM vendors_listing WHERE vendor_id = $vendor_id";
                    $vRes = $conn->query($vSql);
                    if ($vRes && $vRes->num_rows > 0) {
                        $vData = $vRes->fetch_assoc();
                        $vendor_email = $vData['email'];
                        $vendor_name = $vData['display_name'];

                        if (!empty($vendor_email)) {
                            require_once '../../public/phpmailer/src/Exception.php';
                            require_once '../../public/phpmailer/src/PHPMailer.php';
                            require_once '../../public/phpmailer/src/SMTP.php';

                            $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                            try {
                                // Server settings
                                $mail->isSMTP();
                                $mail->Host       = 'smtp.gmail.com'; 
                                $mail->SMTPAuth   = true;
                                $mail->Username   = $authentication_email; // From conn.php
                                $mail->Password   = $authentication_password; // From conn.php
                                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                                $mail->Port       = 587;

                                // Recipients
                                $mail->setFrom($authentication_email, 'Samadhan ERP');
                                $mail->addAddress($vendor_email, $vendor_name);

                                // Content
                                $mail->isHTML(true);
                                $mail->Subject = "Purchase Order Approved - $po_number";
                                $mail->Body    = "
                                    <h3>Purchase Order Approved</h3>
                                    <p>Dear $vendor_name,</p>
                                    <p>Your Purchase Order <strong>$po_number</strong> has been approved and confirmed.</p>
                                    <p><strong>Order Date:</strong> $order_date<br>
                                    <strong>Total Amount:</strong> " . number_format($total_amount, 2) . "</p>
                                    <p>Please proceed with the processing.</p>
                                    <br>
                                    <p>Regards,<br>Samadhan ERP</p>
                                ";

                                $mail->send();
                            } catch (Exception $e) {
                                // Log mail error but don't stop transaction
                                error_log("Mail Error: " . $mail->ErrorInfo);
                            }
                        }
                    }
                }
            }
        // ---------------------------------------------------------

        // 2. Update Items (Delete All & Re-Insert)
        $conn->query("DELETE FROM purchase_order_items WHERE purchase_order_id = $po_id");
        
        if (!empty($items)) {
            // Removed 'amount' from INSERT
            $itemSql = "INSERT INTO purchase_order_items (purchase_order_id, item_id, item_name, unit_id, quantity, rate, discount, discount_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $itemStmt = $conn->prepare($itemSql);

            foreach ($items as $item) {
                $item_id = intval($item['item_id']);
                $quantity = floatval($item['quantity']);
                $rate = floatval($item['rate']);
                $discount = floatval($item['discount'] ?? 0);
                $discount_type = $item['discount_type'] ?? 'amount'; // Capture
                // $amount = floatval($item['amount']);

                // Fetch Item Details
                $detSql = "SELECT item_name, unit_id FROM items_listing WHERE item_id = $item_id";
                $detRes = $conn->query($detSql);
                $prod = $detRes->fetch_assoc();
                $item_name = $prod['item_name'] ?? 'Unknown Item';
                $unit_id = $prod['unit_id'] ?? 0;

                $itemStmt->bind_param("iisiddds", $po_id, $item_id, $item_name, $unit_id, $quantity, $rate, $discount, $discount_type);
                $itemStmt->execute();
            }
            $itemStmt->close();
        }

        // 3. Handle NEW Files (Append)
        if (!empty($_FILES['attachments']['name'][0])) {
            $uploadDir = "../../../uploads/purchase_orders/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $fileSql = "INSERT INTO purchase_order_files (purchase_order_id, file_name, file_path, file_size, uploaded_at) VALUES (?, ?, ?, ?, NOW())";
            $fileStmt = $conn->prepare($fileSql);

            foreach ($_FILES['attachments']['name'] as $key => $name) {
                if ($_FILES['attachments']['error'][$key] === 0) {
                    $tmpName = $_FILES['attachments']['tmp_name'][$key];
                    $size = $_FILES['attachments']['size'][$key];
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $newName = "PO_" . $po_id . "_" . uniqid() . "." . $ext;
                    $targetPath = $uploadDir . $newName;
                    $dbPath = "uploads/purchase_orders/" . $newName;

                    if (move_uploaded_file($tmpName, $targetPath)) {
                        $fileStmt->bind_param("issd", $po_id, $name, $dbPath, $size);
                        $fileStmt->execute();
                    }
                }
            }
            $fileStmt->close();
        }

        // 4. Log
        $logSql = "INSERT INTO purchase_order_activity_logs (purchase_order_id, action, description, performed_by, created_at) VALUES (?, 'updated', 'Purchase Order Updated', 1, NOW())";
        $logStmt = $conn->prepare($logSql);
        $logStmt->bind_param("i", $po_id);
        $logStmt->execute();

        $conn->commit();
        
        // Redirect back to the page request came from
        if(isset($_SERVER['HTTP_REFERER'])) {
             $redirect_url = $_SERVER['HTTP_REFERER'];
             // Remove existing query params to avoid duplicate/stale messages
             $redirect_url = strtok($redirect_url, '?');
        } else {
             $redirect_url = '../../purchase_orders';
        }

        header("Location: " . $redirect_url . "?success=Updated successfully");
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        
        if(isset($_SERVER['HTTP_REFERER'])) {
             $redirect_url = $_SERVER['HTTP_REFERER'];
             $redirect_url = strtok($redirect_url, '?');
        } else {
             $redirect_url = '../../purchase_orders';
        }

        header("Location: " . $redirect_url . "?error=" . urlencode($e->getMessage()));
        exit;
    }
} else {
    header("Location: ../../purchase_orders");
    exit;
}
?>
