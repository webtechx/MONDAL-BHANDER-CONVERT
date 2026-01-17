<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

    // SUBMIT
    if (isset($_POST['submit'])) {
        mysqli_begin_transaction($conn); // Start transaction
        try {
            $bill_type_id = trim(mysqli_real_escape_string($conn, $_POST['bill_type_id']));
            $vendor_id = trim(mysqli_real_escape_string($conn, $_POST['vendor_id']));
            $purchase_date = trim(mysqli_real_escape_string($conn, $_POST['purchase_date']));
            $bill_no = trim(mysqli_real_escape_string($conn, $_POST['bill_no']));
            $bill_amount = floatval(trim(mysqli_real_escape_string($conn, $_POST['bill_amount'])));
            $paid_amount = floatval(trim(mysqli_real_escape_string($conn, $_POST['paid_amount'])));
            $due_amount = $bill_amount - $paid_amount; // Calculate due_amount
            $remarks = trim(mysqli_real_escape_string($conn, $_POST['remarks']));
            $trans_mode_id = isset($_POST['trans_mode_id']) ? mysqli_real_escape_string($conn, $_POST['trans_mode_id']) : NULL;

            $status = ($due_amount > 0) ? "DUE" : "FULL PAID";

            // File Upload Handling for Multiple Files
            $bill_files = [];
            $target_dir = "./uploads/vendor_purchase_files/";
            if (!is_dir($target_dir)) {
                if (!mkdir($target_dir, 0777, true)) {
                    throw new Exception("Could not create directory $target_dir");
                }
            }

            if (!empty($_FILES['bill_file']['name'][0])) {
                $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                $file_count = count($_FILES['bill_file']['name']);

                for ($i = 0; $i < $file_count; $i++) {
                    if (!empty($_FILES['bill_file']['name'][$i])) {
                        $original_file_name = $_FILES['bill_file']['name'][$i];
                        $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
                        if (!in_array($file_extension, $allowed_extensions)) {
                            throw new Exception("Invalid file type for $original_file_name. Only PDF, JPG, JPEG, PNG allowed.");
                        }
                        // Use server timestamp (date and time) instead of purchase_date
                        $unique_file_name = 'VENDOR_BILL_' . $vendor_id . '_' . date('dmY_hisA') . '_' . ($i + 1) . '.' . $file_extension;
                        $target_file = $target_dir . $unique_file_name;

                        if (!move_uploaded_file($_FILES['bill_file']['tmp_name'][$i], $target_file)) {
                            throw new Exception("Failed to upload file $original_file_name");
                        }
                        $bill_files[] = $unique_file_name;
                    }
                }
            }

            // Convert bill_files array to JSON
            $bill_file_json = !empty($bill_files) ? json_encode($bill_files) : '';
            $stock_upload = $_POST['stock_upload'];

            // Insert into vendor_purchase
            $sql = "INSERT INTO vendor_purchase (bill_type_id, vendor_id, purchase_date, bill_no, bill_amount, paid_amount, due_amount, status, remarks, bill_file, stock_upload) 
                    VALUES ('$bill_type_id', '$vendor_id', '$purchase_date', '$bill_no', '$bill_amount', '$paid_amount', '$due_amount', '$status', '$remarks', '$bill_file_json', '$stock_upload')";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to insert purchase: " . mysqli_error($conn));
            }
            $vendor_purchase_id = mysqli_insert_id($conn);

            /* ===============================
            INSERT PURCHASE ITEMS (ONLY IF STOCK UPLOAD = YES)
            ================================ */
            if (
                isset($stock_upload) &&
                $stock_upload === 'YES' &&
                isset($_POST['product_id']) &&
                is_array($_POST['product_id'])
            ) {

                $itemCount = count($_POST['product_id']);

                for ($i = 0; $i < $itemCount; $i++) {

                    // Skip empty product rows
                    if (empty($_POST['product_id'][$i]) || empty($_POST['qty'][$i])) {
                        continue;
                    }

                    $product_id     = (int) $_POST['product_id'][$i];
                    $unit_id        = (int) $_POST['unit_id'][$i];
                    $mrp            = (float) $_POST['mrp'][$i];
                    $qty            = (float) $_POST['qty'][$i];
                    $free_qty       = (float) ($_POST['free_qty'][$i] ?? 0);
                    $purchase_rate  = (float) $_POST['purchase_rate'][$i];
                    $discount       = (float) ($_POST['discount'][$i] ?? 0);

                    $taxable_value  = (float) ($_POST['taxable_amount'][$i] ?? 0);

                    $cgst_rate      = (float) ($_POST['cgst_rate'][$i] ?? 0);
                    $cgst_amount    = (float) ($_POST['cgst_amount'][$i] ?? 0);

                    $sgst_rate      = (float) ($_POST['sgst_rate'][$i] ?? 0);
                    $sgst_amount    = (float) ($_POST['sgst_amount'][$i] ?? 0);

                    $igst_rate      = (float) ($_POST['igst_rate'][$i] ?? 0);
                    $igst_amount    = (float) ($_POST['igst_amount'][$i] ?? 0);

                    $total_amount   = (float) ($_POST['total_amount'][$i] ?? 0);
                    


                    $sqlItem = "
                        INSERT INTO vendor_purchase_items
                        ( vendor_purchase_id, product_id, unit_id, mrp, qty, free_qty, purchase_rate, discount, taxable_value, cgst_rate, cgst_amount, sgst_rate, sgst_amount, igst_rate, igst_amount, total_amount, created_at ) VALUES ('$vendor_purchase_id', '$product_id', '$unit_id', '$mrp', '$qty', '$free_qty', '$purchase_rate', '$discount', '$taxable_value', '$cgst_rate', '$cgst_amount', '$sgst_rate', '$sgst_amount', '$igst_rate', '$igst_amount', '$total_amount', NOW())
                    ";
                    
                    
                    if (!mysqli_query($conn, $sqlItem)) {
                        throw new Exception("Failed to insert purchase item: " . mysqli_error($conn));
                    }

                    // Update product stock
                    $total_in_qty = $qty + $free_qty;

                    // check product stock
                    $checkStock = mysqli_query(
                        $conn,
                        "SELECT available_qty 
                        FROM product_stock 
                        WHERE product_id = '$product_id' AND unit_id = '$unit_id'"
                    );

                    if (mysqli_num_rows($checkStock) > 0) {

                        $rowStock = mysqli_fetch_assoc($checkStock);
                        $new_qty = $rowStock['available_qty'] + $total_in_qty; 


                        // update stock
                        $updateStock = "
                            UPDATE product_stock 
                            SET available_qty = '$new_qty',
                                last_updated = NOW()
                            WHERE product_id = '$product_id' AND unit_id = '$unit_id'
                        ";
                        if (!mysqli_query($conn, $updateStock)) {
                            throw new Exception('Stock update failed: ' . mysqli_error($conn));
                        }

                    } else {

                        // insert stock
                        $insertStock = "
                            INSERT INTO product_stock
                            (product_id, unit_id, available_qty, last_updated)
                            VALUES
                            ('$product_id', '$unit_id', '$total_in_qty', NOW())
                        ";
                        if (!mysqli_query($conn, $insertStock)) {
                            throw new Exception('Stock insert failed: ' . mysqli_error($conn));
                        }

                        $new_qty = $total_in_qty;
                    }


                    $insertLedger = "
                        INSERT INTO product_stock_ledger (product_id, unit_id, ref_type, ref_id, in_qty, out_qty, balance_qty, created_at ) VALUES ('$product_id', '$unit_id', 'purchase', '$vendor_purchase_id', '$total_in_qty', 0, '$new_qty', NOW())
                    ";

                    if (!mysqli_query($conn, $insertLedger)) {
                        throw new Exception('Stock ledger insert failed: ' . mysqli_error($conn));
                    }
                }
            }


            // Update vendor_due
            $check_due_query = mysqli_query($conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = '$vendor_id'");
            if (mysqli_num_rows($check_due_query) > 0) {
                $existing_due = mysqli_fetch_assoc($check_due_query);
                $new_due_amount = $existing_due['due_amount'] + $due_amount;
                $sql = "UPDATE vendor_due SET due_amount = '$new_due_amount' WHERE vendor_id = '$vendor_id'";
            } else {
                $new_due_amount = $due_amount;
                $sql = "INSERT INTO vendor_due (vendor_id, due_amount) VALUES ('$vendor_id', '$new_due_amount')";
            }
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update vendor_due: " . mysqli_error($conn));
            }


            $tnx_date = $purchase_date;

            // Update daily_sale_report purchase
            $check_existing_1 = mysqli_query($conn, "SELECT total_vendor_purchase FROM daily_sale_report WHERE report_date = '$tnx_date'");
            if (mysqli_num_rows($check_existing_1) == 0) {
                $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES ('$tnx_date', '$bill_amount')";
            } else {
                $sql = "UPDATE daily_sale_report SET total_vendor_purchase = total_vendor_purchase + '$bill_amount' WHERE report_date = '$tnx_date'";
            }
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update daily_sale_report: " . mysqli_error($conn));
            }

            // Insert vendor payment record if paid_amount > 0
            if ($paid_amount > 0) {
            
                $sql = "INSERT INTO vendor_payment (vendor_id, vendor_purchase_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks) 
                        VALUES ('$vendor_id', '$vendor_purchase_id', '$tnx_date', '$paid_amount', '$trans_mode_id', '$remarks')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert payment: " . mysqli_error($conn));
                }

                // Update daily_sale_report payment
                $check_existing_2 = mysqli_query($conn, "SELECT total_vendor_payments FROM daily_sale_report WHERE report_date = '$tnx_date'");
                if (mysqli_num_rows($check_existing_2) == 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$tnx_date', '$paid_amount')";
                } else {
                    $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + '$paid_amount' WHERE report_date = '$tnx_date'";
                }
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to update daily_sale_report: " . mysqli_error($conn));
                }
            }

            mysqli_commit($conn); // Commit transaction
            header("Location: vendor_purchase.php?msg=New record submitted successfully");
        } catch (Exception $e) {
            mysqli_rollback($conn); // Rollback on error
            // Delete any uploaded files on error
            foreach ($bill_files as $file) {
                if (file_exists($target_dir . $file)) {
                    unlink($target_dir . $file);
                }
            }
            header("Location: vendor_purchase.php?msg=err: " . $e->getMessage());
        }
        exit();
    }



    // UPDATE
    if (isset($_POST['update'])) {
        mysqli_begin_transaction($conn); // Start transaction
        try {
            $vendor_purchase_id = trim(mysqli_real_escape_string($conn, $_POST['vendor_purchase_id']));
            $bill_type_id = trim(mysqli_real_escape_string($conn, $_POST['bill_type_id']));
            $vendor_id = trim(mysqli_real_escape_string($conn, $_POST['vendor_id']));
            $purchase_date = trim(mysqli_real_escape_string($conn, $_POST['purchase_date']));
            $bill_no = trim(mysqli_real_escape_string($conn, $_POST['bill_no']));
            $bill_amount = floatval(trim(mysqli_real_escape_string($conn, $_POST['bill_amount'])));
            $paid_amount = floatval(trim(mysqli_real_escape_string($conn, $_POST['paid_amount'])));
            $due_amount = $bill_amount - $paid_amount; // Recalculate due_amount
            $remarks = trim(mysqli_real_escape_string($conn, $_POST['remarks']));
            $trans_mode_id = isset($_POST['trans_mode_id']) ? mysqli_real_escape_string($conn, $_POST['trans_mode_id']) : NULL;

            $stock_upload = isset($_POST['stock_upload']) ? trim(mysqli_real_escape_string($conn, $_POST['stock_upload'])) : 'NO';

            $status = ($due_amount > 0) ? "DUE" : "FULL PAID";

            // Fetch original values
            $query = mysqli_query($conn, "SELECT bill_amount, paid_amount, bill_file, vendor_id, purchase_date 
                                        FROM vendor_purchase 
                                        WHERE vendor_purchase_id = '$vendor_purchase_id'");
            if (!$query || mysqli_num_rows($query) == 0) {
                throw new Exception("Purchase record not found");
            }
            $result = mysqli_fetch_assoc($query);
            $bill_amount_old = $result['bill_amount'];
            $paid_amount_old = $result['paid_amount'];
            $bill_file_old = $result['bill_file'];
            $vendor_id_old = $result['vendor_id'];
            $purchase_date_old = $result['purchase_date'];

            // Decode existing bill files
            $existing_files = !empty($bill_file_old) ? json_decode($bill_file_old, true) : [];
            if (!is_array($existing_files)) {
                $existing_files = [];
            }

            // Handle file deletions
            $delete_files = isset($_POST['delete_files']) ? $_POST['delete_files'] : [];
            $target_dir = "./uploads/vendor_purchase_files/";

            // Remove selected files from existing_files and delete from server
            foreach ($delete_files as $index) {
                if (isset($existing_files[$index])) {
                    $file_to_delete = $existing_files[$index];
                    if (file_exists($target_dir . $file_to_delete)) {
                        unlink($target_dir . $file_to_delete);
                    }
                    unset($existing_files[$index]);
                }
            }
            // Reindex array to ensure continuous indices
            $existing_files = array_values($existing_files);

            // Handle new file uploads
            $new_files = [];
            if (!is_dir($target_dir)) {
                if (!mkdir($target_dir, 0777, true)) {
                    throw new Exception("Could not create directory $target_dir");
                }
            }

            if (!empty($_FILES['bill_file']['name'][0])) {
                $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
                $file_count = count($_FILES['bill_file']['name']);
                
                for ($i = 0; $i < $file_count; $i++) {
                    if (!empty($_FILES['bill_file']['name'][$i])) {
                        $original_file_name = $_FILES['bill_file']['name'][$i];
                        $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
                        if (!in_array($file_extension, $allowed_extensions)) {
                            throw new Exception("Invalid file type for $original_file_name. Only PDF, JPG, JPEG, PNG allowed.");
                        }
                        // Use the same naming convention as SUBMIT
                        $unique_file_name = 'VENDOR_BILL_' . $vendor_id . '_' . date('dmY_hisA') . '_' . (count($existing_files) + $i + 1) . '.' . $file_extension;
                        $target_file = $target_dir . $unique_file_name;

                        if (!move_uploaded_file($_FILES['bill_file']['tmp_name'][$i], $target_file)) {
                            throw new Exception("Failed to upload file $original_file_name");
                        }
                        $new_files[] = $unique_file_name;
                    }
                }
            }

            // Combine existing and new files
            $bill_files = array_merge($existing_files, $new_files);
            $bill_file_json = !empty($bill_files) ? json_encode($bill_files) : '';

            // Update vendor_purchase
            $sql = "UPDATE vendor_purchase 
                    SET bill_type_id='$bill_type_id',
                        vendor_id='$vendor_id', 
                        purchase_date='$purchase_date', 
                        bill_no='$bill_no', 
                        bill_amount='$bill_amount', 
                        paid_amount='$paid_amount',
                        due_amount='$due_amount',
                        status='$status',
                        remarks='$remarks',
                        bill_file='$bill_file_json'
                    WHERE vendor_purchase_id='$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update purchase: " . mysqli_error($conn));
            }


        // ===========================================================================================================
        /* ===============================
        🔴 REQUIRED: REVERSE OLD STOCK
        =============================== */
        $oldItems = mysqli_query($conn, "
            SELECT product_id, unit_id, qty, free_qty
            FROM vendor_purchase_items
            WHERE vendor_purchase_id = '$vendor_purchase_id'
        ");

        while ($old = mysqli_fetch_assoc($oldItems)) {
            $product_id = $old['product_id'];
            $unit_id = $old['unit_id'];
            $old_total_qty = $old['qty'] + $old['free_qty'];

            // Get current stock
            $stockQuery = mysqli_query($conn, "
                SELECT available_qty 
                FROM product_stock 
                WHERE product_id = '$product_id' AND unit_id = '$unit_id'
            ");

            if (mysqli_num_rows($stockQuery) > 0) {
                $stockRow = mysqli_fetch_assoc($stockQuery);
                $current_qty = $stockRow['available_qty'];

                // CRITICAL SAFETY CHECK
                if ($current_qty < $old_total_qty) {
                    // Get product name for better error message (optional but helpful)
                    $prodNameQuery = mysqli_query($conn, "SELECT product_name FROM product_master WHERE product_id = '$product_id'");
                    $prodName = mysqli_num_rows($prodNameQuery) > 0 ? mysqli_fetch_assoc($prodNameQuery)['product_name'] : "ID $product_id";

                    throw new Exception("Cannot reduce purchase quantity for product: <strong>$prodName</strong>. 
                                         Only $current_qty unit(s) available in stock, but trying to reverse $old_total_qty. 
                                         Item may have already been sold.");
                }

                $new_balance = $current_qty - $old_total_qty;

                // Update stock
                mysqli_query($conn, "
                    UPDATE product_stock 
                    SET available_qty = '$new_balance', last_updated = NOW()
                    WHERE product_id = '$product_id' AND unit_id = '$unit_id'
                ");

                // Ledger: Reverse old purchase as adjustment out
                mysqli_query($conn, "
                    INSERT INTO product_stock_ledger 
                    (product_id, unit_id, ref_type, ref_id, in_qty, out_qty, balance_qty, created_at)
                    VALUES 
                    ('$product_id', '$unit_id', 'adjustment', '$vendor_purchase_id', 0, '$old_total_qty', '$new_balance', NOW())
                ");
            }
            // If no stock row, skip (shouldn't happen if original had items)
        }

        // Delete old purchase items
        mysqli_query($conn, "DELETE FROM vendor_purchase_items WHERE vendor_purchase_id = '$vendor_purchase_id'");

        // ==================================================================
        // 🔴 INSERT NEW ITEMS + ADD STOCK (ONLY IF stock_upload = YES)
        // ==================================================================
        if ($stock_upload === 'YES' && isset($_POST['product_id']) && is_array($_POST['product_id'])) {
            $itemCount = count($_POST['product_id']);
            for ($i = 0; $i < $itemCount; $i++) {
                if (empty($_POST['product_id'][$i]) || empty($_POST['qty'][$i])) {
                    continue;
                }

                $product_id = (int)$_POST['product_id'][$i];
                $unit_id = (int)$_POST['unit_id'][$i];
                $mrp = (float)$_POST['mrp'][$i];
                $qty = (float)$_POST['qty'][$i];
                $free_qty = (float)($_POST['free_qty'][$i] ?? 0);
                $purchase_rate = (float)$_POST['purchase_rate'][$i];
                $discount = (float)($_POST['discount'][$i] ?? 0);
                $taxable_value = (float)($_POST['taxable_amount'][$i] ?? 0);
                $cgst_rate = (float)($_POST['cgst_rate'][$i] ?? 0);
                $cgst_amount = (float)($_POST['cgst_amount'][$i] ?? 0);
                $sgst_rate = (float)($_POST['sgst_rate'][$i] ?? 0);
                $sgst_amount = (float)($_POST['sgst_amount'][$i] ?? 0);
                $igst_rate = (float)($_POST['igst_rate'][$i] ?? 0);
                $igst_amount = (float)($_POST['igst_amount'][$i] ?? 0);
                $total_amount = (float)($_POST['total_amount'][$i] ?? 0);

                $total_in_qty = $qty + $free_qty;

                // Insert new item
                $sqlItem = "
                    INSERT INTO vendor_purchase_items
                    (vendor_purchase_id, product_id, unit_id, mrp, qty, free_qty, purchase_rate, discount, 
                     taxable_value, cgst_rate, cgst_amount, sgst_rate, sgst_amount, igst_rate, igst_amount, total_amount, created_at)
                    VALUES
                    ('$vendor_purchase_id', '$product_id', '$unit_id', '$mrp', '$qty', '$free_qty', '$purchase_rate', '$discount',
                     '$taxable_value', '$cgst_rate', '$cgst_amount', '$sgst_rate', '$sgst_amount', '$igst_rate', '$igst_amount', '$total_amount', NOW())
                ";
                if (!mysqli_query($conn, $sqlItem)) {
                    throw new Exception("Failed to insert purchase item: " . mysqli_error($conn));
                }

                // Update stock: Add new quantity
                $stockCheck = mysqli_query($conn, "
                    SELECT available_qty FROM product_stock 
                    WHERE product_id = '$product_id' AND unit_id = '$unit_id'
                ");
                if (mysqli_num_rows($stockCheck) > 0) {
                    $row = mysqli_fetch_assoc($stockCheck);
                    $new_balance = $row['available_qty'] + $total_in_qty;
                    mysqli_query($conn, "
                        UPDATE product_stock 
                        SET available_qty = '$new_balance', last_updated = NOW()
                        WHERE product_id = '$product_id' AND unit_id = '$unit_id'
                    ");
                } else {
                    $new_balance = $total_in_qty;
                    mysqli_query($conn, "
                        INSERT INTO product_stock (product_id, unit_id, available_qty, last_updated)
                        VALUES ('$product_id', '$unit_id', '$new_balance', NOW())
                    ");
                }

                // Ledger: New purchase in
                mysqli_query($conn, "
                    INSERT INTO product_stock_ledger
                    (product_id, unit_id, ref_type, ref_id, in_qty, out_qty, balance_qty, created_at)
                    VALUES
                    ('$product_id', '$unit_id', 'purchase', '$vendor_purchase_id', '$total_in_qty', 0, '$new_balance', NOW())
                ");
            }
        }
        // ========================================================================================================== 

            // Update vendor_due
            if ($vendor_id_old == $vendor_id) {
                $due_diff = ($bill_amount - $paid_amount) - ($bill_amount_old - $paid_amount_old);
                $sql = "UPDATE vendor_due SET due_amount = due_amount + '$due_diff' WHERE vendor_id = '$vendor_id'";
            } else {
                $sql = "UPDATE vendor_due SET due_amount = due_amount - ($bill_amount_old - $paid_amount_old) WHERE vendor_id = '$vendor_id_old'";
                if (!mysqli_query($conn, $sql) && mysqli_affected_rows($conn) == 0) {
                    $sql = "INSERT INTO vendor_due (vendor_id, due_amount) VALUES ('$vendor_id_old', '0')";
                    mysqli_query($conn, $sql);
                }
                $sql = "UPDATE vendor_due SET due_amount = due_amount + ($bill_amount - $paid_amount) WHERE vendor_id = '$vendor_id'";
            }
            if (!mysqli_query($conn, $sql)) {
                $check_due = mysqli_query($conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = '$vendor_id'");
                if (mysqli_num_rows($check_due) == 0) {
                    $sql = "INSERT INTO vendor_due (vendor_id, due_amount) VALUES ('$vendor_id', '$due_amount')";
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to update/insert vendor_due: " . mysqli_error($conn));
                    }
                } else {
                    throw new Exception("Failed to update vendor_due: " . mysqli_error($conn));
                }
            }

            // Update vendor_payment
            $sql = "DELETE FROM vendor_payment WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to delete old payment: " . mysqli_error($conn));
            }

            if ($paid_amount > 0) {
                $sql = "INSERT INTO vendor_payment (vendor_id, vendor_purchase_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks) 
                        VALUES ('$vendor_id', '$vendor_purchase_id', '$purchase_date', '$paid_amount', '$trans_mode_id', '$remarks')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert payment: " . mysqli_error($conn));
                }
            }

            // Update daily_sale_report for total_vendor_payments
            $amount_diff = $paid_amount - $paid_amount_old;
            if ($amount_diff != 0 || $purchase_date != $purchase_date_old) {
                if ($paid_amount_old > 0) {
                    $sql = "UPDATE daily_sale_report 
                            SET total_vendor_payments = total_vendor_payments - '$paid_amount_old' 
                            WHERE report_date = '$purchase_date_old'";
                    if (!mysqli_query($conn, $sql) && mysqli_affected_rows($conn) == 0) {
                        $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$purchase_date_old', '0')";
                        mysqli_query($conn, $sql);
                    }
                }

                if ($paid_amount > 0) {
                    $check_existing = mysqli_query($conn, "SELECT total_vendor_payments FROM daily_sale_report WHERE report_date = '$purchase_date'");
                    if (mysqli_num_rows($check_existing) == 0) {
                        $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$purchase_date', '$paid_amount')";
                    } else {
                        $sql = "UPDATE daily_sale_report 
                                SET total_vendor_payments = total_vendor_payments + '$paid_amount' 
                                WHERE report_date = '$purchase_date'";
                    }
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to update daily_sale_report: " . mysqli_error($conn));
                    }
                }
            }

            // Update daily_sale_report for total_vendor_purchase
            $bill_amount_diff = $bill_amount - $bill_amount_old;
            if ($bill_amount_diff != 0 || $purchase_date != $purchase_date_old) {
                if ($bill_amount_old > 0) {
                    $sql = "UPDATE daily_sale_report 
                            SET total_vendor_purchase = total_vendor_purchase - '$bill_amount_old' 
                            WHERE report_date = '$purchase_date_old'";
                    if (!mysqli_query($conn, $sql) && mysqli_affected_rows($conn) == 0) {
                        $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES ('$purchase_date_old', '0')";
                        mysqli_query($conn, $sql);
                    }
                }

                if ($bill_amount > 0) {
                    $check_existing = mysqli_query($conn, "SELECT total_vendor_purchase FROM daily_sale_report WHERE report_date = '$purchase_date'");
                    if (mysqli_num_rows($check_existing) == 0) {
                        $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES ('$purchase_date', '$bill_amount')";
                    } else {
                        $sql = "UPDATE daily_sale_report 
                                SET total_vendor_purchase = total_vendor_purchase + '$bill_amount' 
                                WHERE report_date = '$purchase_date'";
                    }
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to update daily_sale_report total_vendor_purchase: " . mysqli_error($conn));
                    }
                }
            }

            mysqli_commit($conn); // Commit transaction

            if (isset($_REQUEST['redirect']) && $_REQUEST['redirect'] === 'vendor_purchase_report') {
                // Safely get and URL-encode the parameters
                $from_date = urlencode($_REQUEST['search_from_date'] ?? '');
                $to_date   = urlencode($_REQUEST['search_to_date'] ?? '');
                $vendor_id = urlencode($_REQUEST['search_vendor_id'] ?? '');

                $redirect_url = "vendor_purchase_report.php?"
                            . "from_date={$from_date}"
                            . "&to_date={$to_date}"
                            . "&vendor_id={$vendor_id}"
                            . "&search="
                            . "&msg=" . urlencode("Successfully Updated");

                header("Location: " . $redirect_url);
            } else {
                header("Location: vendor_purchase.php?msg=" . urlencode("Successfully Updated"));
            }
 
        } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        // Delete any newly uploaded files on error
        foreach ($new_files as $file) {
            if (file_exists($target_dir . $file)) {
                unlink($target_dir . $file);
            }
        }
            header("Location: vendor_purchase.php?err=" . urlencode("Error: " . $e->getMessage()));
        }
        exit();
    }


    // DELETE
    if (isset($_POST['delete'])) {
        mysqli_begin_transaction($conn); // Start transaction
        try {
            $vendor_purchase_id = mysqli_real_escape_string($conn, $_POST['vendor_purchase_id']);
            $target_dir = "./uploads/vendor_purchase_files/";

            // Fetch purchase details
            $query = mysqli_query($conn, "SELECT purchase_date, bill_amount, paid_amount, bill_file, vendor_id 
                                        FROM vendor_purchase 
                                        WHERE vendor_purchase_id = '$vendor_purchase_id'");
            if (!$query || mysqli_num_rows($query) == 0) {
                throw new Exception("Record not found");
            }
            $result = mysqli_fetch_assoc($query);
            $purchase_date = $result['purchase_date'];
            $bill_amount = $result['bill_amount'];
            $paid_amount = $result['paid_amount'];
            $bill_file = $result['bill_file'];
            $vendor_id = $result['vendor_id'];

            // Delete files if they exist
            if (!empty($bill_file)) {
                $bill_files = json_decode($bill_file, true);
                if (is_array($bill_files)) {
                    foreach ($bill_files as $file) {
                        if (file_exists($target_dir . $file)) {
                            unlink($target_dir . $file);
                        }
                    }
                }
            }

            // Delete vendor_payment records
            $sql = "DELETE FROM vendor_payment WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to delete payments: " . mysqli_error($conn));
            }

        // ===========================================================================================================
        $items = mysqli_query(
                $conn,
                "SELECT product_id, unit_id, qty, free_qty
                FROM vendor_purchase_items
                WHERE vendor_purchase_id = '$vendor_purchase_id'"
            );
        while ($row = mysqli_fetch_assoc($items)) {
        $product_id = $row['product_id'];
        $unit_id = $row['unit_id'];
        $qty = $row['qty'] + $row['free_qty'];
        $stock = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT available_qty FROM product_stock WHERE product_id = '$product_id' AND unit_id = '$unit_id'"
        ));
        $balance = $stock['available_qty'] - $qty;
        mysqli_query(
            $conn,
            "UPDATE product_stock
            SET available_qty = '$balance', last_updated = NOW()
            WHERE product_id = '$product_id' AND unit_id = '$unit_id'"
        );
        // Ledger entry
        mysqli_query(
            $conn,
            "INSERT INTO product_stock_ledger
            (product_id, unit_id, ref_type, ref_id, in_qty, out_qty, balance_qty, created_at)
            VALUES
            ('$product_id', '$unit_id', 'adjustment', '$vendor_purchase_id', 0, '$qty', '$balance', NOW())"
        );
    }



        // ===========================================================================================================

            // Delete purchase record
            $sql = "DELETE FROM vendor_purchase WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to delete purchase: " . mysqli_error($conn));
            }

            // Update vendor_due
            $sql = "UPDATE vendor_due 
                    SET due_amount = due_amount - ($bill_amount - $paid_amount) 
                    WHERE vendor_id = '$vendor_id'";
            if (!mysqli_query($conn, $sql)) {
                $check_due = mysqli_query($conn, "SELECT due_amount FROM vendor_due WHERE vendor_id = '$vendor_id'");
                if (mysqli_num_rows($check_due) == 0) {
                    $sql = "INSERT INTO vendor_due (vendor_id, due_amount) VALUES ('$vendor_id', '0')";
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to insert vendor_due: " . mysqli_error($conn));
                    }
                } else {
                    throw new Exception("Failed to update vendor_due: " . mysqli_error($conn));
                }
            }

            // Update daily_sale_report
            if ($paid_amount > 0) {
                $sql = "UPDATE daily_sale_report 
                        SET total_vendor_payments = total_vendor_payments - '$paid_amount' 
                        WHERE report_date = '$purchase_date'";
                if (!mysqli_query($conn, $sql) && mysqli_affected_rows($conn) == 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$purchase_date', '0')";
                    mysqli_query($conn, $sql);
                }
            }

            // Update daily_sale_report for total_vendor_purchase
            if ($bill_amount > 0) {
                $sql = "UPDATE daily_sale_report 
                        SET total_vendor_purchase = total_vendor_purchase - '$bill_amount' 
                        WHERE report_date = '$purchase_date'";
                if (!mysqli_query($conn, $sql) && mysqli_affected_rows($conn) == 0) {
                    $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_purchase) VALUES ('$purchase_date', '0')";
                    mysqli_query($conn, $sql);
                }
            }



            mysqli_commit($conn); // Commit transaction
            header("Location: vendor_purchase.php?msg=Successfully deleted");
        } catch (Exception $e) {
            mysqli_rollback($conn); // Rollback on error
            header("Location: vendor_purchase.php?err=Error: " . $e->getMessage());
        }
        exit();
    }







        /* ===============================
        XEDIT FETCH DATA
        =============================== */
        $edit_items = [];

        if (isset($_REQUEST['xedit']) && !empty($_REQUEST['vendor_purchase_id'])) {

            $vendor_purchase_id = (int) $_REQUEST['vendor_purchase_id'];

            // Fetch purchase master
            $editQuery = mysqli_query(
                $conn,
                "SELECT * FROM vendor_purchase WHERE vendor_purchase_id = '$vendor_purchase_id'"
            );
            if ($editQuery && mysqli_num_rows($editQuery) > 0) {
                $edit = mysqli_fetch_assoc($editQuery);

                $bill_type_id   = $edit['bill_type_id'];
                $vendor_id      = $edit['vendor_id'];
                $purchase_date  = $edit['purchase_date'];
                $bill_no        = $edit['bill_no'];
                $bill_amount    = $edit['bill_amount'];
                $paid_amount    = $edit['paid_amount'];
                $due_amount     = $edit['due_amount'];
                $status         = $edit['status'];
                $remarks        = $edit['remarks'];
                $bill_file      = $edit['bill_file'];
                $trans_mode_id  = $edit['trans_mode_id'] ?? '';
            }

            // 🔴 Fetch purchase items
            $itemQuery = mysqli_query(
                $conn,
                "SELECT * FROM vendor_purchase_items 
                WHERE vendor_purchase_id = '$vendor_purchase_id'"
            );

            while ($row = mysqli_fetch_assoc($itemQuery)) {
                $edit_items[] = $row;
            }
        }


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Vendor Purchase</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <!-- GLOBAL MAINLY STYLES-->
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <!-- PLUGINS STYLES-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <!-- THEME STYLES-->
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <!-- PAGE LEVEL STYLES-->
    <script synopsis="javascript">

        function myFunction() {
            if (confirm("Are you sure to delete?") == true) {            
            return true;
            } else {
                return false;
                
            }
        }
        function convert_data_to_upper(x)
        {
	    x.value=x.value.toUpperCase();
        }
        function check_numeric(x)
        {
            var str="-0123456789.";
            i=0;
            number_of_decimal_point=0;
            while(i<x.value.length)
                {
                    //alert(x.value);
                    if(str.indexOf(x.value.charAt(i))==-1)
                        {
                        x.value=x.value.substring(0,i);
                        return false;
                        }
                    if(".".indexOf(x.value.charAt(i))!=-1)
                        {
                        number_of_decimal_point++;
                        if(number_of_decimal_point>1)
                            {
                            x.value=x.value.substring(0,i);
                            return false;
                            }
                        }
                    i++;
                }
         }

        function check_decimal(x)
        {
            var str="0123456789.";
            i=0;
            number_of_decimal_point=0;
            while(i<x.value.length)
                {
                    //alert(x.value);
                    if(str.indexOf(x.value.charAt(i))==-1)
                        {
                        x.value=x.value.substring(0,i);
                        return false;
                        }
                    if(".".indexOf(x.value.charAt(i))!=-1)
                        {
                        number_of_decimal_point++;
                        if(number_of_decimal_point>1)
                            {
                            x.value=x.value.substring(0,i);
                            return false;
                            }
                        }
                    i++;
                }
	 
        }
