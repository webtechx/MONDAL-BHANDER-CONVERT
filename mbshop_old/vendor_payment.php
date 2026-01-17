<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

if (isset($_POST['submit'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
        $tnx_date = mysqli_real_escape_string($conn, $_POST['tnx_date']);
        $tnx_amount = floatval($_POST['tnx_amount']);
        $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
        $tnx_remarks = mysqli_real_escape_string($conn, $_POST['tnx_remarks']);
        $tnx_file = "";

        // File upload handling
        if (!empty($_FILES['tnx_file']['name'])) {
            $original_file_name = $_FILES['tnx_file']['name'];
            $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception("Invalid file type. Only PDF, JPG, JPEG, PNG allowed.");
            }
            $unique_file_name = 'VENDOR_TNX-' . $vendor_id . '_' . $tnx_date . '_' . uniqid() . '.' . $file_extension;
            $target_dir = "./uploads/vendor_payment_file/";
            $target_file = $target_dir . $unique_file_name;

            // Create directory if not exists
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }

            if (!move_uploaded_file($_FILES["tnx_file"]["tmp_name"], $target_file)) {
                throw new Exception("Error uploading file. Please try again.");
            }
            $tnx_file = $unique_file_name;
        }

        // Insert payment
        $sql = "INSERT INTO vendor_payment (vendor_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks, tnx_file) 
                VALUES ('$vendor_id', '$tnx_date', '$tnx_amount', '$trans_mode_id', '$tnx_remarks', '$tnx_file')";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to insert payment: " . mysqli_error($conn));
        }

        // Update vendor_due
        $sql = "UPDATE vendor_due SET due_amount = due_amount - '$tnx_amount' WHERE vendor_id = '$vendor_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update vendor due: " . mysqli_error($conn));
        }   


        $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
        if (mysqli_num_rows($check_existing) == 0) {
            $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$tnx_date', '$tnx_amount')";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to insert daily sale report: " . mysqli_error($conn));
            }
        } else {
            $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + '$tnx_amount' WHERE report_date = '$tnx_date'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
            }
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: vendor_payment.php?msg=Payment added successfully");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: vendor_payment.php?msg=Error: " . $e->getMessage());
    }
    exit();
}

if (isset($_POST['update'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $vendor_payment_id = mysqli_real_escape_string($conn, $_POST['vendor_payment_id']);

        // Fetch old transaction details
        $query = mysqli_query($conn, "SELECT vendor_id, vendor_purchase_id, tnx_amount, tnx_file FROM vendor_payment WHERE vendor_payment_id = '$vendor_payment_id'");
        $row = mysqli_fetch_assoc($query);
        if (!$row) {
            throw new Exception("Payment record not found!");
        }

        $tnx_amount_old = $row['tnx_amount'];
        $vendor_id_old = $row['vendor_id'];
        $vendor_purchase_id = $row['vendor_purchase_id'];
        $old_tnx_file = $row['tnx_file'];

        // Get new input values
        $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
        $tnx_date = mysqli_real_escape_string($conn, $_POST['tnx_date']);
        $tnx_amount = floatval($_POST['tnx_amount']);
        $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
        $tnx_remarks = mysqli_real_escape_string($conn, $_POST['tnx_remarks']);


        $tnx_file = $old_tnx_file;
        // File upload handling
        if (!empty($_FILES['tnx_file']['name'])) {
            $original_file_name = $_FILES['tnx_file']['name'];
            $file_extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
            if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception("Invalid file type. Only PDF, JPG, JPEG, PNG allowed.");
            }
            $unique_file_name = 'VENDOR_TNX-' . $vendor_id . '_' . $tnx_date . '_' . uniqid() . '.' . $file_extension;
            $target_dir = "./uploads/vendor_payment_file/";
            $target_file = $target_dir . $unique_file_name;

            // If old file exists, delete it first
            if (!empty($old_tnx_file) && file_exists($target_dir . $old_tnx_file)) {
            unlink($target_dir . $old_tnx_file);
            }

            if (!move_uploaded_file($_FILES["tnx_file"]["tmp_name"], $target_file)) {
            throw new Exception("Error uploading file. Please try again.");
            }
            $tnx_file = $unique_file_name;
        }

        // Update payment record
        $sql = "UPDATE vendor_payment 
            SET vendor_id='$vendor_id', 
                tnx_date='$tnx_date', 
                tnx_amount='$tnx_amount', 
                trans_mode_id='$trans_mode_id', 
                tnx_remarks='$tnx_remarks',
                tnx_file='$tnx_file'
            WHERE vendor_payment_id='$vendor_payment_id'";

        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update payment: " . mysqli_error($conn));
        }

        // Revert old payment from vendor_due
        $sql = "UPDATE vendor_due SET due_amount = due_amount + '$tnx_amount_old' WHERE vendor_id = '$vendor_id_old'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to revert vendor due: " . mysqli_error($conn));
        }

        // Deduct new payment from vendor_due
        $sql = "UPDATE vendor_due SET due_amount = due_amount - '$tnx_amount' WHERE vendor_id = '$vendor_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update vendor due: " . mysqli_error($conn));
        }

        // Update daily_sale_report (adjust for the difference)
        $amount_diff = $tnx_amount - $tnx_amount_old; // New amount - old amount
        $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
        if (mysqli_num_rows($check_existing) == 0) {
            if ($amount_diff != 0) {
                $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$tnx_date', '$amount_diff')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert daily sale report: " . mysqli_error($conn));
                }
            }
        } else {
            $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments + '$amount_diff' WHERE report_date = '$tnx_date'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
            }
        }

        // Handle vendor_purchase updates
        if ($vendor_purchase_id) {
            // Revert old payment
            $sql = "UPDATE vendor_purchase 
                    SET paid_amount = paid_amount - '$tnx_amount_old'
                    WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to revert purchase payment: " . mysqli_error($conn));
            }

            // Apply new payment
            $sql = "UPDATE vendor_purchase 
                    SET paid_amount = paid_amount + '$tnx_amount'
                    WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update purchase payment: " . mysqli_error($conn));
            }

            // Update due_amount and status
            $sql = "UPDATE vendor_purchase 
                    SET due_amount = bill_amount - paid_amount,
                        status = CASE WHEN due_amount = 0 THEN 'FULL PAID' ELSE 'DUE' END
                    WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update purchase status: " . mysqli_error($conn));
            }
        }

        mysqli_commit($conn); // Commit transaction


        if($_REQUEST['redirect'] == 'vendor_payment_report')
        { 
            $search_from_date = mysqli_real_escape_string($conn, $_REQUEST['search_from_date']);
            $search_to_date = mysqli_real_escape_string($conn, $_REQUEST['search_to_date']);
            $search_vendor_id = mysqli_real_escape_string($conn, $_REQUEST['search_vendor_id']);
            header("Location: vendor_payment_report.php?from_date=$search_from_date&to_date=$search_to_date&vendor_id=$search_vendor_id&search=&msg=Successfully Updated");
        } 
        else 
        {
            header("Location: vendor_payment.php?msg=Successfully Updated");
        }

    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: vendor_payment.php?msg=Error: " . $e->getMessage());
    }
    exit();
}

if (isset($_POST['delete'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $vendor_payment_id = mysqli_real_escape_string($conn, $_POST['vendor_payment_id']);
        $target_dir = "./uploads/vendor_payment_file/";

        // Fetch transaction details
        $query = mysqli_query($conn, "SELECT tnx_date, vendor_id, vendor_purchase_id, tnx_amount, tnx_file FROM vendor_payment WHERE vendor_payment_id = '$vendor_payment_id'");
        $result = mysqli_fetch_assoc(result: $query);
        if (!$result) {
            throw new Exception("Record not found");
        }

        $vendor_id = $result['vendor_id'];
        $vendor_purchase_id = $result['vendor_purchase_id'];
        $tnx_amount = $result['tnx_amount'];
        $file_name = $result['tnx_file'];
        $tnx_date = $result['tnx_date'];

        // Delete payment file if exists
        if (!empty($file_name) && file_exists($target_dir . $file_name)) {
            unlink($target_dir . $file_name);
        }

        // Delete payment record
        $sql = "DELETE FROM vendor_payment WHERE vendor_payment_id = '$vendor_payment_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to delete payment: " . mysqli_error($conn));
        }

        // Revert vendor_due
        $sql = "UPDATE vendor_due 
                SET due_amount = due_amount + '$tnx_amount' 
                WHERE vendor_id = '$vendor_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to revert vendor due: " . mysqli_error($conn));
        }

        $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$tnx_date'");
        if (mysqli_num_rows($check_existing) > 0) {
            $sql = "UPDATE daily_sale_report SET total_vendor_payments = total_vendor_payments - '$tnx_amount' WHERE report_date = '$tnx_date'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
            }
        }

        // Revert vendor_purchase
        if ($vendor_purchase_id) {
            $sql = "UPDATE vendor_purchase 
                    SET paid_amount = paid_amount - '$tnx_amount',
                        due_amount = bill_amount - paid_amount,
                        status = CASE WHEN due_amount = 0 THEN 'FULL PAID' ELSE 'DUE' END
                    WHERE vendor_purchase_id = '$vendor_purchase_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to revert purchase: " . mysqli_error($conn));
            }
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: vendor_payment.php?msg=Successfully deleted");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: vendor_payment.php?msg=Error: " . $e->getMessage());
    }
    exit();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Vendor Payment</title>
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
</head>