</script>

    <style>
    #purchase_items_table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
        background: #fff;
    }

    #purchase_items_table th,
    #purchase_items_table td {
        border: 1px solid #dcdcdc;
        padding: 4px 5px;
        vertical-align: middle;
    }

    #purchase_items_table th {
        background: #f3f3f3;
        font-weight: 600;
        white-space: nowrap;
    }

    #purchase_items_table input,
    #purchase_items_table select {
        width: 100%;
        height: 26px;
        font-size: 11px;
        padding: 2px 4px;
        border: 1px solid #cfcfcf;
        border-radius: 2px;
        box-sizing: border-box;
    }

    #purchase_items_table input:focus,
    #purchase_items_table select:focus {
        outline: none;
        border-color: #6c757d;
    }

    #purchase_items_table .removeRow {
        font-size: 11px;
        padding: 2px 6px;
        background: #dc3545;
        color: #fff;
        border: none;
        cursor: pointer;
    }

    #purchase_items_table .removeRow:hover {
        background: #b02a37;
    }
    </style>
    <style>
    #addRow {
        margin-top: 6px;
        font-size: 11px;
        padding: 4px 10px;
        background: #0d6efd;
        color: #fff;
        border: none;
        cursor: pointer;
    }

    #addRow:hover {
        background: #084298;
    }
    </style>