<body class="fixed-navbar">

    <?php
    if (isset($_REQUEST['xedit'])) {
        $vendor_payment_id = $_REQUEST['vendor_payment_id'];

        // Fetch the record to edit
        $qre = mysqli_query($conn, "SELECT * FROM vendor_payment WHERE vendor_payment_id = $vendor_payment_id");
        if ($fetch = mysqli_fetch_array($qre)) {
            $vendor_payment_id = $fetch['vendor_payment_id'];
            $vendor_id = $fetch['vendor_id'];
            $tnx_date = $fetch['tnx_date'];
            $tnx_amount = $fetch['tnx_amount'];
            $trans_mode_id = $fetch['trans_mode_id'];
            $tnx_remarks = $fetch['tnx_remarks'];
            $tnx_file = $fetch['tnx_file'];
        }
    }
    ?>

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
                                <div class="ibox-title">Vendor Payment Entry</div>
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
                                    ?>
                                        <form action="" method="post" enctype="multipart/form-data">
                                         
                                        <input type="hidden" name="vendor_payment_id" placeholder="Vendor Payment ID" class="form-control" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_payment_id; }?>" >
                                        <!-- SELECT `vendor_payment_id`, `vendor_id`, `tnx_date`, `tnx_amount`, `trans_mode_id`, `tnx_remarks`, `tnx_file` FROM `vendor_payment` WHERE 1 -->
                                            <div class="row">
                                                <div class="col-lg-2 form-group" >
                                                    <label><b>Tnx Date </b><span class="text-danger">*</span></label>
                                                    <input class="form-control" type="date" name="tnx_date"  placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $tnx_date; }?>" required>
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
                                               
                                                <div class="col-sm-4 form-group">
                                                    <label><b>Remarks</b></label>
                                                    <input class="form-control" type="text" name="tnx_remarks" onkeyup="convert_data_to_upper(this);" placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $tnx_remarks; }?>"  >
                                                </div>
                                                <div class="col-sm-3 form-group  ">
                                                    <label><b>Transaction File</b></label>
                                                    <input type="file" class="form-control tnx_file" name="tnx_file">
                                                    <?php if (isset($_REQUEST['xedit']) && !empty($tnx_file)) { ?>
                                                        <a href="./uploads/vendor_payment_file/<?= $tnx_file; ?>" target="_blank">View File</a>
                                                    <?php } ?>
                                                </div>
                                                <div class="col-sm-2 form-group">
                                                    <label><b>Due Amount </b> </label>
                                                    <input class="form-control" type="text" name="due_amount" id="due_amount"  value=""  readonly>
                                                </div>
                                                <div class="col-sm-2 form-group">
                                                    <label><b>Tnx Amount </b><span class="text-danger">*</span></label>
                                                    <input class="form-control" type="text" name="tnx_amount"  placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $tnx_amount; }?>" onkeyup="check_decimal(this);" required>
                                                </div>
                                                <div class="col-lg-2 form-group" >
                                                    <label><b>Tnx Mode </b><span class="text-danger">*</span></label>
                                                    <select class="form-control" name="trans_mode_id" id="trans_mode_id" required >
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

                                                <div class="col-sm-1 form-group">
                                                    <label>&nbsp;</label>
                                                    <div>
                                                        <?php if(isset($_REQUEST['xedit']))
                                                        {
                                                        ?>
                                                            <button class="btn btn-warning" name="update" type="submit">Update</button>
                                                        <?php
                                                        }
                                                        else
                                                        {
                                                        ?>
                                                            <button class="btn btn-success" name="submit" type="submit">Submit</button>
                                                        <?php
                                                        }
                                                        ?>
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
                  

                    <div class="col-lg-12 ">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Today's Vendor Payment Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search Purchase Records...">
                                    </div>
                                </div>
                            <table class="table" style="border: 1px solid gray;">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th style="border-right: 1px solid #fff;" class="text-center">Date</th>
                                            <th style="border-right: 1px solid #fff;">Vendor</th>
                                            <th style="border-right: 1px solid #fff;" class="text-right">Amount</th>
                                            <th style="border-right: 1px solid #fff;" class="text-center">Mode</th>
                                            <th style="border-right: 1px solid #fff;">Remarks</th>
                                            <th>File</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="paymentRecordTable">
                                        <?php
                                            // Query to fetch vendor payments for the current date
                                            $query = "SELECT vp.*, vm.vendor_name, tm.mode_name 
                                            FROM vendor_payment vp 
                                            JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                                            JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                                            WHERE vp.tnx_date = CURDATE() ORDER BY vp.vendor_payment_id DESC
                                         ";
                                            $payments = mysqli_query($conn, $query);

                                            while ($payment = mysqli_fetch_array($payments)) {
                                                $transaction_id = $payment['transaction_id'];
                                            ?>
                                            <tr>
                                                <td style="border-right: 1px solid gray;" class="text-center"><?php echo date('d/m/Y', strtotime($payment['tnx_date'])); ?></td>
                                                <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?php echo htmlspecialchars($payment['vendor_name']); ?></td>
                                                <td style="border-right: 1px solid gray;" class="text-right"><?php echo htmlspecialchars($payment['tnx_amount']); ?></td>
                                                <td style="border-right: 1px solid gray;" class="text-center"><?php echo htmlspecialchars($payment['mode_name']); ?></td>
                                                <td style="border-right: 1px solid gray;"><?php echo htmlspecialchars($payment['tnx_remarks']); ?></td>
                                                <td>
                                                    <?php if (!empty($payment['tnx_file'])) { ?>
                                                        <a href='./uploads/vendor_payment_file/<?php echo htmlspecialchars($payment['tnx_file']); ?>' download>
                                                            <img src='dashboard-source/assets/img/download.png' alt='Download' style='width:25px;'>
                                                        </a>
                                                    <?php } ?>
                                                </td>
                                                <td style="border-right: 1px solid gray;" class='text-center'>
                                                    <?php 
                                                    if($transaction_id==0)
                                                    {?>
                                                    <a href='vendor_payment?xedit=1&vendor_payment_id=<?php echo htmlspecialchars($payment['vendor_payment_id']); ?>'>
                                                        <img src='dashboard-source/assets/img/pencil.png' alt='Edit' style='width:25px;'>
                                                    </a>
                                                    <form method='post' style='display:inline;' onsubmit='return confirm("Are you sure to delete?")'>
                                                        <input type='hidden' name='vendor_payment_id' value='<?php echo htmlspecialchars($payment['vendor_payment_id']); ?>'>
                                                        <button style='border:none; background:transparent;' type='submit' name='delete' title='Delete'>
                                                            <img src='dashboard-source/assets/img/delete.png' alt='Delete' style='width:25px;'>
                                                        </button>
                                                    </form>
                                                    <?php
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                            <?php
                                            }
                                            ?>

                                    </tbody>
                                </table>

                            </div>
                        </div>
                    </div>



                   
                </div>
 

            </div>
<!--=========== End Party Details===============================-->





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
                            <input type="text" class="form-control" id="vendor_name" name="vendor_name"  onkeyup="convert_data_to_upper(this);" required>
                        </div>
                        <div class="form-group">
                            <label for="vendor_phone"><b>Vendor Phone</b></label>
                            <input type="tel" class="form-control" id="vendor_phone" name="vendor_phone"  onkeyup="check_numeric(this);">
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript"></script>
    <!-- CORE SCRIPTS-->
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js" type="text/javascript"></script>
 

    <script>
    $(document).ready(function() {
        // When vendor selection changes
        $('#vendor_id').select2({
            placeholder: "Select Vendor Name",
            allowClear: true,
            width: '100%'
        });
        $("#searchInput").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $("#paymentRecordTable tr").filter(function () {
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
                $('#due_amount').val('Loading...');
                
                $.ajax({
                    url: 'check_vendor_due.php',
                    type: 'POST',
                    data: {vendor_id: vendorId},
                    dataType: 'json',
                    success: function(response) {
                        if(response.success) {
                            if(response.outstanding_update != 1) {
                                $('#modal_vendor_id').val(vendorId);
                                $('#outstanding_amount').val(response.due_amount || '0.00');
                                $('#outstandingModal').modal('show');
                            } else {
                                fetchDueAmount(vendorId);
                            }
                        } else {
                            console.log('Error checking vendor due: ' + response.message);
                            $('#due_amount').val('Error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error checking vendor due: ' + error);
                        $('#due_amount').val('Error');
                    }
                });
            } else {
                $('#due_amount').val('');
                $('#modal_vendor_id').val('');
                $('#outstanding_amount').val('');
            }
        });

        // Function to fetch due amount
        function fetchDueAmount(vendorId) {
            $.ajax({
                url: 'get_vendor_due_amount.php',
                type: 'POST',
                data: {vendor_id: vendorId},
                success: function(response) {
                    if(isNaN(response) || response === '') {
                        $('#due_amount').val('Error');
                    } else {
                        $('#due_amount').val(parseFloat(response).toFixed(2));
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Error fetching due amount: ' + error);
                    $('#due_amount').val('Error fetching amount');
                }
            });
        }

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
                        fetchDueAmount(vendorId);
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
                            $('#due_amount').val('');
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
    </script>



</body>

</html>