<style>
/* Compact purchase table */
.table-compact {
    font-size: 12px;
}
.table-compact th,
.table-compact td {
    padding: 6px 8px;
    vertical-align: middle;
    white-space: nowrap;
}
.table-compact thead th {
    padding: 8px;
    font-size: 12px;
}
.table-compact .text-ellipsis {
    max-width: 140px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.table-compact img {
    width: 25px !important;
}
.table-compact .action-btns {
    display: flex;
    gap: 6px;
}
</style>

</head>

<body class="fixed-navbar">
 


    <div class="page-wrapper">
        <!-- START HEADER-->
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html">
                    <span class="brand">Mondal Bhander
                        <span class="brand-tip"></span>
                    </span>
                    <span class="brand-mini">M</span>
                </a>
            </div>
            <div class="flexbox flex-1">
                <!-- START TOP-LEFT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li>
                        <a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a>
                    </li>
                    <li class="header-name">
                        <h5><b>Vendor Payment</b></h5>
                    </li>
                </ul>
                <!-- END TOP-LEFT TOOLBAR-->
                <!-- START TOP-RIGHT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li class="dropdown dropdown-user">
                        <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                            <img src="dashboard-source/assets/img/admin-avatar.png" />
                            <span>Admin</span>
                            
                            <i class="fa fa-angle-down m-l-5"></i></a>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="logout"><i class="fa fa-power-off"></i>Logout</a>
                        </ul>
                    </li>
                </ul>
                <!-- END TOP-RIGHT TOOLBAR-->
            </div>
        </header>
        <!-- END HEADER-->
<!-- Nav header side =========================================-->
            <?php include 'dashboard_header.php'; ?>
<!-- Nav header side =========================================-->



<!--=====================================-->
        <div class="content-wrapper">
<!--=====================================-->

<!--=========== Start Party Details===============================-->

            <div class="page-content fade-in-up">
                <div class="row">

                <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Vendor Purchse Entry</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                            
                                    <?php
                                    if (isset($_GET["msg"])) {
                                    $msg = $_GET["msg"];
                                    
                                    echo'
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <strong>'. $msg . '</strong>
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        </div>';
                                    }
                                    
                                    if (isset($_GET["err"])) {
                                    $err = $_GET["err"];
                                    
                                    echo'
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <strong>'. $err . '</strong>
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        </div>';
                                    }
                                    ?>
                                        <form action="" method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="vendor_purchase_id" value="<?= isset($_REQUEST['xedit']) ? $vendor_purchase_id : ''; ?>">
                                            <div class="row">
                                                <div class="col-lg-2 form-group">
                                                    <label><b>Bill Type</b> <span class="text-danger">*</span></label>
                                                    <select class="form-control bill_type_id" name="bill_type_id" id="bill_type_id" required>
                                                        <option value="" selected>Choose Bill Type</option>
                                                        <?php
                                                        $sql = mysqli_query($conn, "SELECT * FROM bill_type_master");
                                                        while ($fetch1 = mysqli_fetch_array($sql)) { ?>
                                                            <option value="<?php echo $fetch1['bill_type_id']; ?>" 
                                                                <?php if ((isset($_REQUEST['xedit'])) && ($bill_type_id == $fetch1['bill_type_id'])) { echo "selected"; } ?>>
                                                                <?php echo $fetch1['bill_type_name']; ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                                <div class="col-lg-3 form-group">
                                                    <label><b>Vendor</b> <span class="text-danger">*</span></label>
                                                    <select class="form-control vendor_id select2" name="vendor_id" id="vendor_id" required>
                                                        <option value="" selected>Choose Vendor</option>
                                                        <option value="Add Vendor">Add Vendor</option>

                                                        <?php
                                                        $sql = mysqli_query($conn, "SELECT * FROM vendor_master ORDER BY vendor_name");
                                                        while ($fetch1 = mysqli_fetch_array($sql)) { ?>
                                                            <option value="<?php echo $fetch1['vendor_id']; ?>" 
                                                                <?php if ((isset($_REQUEST['xedit'])) && ($vendor_id == $fetch1['vendor_id'])) { echo "selected"; } ?>>
                                                                <?php echo $fetch1['vendor_name']; ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                                <div class="col-lg-2 form-group ">
                                                    <label><b>Purchase Date</b> <span class="text-danger">*</span></label>
                                                    <input type="date" class="form-control purchase_date" name="purchase_date" 
                                                        value="<?= isset($_REQUEST['xedit']) ? $purchase_date : date('Y-m-d'); ?>" required>
                                                </div>

                                                <div class="col-lg-2 form-group">
                                                    <label><b>Bill No.</b>  </label>
                                                    <input type="text" class="form-control bill_no" name="bill_no" 
                                                        value="<?= isset($_REQUEST['xedit']) ? $bill_no : ''; ?>" 
                                                        onkeyup="convert_data_to_upper(this);"  >
                                                </div>
                                                <div class="col-sm-3 form-group  ">
                                                    <label><b>Remarks</b></label>
                                                    <input class="form-control" type="text" name="remarks" 
                                                        value="<?= isset($_REQUEST['xedit']) ? $remarks : ''; ?>" 
                                                        onkeyup="convert_data_to_upper(this);" placeholder="Enter Remarks">
                                                </div>

                                                <div class="col-sm-2 form-group  ">
                                                    <label><b>Upload Bill</b></label>
                                                     <input type="file" name="bill_file[]" multiple accept=".pdf,.jpg,.jpeg,.png">
                                                   
                                                </div>
                                                <div class="col-lg-2 form-group">
                                                    <label><b>Bill Amount</b> <span class="text-danger">*</span></label>
                                                    <input class="form-control" type="text" name="bill_amount"  id="bill_amount"
                                                        value="<?= isset($_REQUEST['xedit']) ? $bill_amount : ''; ?>" 
                                                        onkeyup="check_decimal(this); calculateDue();" required>
                                                </div>
                                                <div class="col-lg-2 form-group">
                                                    <label><b>Paid Amount</b>  </label>
                                                    <input class="form-control" type="text" name="paid_amount"  id="paid_amount"
                                                        value="<?= isset($_REQUEST['xedit']) ? $paid_amount : ''; ?>" 
                                                        onkeyup="check_decimal(this); calculateDue();">
                                                </div>
                                                <div class="col-lg-2 form-group" >
                                                    <label><b>Due</b></label>
                                                    <input class="form-control" type="text" name="due_amount" id="due_amount"
                                                        value="<?= isset($_REQUEST['xedit']) ? $due_amount : ''; ?>" 
                                                        onkeyup="convert_data_to_upper(this);" placeholder=""  readonly>
                                                        
                                                </div>

                                                <div class="col-lg-2 form-group" >
                                                    <label><b>Status</b></label>
                                                     <input class="form-control" type="text" name="status" class="status" value="<?= isset($_REQUEST['xedit']) ? $status : ''; ?>" readonly>
                                                </div>
                                               
                                                <div class="col-lg-2 form-group  ">
                                                    <label><b>Tnx Mode </b><span class="text-danger">*</span></label>
                                                    <select class="form-control" name="trans_mode_id" id="trans_mode_id" >
                                                        <option value="" selected>Choose </option>
                                                        <?php
                                                        $sql_2 = mysqli_query($conn, "SELECT * FROM transaction_modes ORDER BY mode_name");
                                                        while ($fetch_2 = mysqli_fetch_array($sql_2)) 
                                                        {
                                                            // Skip if mode_name is 'Cheque'
                                                            $excluded_modes = ['Cheque', 'Bank Charges', 'Bank Transfer'];
                                                            if (!in_array($fetch_2['mode_name'], $excluded_modes)) 
                                                            { ?>
                                                                <option value="<?php echo $fetch_2['trans_mode_id']; ?>" <?php if((isset($_REQUEST['xedit'])) && ($trans_mode_id==$fetch_2['trans_mode_id'])){ echo "selected";}?>><?php echo $fetch_2['mode_name']; ?></option>
                                                        <?php 
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                
                                                <?php 
                                                if (isset($_REQUEST['xedit']) && !empty($bill_file)) 
                                                {?>
                                                <div class="col-sm-3 form-group">
                                                    <label><b>Existing Bills</b></label>
                                                    <?php
                                                    $bill_files = json_decode($bill_file, true); // Decode JSON array
                                                    if (is_array($bill_files) && !empty($bill_files)) {
                                                        echo '<div class="mt-2 ml-3">';
                                                        foreach ($bill_files as $index => $file) {
                                                            // Sanitize filename to prevent XSS
                                                            $safe_file = htmlspecialchars($file, ENT_QUOTES, 'UTF-8');
                                                            echo '<div class="form-check">';
                                                            echo '<input type="checkbox" class="form-check-input" name="delete_files[]" value="' . $index . '" id="file_' . $index . '">';
                                                            echo '<label class="form-check-label" for="file_' . $index . '">';
                                                            echo "<a href='./uploads/vendor_purchase_files/$safe_file' target='_blank' class='ml-2'>" . basename($safe_file) . "</a>";
                                                            echo '</label>';
                                                            echo '</div>';
                                                        }
                                                        echo '</div>';
                                                    }
                                                    ?>
                                                </div>

                                                <?php
                                                } 
                                                ?>

                                                <div class="col-6 m-b-20">
                                                   
                                                        <span><b>Stock Upload &nbsp;</b></span>
                                                        <label class="ui-radio ui-radio-success">
                                                            <input type="radio" name="stock_upload" value="YES" checked>
                                                            <span class="input-span"></span>YES &nbsp;</label>
                                                        <label class="ui-radio ui-radio-danger">
                                                            <input type="radio" name="stock_upload" value="NO">
                                                            <span class="input-span"></span>NO</label>
                                                   
                                                </div>



                                                <div class="col-lg-12 mt-3" id="stock_upload_section">
                                                    <h6><b>Purchase Items</b></h6>

                                                    <div class="table-responsive">
                                                        <table class="table table-bordered table-sm" id="purchase_items_table">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th width="400px">Product</th>
                                                                    <th width="80px">Unit <span class="text-danger">*</span></th>

                                                                    <th>MRP <span class="text-danger">*</span></th>
                                                                    <th>Qty <span class="text-danger">*</span></th>
                                                                    <th>Free</th>
                                                                    <th>Rate <span class="text-danger">*</span></th>
                                                                    <th>Discount</th>
                                                                    <th class="gst-col">CGST %</th>
                                                                    <th class="gst-col">SGST %</th>
                                                                    <th class="gst-col">IGST %</th>
                                                                    <th>Total</th>
                                                                    <th>Action</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>

                                                            <?php if (!empty($edit_items)) { ?>
                                                                <?php foreach ($edit_items as $item) { ?>
                                                                    <tr>
                                                                        <td>
                                                                            <select name="product_id[]" class="form-control product_id" required>
                                                                                <option value="">Choose</option>
                                                                                <?php
                                                                                $p = mysqli_query($conn,"SELECT product_id, product_name FROM product_master ORDER BY product_name");
                                                                                while($pr = mysqli_fetch_assoc($p)){
                                                                                    $sel = ($pr['product_id'] == $item['product_id']) ? 'selected' : '';
                                                                                    echo "<option value='{$pr['product_id']}' $sel>{$pr['product_name']}</option>";
                                                                                }
                                                                                ?>
                                                                            </select>
                                                                        </td>

                                                                        <td>
                                                                            <select name="unit_id[]" 
                                                                                class="form-control unit_id"
                                                                                data-selected="<?= $item['unit_id'] ?>" 
                                                                                required>
                                                                            <option value="">Loading...</option>
                                                                        </select>
                                                                        </td>

                                                                        <td><input type="text" name="mrp[]" value="<?= $item['mrp'] ?>" class="form-control"></td>
                                                                        <td><input type="text" name="qty[]" value="<?= $item['qty'] ?>" class="form-control"></td>
                                                                        <td><input type="text" name="free_qty[]" value="<?= $item['free_qty'] ?>" class="form-control"></td>
                                                                        <td><input type="text" name="purchase_rate[]" value="<?= $item['purchase_rate'] ?>" class="form-control"></td>
                                                                        <td>
                                                                            <input type="text" name="discount[]" value="<?= $item['discount'] ?>" class="form-control">
                                                                            <input type="hidden" name="taxable_amount[]" value="<?= $item['taxable_value'] ?>">
                                                                        </td>

                                                                        <td class="gst-col">
                                                                            <input type="text" name="cgst_rate[]" value="<?= $item['cgst_rate'] ?>" class="form-control">
                                                                            <input type="hidden" name="cgst_amount[]" value="<?= $item['cgst_amount'] ?>">
                                                                        </td>
                                                                        <td class="gst-col">
                                                                            <input type="text" name="sgst_rate[]" value="<?= $item['sgst_rate'] ?>" class="form-control">
                                                                            <input type="hidden" name="sgst_amount[]" value="<?= $item['sgst_amount'] ?>">
                                                                        </td>
                                                                        <td class="gst-col">
                                                                            <input type="text" name="igst_rate[]" value="<?= $item['igst_rate'] ?>" class="form-control">
                                                                            <input type="hidden" name="igst_amount[]" value="<?= $item['igst_amount'] ?>">
                                                                        </td>

                                                                        <td>
                                                                            <input type="text" name="total_amount[]" value="<?= $item['total_amount'] ?>" class="form-control" readonly>
                                                                        </td>

                                                                        <td>
                                                                            <button type="button" class="btn btn-danger btn-sm removeRow">X</button>
                                                                        </td>
                                                                    </tr>
                                                                <?php } ?>

                                                            <?php } else { ?>


                                                                <tr>
                                                                    <td>
                                                                        <select name="product_id[]" class="form-control product_id " required>
                                                                            <option value="">Choose</option>
                                                                            <?php
                                                                            $p = mysqli_query($conn,"SELECT product_id, product_name FROM product_master ORDER BY product_name");
                                                                            while($pr = mysqli_fetch_assoc($p)){
                                                                                echo "<option value='{$pr['product_id']}'>{$pr['product_name']}</option>";
                                                                            }
                                                                            ?>
                                                                        </select>
                                                                    </td>
                                                                    <td>
                                                                        <select name="unit_id[]" class="form-control unit_id" required>
                                                                            <option value="">Select</option>
                                                                        </select>
                                                                    </td>
                                                                    <td><input type="text" name="mrp[]" class="form-control" required></td>
                                                                    <td><input type="text" name="qty[]" class="form-control" required></td>
                                                                    <td><input type="text" name="free_qty[]" class="form-control"></td>
                                                                    <td><input type="text" name="purchase_rate[]" class="form-control" required></td>
                                                                    <td>
                                                                        <input type="text" name="discount[]" class="form-control">
                                                                          <input type="hidden" name="taxable_amount[]" class="form-control mt-1  gst-col"  placeholder="Taxable" readonly>
                                                                    </td>
                                                                    <td class="gst-col">
                                                                        <input type="text" name="cgst_rate[]" class="form-control">
                                                                        <input type="hidden" name="cgst_amount[]" class="form-control" readonly>
                                                                    </td>
                                                                    <td class="gst-col">
                                                                        <input type="text" name="sgst_rate[]" class="form-control">
                                                                        <input type="hidden" name="sgst_amount[]" class="form-control" readonly>
                                                                    </td>
                                                                    <td class="gst-col">
                                                                        <input type="text" name="igst_rate[]" class="form-control">
                                                                        <input type="hidden" name="igst_amount[]" class="form-control" readonly>
                                                                    </td>
                                                                    <td><input type="text" name="total_amount[]" class="form-control" readonly></td>
                                                                    <td>
                                                                        <button type="button" class="btn btn-danger btn-sm removeRow">X</button>
                                                                    </td>
                                                                </tr>

                                                            <?php } ?>




                                                            </tbody>
                                                        </table>

                                                        <div class="text-right">
                                                            <button type="button" class="btn btn-primary btn-sm" id="addRow">+ Add Item</button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 form-group ">
                                                    <label>&nbsp;</label>
                                                    <div>
                                                        <?php if (isset($_REQUEST['xedit'])) { ?>
                                                            <button class="btn btn-warning" name="update" type="submit">Update</button>
                                                        <?php } else { ?>
                                                            <button class="btn btn-success" name="submit" type="submit">Submit</button>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

  
            <div class="page-content fade-in-up">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="ibox">
                                <div class="ibox-head">
                                    <div class="ibox-title">Today's Vendor  Purchase Details</div>
                                </div>
                                <div class="ibox-body" >
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search Purchase Records...">
                                        </div>
                                    </div>


                                <table class="table table-compact" style="border-bottom: 1px solid gray;">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Dt</th>
                                            <th>Bill</th>
                                            <th>Vendor</th>
                                            <th>No</th>
                                            <th class="text-end">Amt</th>
                                            <th class="text-end">Paid</th>
                                            <th class="text-end">Due</th>
                                            <th>Remark</th>
                                            <th>File</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>

                                    <tbody id="purchaseRecordTable">
                                    <?php
                                        $sql1 = "SELECT vp.*,vm.vendor_name ,btm.bill_type_name
                                                FROM vendor_purchase vp
                                                LEFT JOIN vendor_master vm ON vm.vendor_id = vp.vendor_id
                                                LEFT JOIN bill_type_master btm ON btm.bill_type_id = vp.bill_type_id
                                                WHERE vp.purchase_date = CURDATE() ORDER BY vp.vendor_purchase_id ";
                                        $query1 = mysqli_query($conn, $sql1);
                                                                            
                                        while ($prd = mysqli_fetch_array($query1)) {
                                        $vendor_purchase_id = $prd['vendor_purchase_id'];
                                        $due_amount = $prd['bill_amount'] - $prd['paid_amount'];
                                    ?>
                                        <tr>
                                            <td><?= (new DateTime($prd['purchase_date']))->format('d/m/y') ?></td>
                                            <td><?= $prd['bill_type_name'] ?></td>
                                            <td class="text-ellipsis"><?= $prd['vendor_name'] ?></td>
                                            <td><?= $prd['bill_no'] ?></td>

                                            <td class="text-end"><?= number_format($prd['bill_amount'],2) ?></td>
                                            <td class="text-end"><?= number_format($prd['paid_amount'],2) ?></td>
                                            <td class="text-end"><?= number_format($due_amount,2) ?></td>

                                            <td class="text-ellipsis">
                                                <?= $prd['status'] ?><?= ($prd['remarks']!='') ? ' / '.$prd['remarks'] : '' ?>
                                            </td>

                                            <td>
                                                <?php
                                                if (!empty($prd['bill_file'])) {
                                                    foreach (json_decode($prd['bill_file'], true) as $file) { ?>
                                                        <a href="./uploads/vendor_purchase_files/<?= htmlspecialchars($file) ?>" download>
                                                            <img src="dashboard-source/assets/img/download.png">
                                                        </a>
                                                <?php }} ?>
                                            </td>

                                            <td>
                                                <div class="action-btns">
                                                    <button type="button"
                                                        class="btn btn-link p-0 viewPurchase"
                                                        data-id="<?= $vendor_purchase_id ?>">
                                                        <img src="dashboard-source/assets/img/visual.png">
                                                    </button>

                                                    <a href="vendor_purchase.php?xedit=1&vendor_purchase_id=<?= $vendor_purchase_id ?>">
                                                        <img src="dashboard-source/assets/img/pencil.png">
                                                    </a>

                                                    <form method="post" onsubmit="return confirm('Delete?');">
                                                        <input type="hidden" name="vendor_purchase_id" value="<?= $vendor_purchase_id ?>">
                                                        <button type="submit" name="delete" style="border:none;background:none;">
                                                            <img src="dashboard-source/assets/img/delete.png">
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>

                               

                                </div>

                            </div>     
                        </div>
                    </div>          
            </div>     


            <!-- Add this modal HTML right after your existing select dropdown div -->
            <div class="modal fade" id="addVendorModal" tabindex="-1" role="dialog" aria-labelledby="addVendorModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="addVendorModalLabel">Add New Vendor</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <form id="addVendorForm">
                                <div class="form-group">
                                    <label for="vendor_name"><b>Vendor Name</b> <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="vendor_name" name="vendor_name" required>
                                </div>
                                <div class="form-group">
                                    <label for="vendor_phone"><b>Vendor Phone</b></label>
                                    <input type="tel" class="form-control" id="vendor_phone" name="vendor_phone">
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="saveVendorBtn">Save Vendor</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Outstanding Update Modal -->
            <div class="modal fade" id="outstandingModal" tabindex="-1" role="dialog" aria-labelledby="outstandingModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="outstandingModalLabel">Update Outstanding Amount</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <form id="outstandingForm">
                                <input type="hidden" id="modal_vendor_id" name="vendor_id">
                                <div class="form-group">
                                    <label for="outstanding_amount"><b>Current Outstanding Amount</b></label>
                                    <input type="text" class="form-control" id="outstanding_amount" name="outstanding_amount" 
                                        onkeyup="check_decimal(this)" required>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="saveOutstanding">Save Changes</button>
                        </div>
                    </div>
                </div>
            </div>

<!--=========== End Party Details===============================-->
            <!-- VIEW PURCHASE ITEMS MODAL -->
            <div class="modal fade" id="viewPurchaseModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Purchase Item Details</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body">
                    <div id="purchaseItemContent">
                    <p class="text-center text-muted">Loading...</p>
                    </div>
                </div>

                </div>
            </div>
            </div>








        <!-- Nav header side =========================================-->
                <?php include 'dashboard_footer.php'; ?>
        <!-- Nav header side =========================================-->
<!--=====================================-->
        </div>
    </div>
<!--=====================================-->

    <!-- BEGIN PAGA BACKDROPS-->
    <div class="sidenav-backdrop backdrop"></div>
    <div class="preloader-backdrop">
        <div class="page-preloader">Loading</div>
    </div>
    <!-- END PAGA BACKDROPS-->
    <!-- CORE PLUGINS-->
    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/popper.js/dist/umd/popper.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <!-- PAGE LEVEL PLUGINS-->
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript"></script>
    <!-- CORE SCRIPTS-->
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js" type="text/javascript"></script>
 
    <script>
        $(document).ready(function() 
        {
            initProductSelect2();
            // Initialize Select2 on vendor_id select
            $('#vendor_id').select2({
                placeholder: "Select Vendor Name",
                allowClear: true,
                width: '100%'
            });


            $("#searchInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#purchaseRecordTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });


            // Trigger modal when "Add Vendor" is selected
            $('#vendor_id').on('change', function() {
                if ($(this).val() === "Add Vendor") {
                    $('#addVendorModal').modal('show');
                    $(this).val('').trigger('change');
                }
            });

            // Handle new vendor form submission
            $('#saveVendorBtn').on('click', function() {
                let vendorName = $('#vendor_name').val().trim();
                let vendorPhone = $('#vendor_phone').val().trim();

                if (!vendorName) {
                    alert('Vendor name is required!');
                    return;
                }

                $.ajax({
                    url: 'save_vendor.php',
                    type: 'POST',
                    data: {
                        vendor_name: vendorName,
                        vendor_phone: vendorPhone
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            // Add new option to select
                            let newOption = new Option(response.vendor_name, response.vendor_id, true, true);
                            $('#vendor_id').append(newOption);
                            
                            // Close modal and reset form
                            $('#addVendorModal').modal('hide');
                            $('#addVendorForm')[0].reset();
                            
                            // Immediately show outstanding modal with default 0
                            $('#modal_vendor_id').val(response.vendor_id);
                            $('#outstanding_amount').val('0.00');
                            $('#outstandingModal').modal('show');
                            
                            alert('Vendor added successfully!');
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Error adding vendor: ' + error);
                    }
                });
            });

            // Reset form when add vendor modal is closed
            $('#addVendorModal').on('hidden.bs.modal', function() {
                $('#addVendorForm')[0].reset();
            });

        // Vendor selection change handler
        $('#vendor_id').change(function() {
            var vendorId = $(this).val();
            
            if(vendorId && vendorId !== "Add Vendor") {
                $.ajax({
                    url: 'check_vendor_due.php',
                    type: 'POST',
                    data: {vendor_id: vendorId},
                    dataType: 'json',
                    success: function(response) {
                        if(response.success) {
                            if(response.outstanding_update != 1) {
                                $('#modal_vendor_id').val(vendorId);
                                $('#outstandingModal').modal('show');
                            } else {
                               
                            }
                        } else {
                            console.log('Error checking vendor due: ' + response.message);

                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error checking vendor due: ' + error);
         
                    }
                });
            } else {
    
                $('#modal_vendor_id').val('');
                $('#outstanding_amount').val('');
            }
        });
 
        // Save outstanding amount
        $('#saveOutstanding').click(function() {
            var vendorId = $('#modal_vendor_id').val();
            var outstandingAmount = $('#outstanding_amount').val();

            $.ajax({
                url: 'update_outstanding.php',
                type: 'POST',
                data: {
                    vendor_id: vendorId,
                    outstanding_amount: outstandingAmount
                },
                dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        alert('Outstanding amount updated successfully');
                        $('#outstandingModal').modal('hide');
                       
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error updating outstanding amount');
                }
            });
        });

        // When outstanding modal is closed without saving
        $('#outstandingModal').on('hidden.bs.modal', function (e) {
            var vendorId = $('#modal_vendor_id').val();
            if(vendorId) {
                $.ajax({
                    url: 'check_vendor_due.php',
                    type: 'POST',
                    data: {vendor_id: vendorId},
                    dataType: 'json',
                    success: function(response) {
                        if(response.success && response.outstanding_update != 1) {
                            // Reset vendor selection and clear fields if outstanding not updated
                            $('#vendor_id').val('').trigger('change');
                           
                            $('#modal_vendor_id').val('');
                            $('#outstanding_amount').val('');
                        }
                    }
                });
            }
        });

        // Trigger change if editing existing record
        <?php if(isset($_REQUEST['xedit']) && !empty($vendor_id)) { ?>
            $('#vendor_id').trigger('change');
        <?php } ?>
        
           
    
        });

        function calculateDue() {
        let billAmount = parseFloat(document.getElementById("bill_amount").value) || 0;
        let paidAmountField = document.getElementById("paid_amount");
        let paidAmount = parseFloat(paidAmountField.value) || 0;
        let dueAmountField = document.getElementById("due_amount");
        let transModeField = document.getElementById("trans_mode_id");
        let statusField = document.querySelector("input[name='status']"); // Hidden status field

        // Prevent paid amount from exceeding bill amount
        if (paidAmount > billAmount) {
            alert("❌ Paid amount cannot be greater than Bill amount!");
            paidAmountField.value = billAmount.toFixed(2);
            paidAmount = billAmount;
        }

        let dueAmount = billAmount - paidAmount;
        dueAmountField.value = dueAmount.toFixed(2); // Ensure 2 decimal places

         // ✅ Update Status Field
        let statusText = (dueAmount === 0) ? "FULL PAID" : "DUE";
        statusField.value = statusText; // Update status input field
        
        // Show & Require Transaction Mode when due_amount != bill_amount and due_amount != 0
        if (dueAmount !== billAmount) {
            transModeField.removeAttribute("disabled");
            transModeField.setAttribute("required", "required");
        } else {
            transModeField.value = ""; // Reset value
            transModeField.setAttribute("disabled", "disabled");
            transModeField.removeAttribute("required");
        }
    }

    </script>

    <script>
/* =========================
   SELECT2 INIT
========================= */
function initProductSelect2(context = document) {
    $(context).find('.product_id').select2({
        placeholder: "Select Product",
        allowClear: true,
        width: '100%'
    });
}

/* =========================
   ROW CALCULATION
========================= */
 function recalculateRow(row) {

    let qty   = parseFloat(row.find('input[name="qty[]"]').val()) || 0;
    let rate  = parseFloat(row.find('input[name="purchase_rate[]"]').val()) || 0;
    let disc  = parseFloat(row.find('input[name="discount[]"]').val()) || 0;

    let billTypeText = $('#bill_type_id option:selected').text().toUpperCase();

    let baseAmount = (qty * rate) - disc;
    if (baseAmount < 0) baseAmount = 0;

    // NON-GST BILL
    if (billTypeText.includes('NON')) {

        row.find('input[name="taxable_amount[]"]').val(baseAmount.toFixed(2));
        row.find('input[name="cgst_amount[]"]').val('0.00');
        row.find('input[name="sgst_amount[]"]').val('0.00');
        row.find('input[name="igst_amount[]"]').val('0.00');

        row.find('input[name="total_amount[]"]').val(baseAmount.toFixed(2));
        return;
    }

    // GST BILL
    let cgstRate = parseFloat(row.find('input[name="cgst_rate[]"]').val()) || 0;
    let sgstRate = parseFloat(row.find('input[name="sgst_rate[]"]').val()) || 0;
    let igstRate = parseFloat(row.find('input[name="igst_rate[]"]').val()) || 0;

    let cgstAmt = (baseAmount * cgstRate) / 100;
    let sgstAmt = (baseAmount * sgstRate) / 100;
    let igstAmt = (baseAmount * igstRate) / 100;

    let total = baseAmount + cgstAmt + sgstAmt + igstAmt;

    row.find('input[name="taxable_amount[]"]').val(baseAmount.toFixed(2));
    row.find('input[name="cgst_amount[]"]').val(cgstAmt.toFixed(2));
    row.find('input[name="sgst_amount[]"]').val(sgstAmt.toFixed(2));
    row.find('input[name="igst_amount[]"]').val(igstAmt.toFixed(2));
    row.find('input[name="total_amount[]"]').val(total.toFixed(2));
}


/* =========================
   DOCUMENT READY
========================= */
$(document).ready(function () {

    initProductSelect2();

    /* 🔹 ADD ROW */
    $('#addRow').on('click', function () {

        let table = $('#purchase_items_table tbody');
        let firstRow = table.find('tr:first');

        // Destroy select2 before cloning
        firstRow.find('.product_id').select2('destroy');

        let newRow = firstRow.clone();

        // Blank required fields
        newRow.find('input[name="mrp[]"]').val('');
        newRow.find('input[name="qty[]"]').val('');
        newRow.find('input[name="purchase_rate[]"]').val('');

        // Default zero fields
        newRow.find('input[name="free_qty[]"]').val(0);
        newRow.find('input[name="discount[]"]').val(0);
        newRow.find('input[name="cgst_rate[]"]').val(0);
        newRow.find('input[name="sgst_rate[]"]').val(0);
        newRow.find('input[name="igst_rate[]"]').val(0);
        newRow.find('input[name="total_amount[]"]').val('0.00');

        // Reset selects
        newRow.find('select').val('');
        newRow.find('.unit_id').html('<option value="">Select</option>');

        table.append(newRow);

        // Re-init select2
        initProductSelect2(firstRow);
        initProductSelect2(newRow);
    });

    /* 🔹 REMOVE ROW */
    $(document).on('click', '.removeRow', function () {
        let rows = $('#purchase_items_table tbody tr');
        if (rows.length > 1) {
            $(this).closest('tr').remove();
        }
    });

    $(document).on('change', '.product_id', function () {

    let row = $(this).closest('tr');
    let productId = $(this).val();

    let unitSelect = row.find('.unit_id');
    let mrpInput   = row.find('.mrp');

    // if product cleared
    if (!productId) {
        unitSelect.html('<option value="">Select</option>');
        mrpInput.val('');
        return;
    }

    // Mark this as USER change
    row.data('user-change', true);

    unitSelect.html('<option value="">Loading...</option>');

    $.ajax({
        url: 'ajax_get_unit_rate.php',
        type: 'GET',
        data: { product_id: productId },
        dataType: 'json',
        success: function (res) {

            unitSelect.empty().append('<option value="">Select</option>');

            if (res.success && res.units.length > 0) {
                $.each(res.units, function (i, unit) {
                    unitSelect.append(
                        `<option value="${unit.unit_id}">${unit.unit_name}</option>`
                    );
                });
            }

            // ✅ RESET ONLY ON USER CHANGE
            if (row.data('user-change') === true) {
                mrpInput.val(res.default_mrp ?? '');
            }
        }
    });
});

    /* 🔹 PRODUCT → LOAD UNITS */
    $(document).ready(function () {

        // 🔥 XEDIT FIX: auto load unit for existing rows
 

                $('#purchase_items_table tbody tr').each(function () {

                    let row = $(this);
                    let productId = row.find('.product_id').val();
                    let unitSelect = row.find('.unit_id');
                    let selectedUnit = unitSelect.data('selected');

                    let mrpInput = row.find('.mrp');
                    let oldMrp = mrpInput.data('old');

                    // ❌ NOT a user change
                    row.data('user-change', false);

                    if (productId) {
                        $.ajax({
                            url: 'ajax_get_unit_rate.php',
                            type: 'GET',
                            data: { product_id: productId },
                            dataType: 'json',
                            success: function (res) {

                                unitSelect.empty().append('<option value="">Select</option>');

                                if (res.success && res.units.length > 0) {
                                    $.each(res.units, function (i, unit) {
                                        unitSelect.append(
                                            `<option value="${unit.unit_id}">${unit.unit_name}</option>`
                                        );
                                    });

                                    // ✅ Restore unit
                                    if (selectedUnit) {
                                        unitSelect.val(selectedUnit);
                                    }
                                }

                                // ✅ Restore MRP
                                if (oldMrp !== undefined) {
                                    mrpInput.val(oldMrp);
                                }
                            }
                        });
                    }
                });



    });

 
    /* 🔹 RECALCULATE ON ANY CHANGE */
    $(document).on(
        'keyup change',
        'input[name="qty[]"], input[name="purchase_rate[]"], input[name="discount[]"], inpfut[name="cgst_rate[]"], input[name="sgst_rate[]"], input[name="igst_rate[]"], .unit_id',
        function () {
            recalculateRow($(this).closest('tr'));
        }
    );

});
</script>

<script>
function checkStockUpload() {
    let stockUploadValue = $('input[name="stock_upload"]:checked').val();
    let section = $('#stock_upload_section');

    if (stockUploadValue === 'YES') {
        section.show();

        // ENABLE inputs + required
        section.find('input, select').prop('disabled', false);
        section.find('.product_id, .unit_id, input[name="mrp[]"], input[name="qty[]"], input[name="purchase_rate[]"]')
               .attr('required', true);

    } else {
        section.hide();

        // DISABLE inputs + remove required
        section.find('input, select').prop('disabled', true);
        section.find('input, select').removeAttr('required');
    }
}

$(document).ready(function () {
    checkStockUpload();
    $('input[name="stock_upload"]').on('change', checkStockUpload);
});
</script>


<script>
function toggleGSTFields() {
    let billTypeText = $('#bill_type_id option:selected').text().toUpperCase();

    if (billTypeText.includes('NON')) {
        // ❌ NON-GST
        $('.gst-col').hide();

        // Reset GST values to 0
        $('input[name="cgst_rate[]"], input[name="sgst_rate[]"], input[name="igst_rate[]"]').val(0);
        $('input[name="cgst_amount[]"], input[name="sgst_amount[]"], input[name="igst_amount[]"]').val(0);
        $('input[name="taxable_amount[]"]').val(0);

        // Recalculate totals without GST
        $('#purchase_items_table tbody tr').each(function () {
            recalculateRow($(this));
        });

    } else {
        // ✅ GST
        $('.gst-col').show();
    }
}

$(document).ready(function () {
    toggleGSTFields();
    $('#bill_type_id').on('change', toggleGSTFields);

    // Re-init select2 for edit rows
    initProductSelect2();

    // Trigger GST visibility
    toggleGSTFields();

    // Recalculate all rows (edit mode)
    $('#purchase_items_table tbody tr').each(function () {
        recalculateRow($(this));
    });
});

</script>


<script>
    $(document).on('click', '.viewPurchase', function () {

        let purchaseId = $(this).data('id');

        console.log("Purchase ID:", purchaseId); // DEBUG

        $('#purchaseItemContent').html('Loading...');
        $('#viewPurchaseModal').modal('show');

        $.ajax({
            url: './ajax/ajax_view_purchase_items.php', // 👈 FIX PATH IF NEEDED
            type: 'GET',
            data: { vendor_purchase_id: purchaseId },
            success: function (res) {
                console.log("Response:", res); // DEBUG
                $('#purchaseItemContent').html(res);
            },
            error: function (xhr, status, error) {
                console.error("AJAX ERROR:", status, error);
                console.error("Response Text:", xhr.responseText);
                $('#purchaseItemContent').html(
                    '<p class="text-danger">AJAX Error – check console</p>'
                );
            }
        });
    });
</script>


</body>

</html>