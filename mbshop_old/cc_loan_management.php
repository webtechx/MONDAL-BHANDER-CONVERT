<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Handle Insert Operation
if (isset($_POST['submit'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $transaction_date = mysqli_real_escape_string($conn, $_POST['transaction_date']);
        $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $transaction_type = mysqli_real_escape_string($conn, $_POST['transaction_type']);
        $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
        $cheque_no = mysqli_real_escape_string($conn, $_POST['cheque_no']);
        $amount = floatval($_POST['amount']);
        $status = (!empty($cheque_no) && $cheque_no != '0') ? 0 : 1; // 0 for pending cheque, 1 for approved

        // Insert into cc_loan_management
        $sql = "INSERT INTO cc_loan_management (`transaction_date`, `vendor_id`, `description`, `transaction_type`, `trans_mode_id`, `cheque_no`, `amount`, `status`)
                VALUES ('$transaction_date', '$vendor_id', '$description', '$transaction_type', '$trans_mode_id', '$cheque_no', '$amount', '$status')";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to insert transaction: " . mysqli_error($conn));
        }

        $transaction_id = mysqli_insert_id($conn);

        if (!empty($vendor_id)) {
            // Prepare remarks for vendor_payment
            $tnx_remarks = $description;
            if (!empty($cheque_no)) {
                $tnx_remarks = "Cheque No. : " . $cheque_no . " / " . $description;
            }

            // Insert into vendor_payment
            $sql = "INSERT INTO vendor_payment (vendor_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks, transaction_id) 
                    VALUES ('$vendor_id', '$transaction_date', '$amount', '$trans_mode_id', '$tnx_remarks', '$transaction_id')";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to insert vendor payment: " . mysqli_error($conn));
            }

            // Update vendor_due
            $sql = "UPDATE vendor_due SET due_amount = due_amount - '$amount' WHERE vendor_id = '$vendor_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update vendor due: " . mysqli_error($conn));
            }

            // Update daily_sale_report
            $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$transaction_date'");
            if (mysqli_num_rows($check_existing) == 0) {
                $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$transaction_date', '$amount')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert daily sale report: " . mysqli_error($conn));
                }
            } else {
                $sql = "UPDATE daily_sale_report 
                        SET total_vendor_payments = total_vendor_payments + '$amount' 
                        WHERE report_date = '$transaction_date'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
                }
            }
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: cc_loan_management.php?msg=New record submitted successfully");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: cc_loan_management.php?msg=Error: " . $e->getMessage());
    }
    exit();
}

// Handle Update Operation
if (isset($_POST['update'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $transaction_id = mysqli_real_escape_string($conn, trim($_POST['transaction_id']));
        $transaction_date = mysqli_real_escape_string($conn, $_POST['transaction_date']);
        $vendor_id = mysqli_real_escape_string($conn, $_POST['vendor_id']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $transaction_type = mysqli_real_escape_string($conn, $_POST['transaction_type']);
        $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
        $cheque_no = mysqli_real_escape_string($conn, $_POST['cheque_no']);
        $amount = floatval($_POST['amount']);
        $status = (!empty($cheque_no) && $cheque_no != '0') ? 0 : 1; // 0 for pending cheque, 1 for approved

        // Fetch old transaction details
        $query = mysqli_query($conn, "SELECT vendor_id, amount, transaction_date FROM cc_loan_management WHERE transaction_id = '$transaction_id'");
        $row = mysqli_fetch_assoc($query);
        if (!$row) {
            throw new Exception("Transaction record not found!");
        }

        $old_vendor_id = $row['vendor_id'];
        $old_amount = $row['amount'];
        $old_transaction_date = $row['transaction_date'];

        // Update cc_loan_management
        $sql = "UPDATE cc_loan_management SET 
                transaction_date='$transaction_date',
                vendor_id='$vendor_id',
                description='$description',
                transaction_type='$transaction_type',
                trans_mode_id='$trans_mode_id',
                cheque_no='$cheque_no',
                amount='$amount',
                status='$status'
                WHERE transaction_id='$transaction_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to update transaction: " . mysqli_error($conn));
        }

        if (!empty($vendor_id)) {
            // Prepare remarks for vendor_payment
            $tnx_remarks = $description;
            if (!empty($cheque_no)) {
                $tnx_remarks = "Cheque No. : " . $cheque_no . " / " . $description;
            }

            // Check if vendor_payment exists for this transaction
            $vp_query = mysqli_query($conn, "SELECT vendor_payment_id FROM vendor_payment WHERE transaction_id = '$transaction_id'");
            if (mysqli_num_rows($vp_query) > 0) {
                // Update vendor_payment
                $sql = "UPDATE vendor_payment SET 
                        vendor_id='$vendor_id',
                        tnx_date='$transaction_date',
                        tnx_amount='$amount',
                        trans_mode_id='$trans_mode_id',
                        tnx_remarks='$tnx_remarks'
                        WHERE transaction_id='$transaction_id'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to update vendor payment: " . mysqli_error($conn));
                }
            } else {
                // Insert new vendor_payment
                $sql = "INSERT INTO vendor_payment (vendor_id, tnx_date, tnx_amount, trans_mode_id, tnx_remarks, transaction_id) 
                        VALUES ('$vendor_id', '$transaction_date', '$amount', '$trans_mode_id', '$tnx_remarks', '$transaction_id')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert vendor payment: " . mysqli_error($conn));
                }
            }

            // Revert old vendor_due
            if (!empty($old_vendor_id)) {
                $sql = "UPDATE vendor_due SET due_amount = due_amount + '$old_amount' WHERE vendor_id = '$old_vendor_id'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to revert vendor due: " . mysqli_error($conn));
                }
            }

            // Deduct new amount from vendor_due
            $sql = "UPDATE vendor_due SET due_amount = due_amount - '$amount' WHERE vendor_id = '$vendor_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to update vendor due: " . mysqli_error($conn));
            }

            // Adjust daily_sale_report for old transaction date
            if ($old_transaction_date != $transaction_date || $old_amount != $amount) {
                $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$old_transaction_date'");
                if (mysqli_num_rows($check_existing) > 0) {
                    $sql = "UPDATE daily_sale_report 
                            SET total_vendor_payments = total_vendor_payments - '$old_amount' 
                            WHERE report_date = '$old_transaction_date'";
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to revert daily sale report: " . mysqli_error($conn));
                    }
                }
            }

            // Update daily_sale_report for new transaction date
            $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$transaction_date'");
            if (mysqli_num_rows($check_existing) == 0) {
                $sql = "INSERT INTO daily_sale_report (report_date, total_vendor_payments) VALUES ('$transaction_date', '$amount')";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to insert daily sale report: " . mysqli_error($conn));
                }
            } else {
                $sql = "UPDATE daily_sale_report 
                        SET total_vendor_payments = total_vendor_payments + '$amount' 
                        WHERE report_date = '$transaction_date'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to update daily sale report: " . mysqli_error($conn));
                }
            }
        } else {
            // If vendor_id is empty, remove vendor_payment and revert vendor_due
            $vp_query = mysqli_query($conn, "SELECT vendor_id, tnx_amount FROM vendor_payment WHERE transaction_id = '$transaction_id'");
            if (mysqli_num_rows($vp_query) > 0) {
                $vp_row = mysqli_fetch_assoc($vp_query);
                $vp_vendor_id = $vp_row['vendor_id'];
                $vp_amount = $vp_row['tnx_amount'];

                // Revert vendor_due
                $sql = "UPDATE vendor_due SET due_amount = due_amount + '$vp_amount' WHERE vendor_id = '$vp_vendor_id'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to revert vendor due: " . mysqli_error($conn));
                }

                // Delete vendor_payment
                $sql = "DELETE FROM vendor_payment WHERE transaction_id = '$transaction_id'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to delete vendor payment: " . mysqli_error($conn));
                }

                // Revert daily_sale_report
                $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$old_transaction_date'");
                if (mysqli_num_rows($check_existing) > 0) {
                    $sql = "UPDATE daily_sale_report 
                            SET total_vendor_payments = total_vendor_payments - '$vp_amount' 
                            WHERE report_date = '$old_transaction_date'";
                    if (!mysqli_query($conn, $sql)) {
                        throw new Exception("Failed to revert daily sale report: " . mysqli_error($conn));
                    }
                }
            }
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: cc_loan_management.php?msg=Successfully updated");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: cc_loan_management.php?msg=Error: " . $e->getMessage());
    }
    exit();
}

// Handle Delete Operation
if (isset($_POST['delete'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id']);

        // Fetch transaction details
        $query = mysqli_query($conn, "SELECT vendor_id, amount, transaction_date FROM cc_loan_management WHERE transaction_id = '$transaction_id'");
        $result = mysqli_fetch_assoc($query);
        if (!$result) {
            throw new Exception("Transaction record not found");
        }

        $vendor_id = $result['vendor_id'];
        $amount = $result['amount'];
        $transaction_date = $result['transaction_date'];

        // Fetch vendor_payment details
        $vp_query = mysqli_query($conn, "SELECT vendor_id, tnx_amount, tnx_date FROM vendor_payment WHERE transaction_id = '$transaction_id'");
        $vp_result = mysqli_fetch_assoc($vp_query);

        // Delete from cc_loan_management
        $sql = "DELETE FROM cc_loan_management WHERE transaction_id = '$transaction_id'";
        if (!mysqli_query($conn, $sql)) {
            throw new Exception("Failed to delete transaction: " . mysqli_error($conn));
        }

        if ($vp_result) {
            $vp_vendor_id = $vp_result['vendor_id'];
            $vp_amount = $vp_result['tnx_amount'];
            $vp_tnx_date = $vp_result['tnx_date'];

            // Delete vendor_payment
            $sql = "DELETE FROM vendor_payment WHERE transaction_id = '$transaction_id'";
            if (!mysqli_query($conn, $sql)) {
                throw new Exception("Failed to delete vendor payment: " . mysqli_error($conn));
            }

            // Revert vendor_due
            if (!empty($vp_vendor_id)) {
                $sql = "UPDATE vendor_due 
                        SET due_amount = due_amount + '$vp_amount' 
                        WHERE vendor_id = '$vp_vendor_id'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to revert vendor due: " . mysqli_error($conn));
                }
            }

            // Revert daily_sale_report
            $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$vp_tnx_date'");
            if (mysqli_num_rows($check_existing) > 0) {
                $sql = "UPDATE daily_sale_report 
                        SET total_vendor_payments = total_vendor_payments - '$vp_amount' 
                        WHERE report_date = '$vp_tnx_date'";
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Failed to revert daily sale report: " . mysqli_error($conn));
                }
            }
        }

        mysqli_commit($conn); // Commit transaction
        header("Location: cc_loan_management.php?msg=Successfully deleted");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: cc_loan_management.php?msg=Error: " . $e->getMessage());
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
    <title>Loan Account</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />

    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .summary-box {
            background: linear-gradient(135deg, #3498db, #2ecc71);
            color: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            height: 100%;
        }
        .summary-box h5 {
            margin: 0;
            font-size: 14px;
            font-weight: 500;
        }
        .summary-box .amount {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .chart-container {
            width: 200px;
            height: 200px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 10px;
        }
        .ibox-body {
            padding: 15px;
        }
        .btn {
            padding: 6px 12px;
        }
        .card-flip-container {
            perspective: 1000px;
            height: 150px; /* Adjust as needed */
        }

        .card-flip {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.6s;
            transform-style: preserve-3d;
        }

        .card-flip-container:hover .card-flip {
            transform: rotateY(180deg);
        }

        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .card-back {
            transform: rotateY(180deg);
        }

        .summary-box {
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .balance-item {
            text-align: center;
            /* margin: 5px 0;  */
        }

        .balance-item h5 {
            /* margin: 0 0 5px 0; */
            color: #333;
            font-size: 14px;
            color:rgb(255, 255, 255);
        }

        .balance-item .amount {
            font-size: 14px;
            font-weight: bold;
            color:rgb(255, 255, 255);
        }

        .chart-container {
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #financialChart {
            max-width: 100%;
            max-height: 100%;
        }
        tr:nth-child(even) {
            background-color: #237ABD1E;
        }
        th, td {
            font-size: 13px;
        }
         .table td, .table th {
            padding: 10px;
            padding-left: 5px;
        }
    </style>
</head>

<body class="fixed-navbar">
    <?php 
    if (isset($_REQUEST['xedit'])) {
        $transaction_id = $_REQUEST['transaction_id'];
        $qre = mysqli_query($conn, "SELECT * FROM cc_loan_management WHERE transaction_id=$transaction_id");
        if ($fetch = mysqli_fetch_array($qre)) {
            $transaction_id = $fetch['transaction_id'];
            $vendor_id = $fetch['vendor_id'];
            $transaction_date = $fetch['transaction_date'];
            $cheque_no = $fetch['cheque_no'];
            $description = $fetch['description'];
            $transaction_type = $fetch['transaction_type'];
            $amount = $fetch['amount'];
            $trans_mode_id = $fetch['trans_mode_id'];
        }
    }
    ?>
    <div class="page-wrapper">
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
                <ul class="nav navbar-toolbar">
                    <li>
                        <a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a>
                    </li>
                    <li class="header-name">
                        <h5><b>BOB Loan Account - 3747</b></h5>
                    </li>
                </ul>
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
            </div>
        </header>
        <?php include 'dashboard_header.php'; ?>

        <div class="content-wrapper">
            <div class="page-content fade-in-up pt-0 pb-0">
                <div class="row">
                    <div class="col-md-9 p-1">
                        <div class="ibox">
                            <div class="ibox-body">
                                <?php
                                if (isset($_GET["msg"])) {
                                    $msg = $_GET["msg"];
                                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <strong>'. $msg . '</strong>
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </div>';
                                }
                              
                                ?>

                                <form action="" method="post" enctype="multipart/form-data" >
                                    <input type="hidden" name="transaction_id" value="<?php if (isset($_REQUEST['xedit'])) { echo $transaction_id; } ?>">
                                    <div class="row align-items-center">
                                        <!-- Form Inputs -->
                                        <div class="col-sm-12 ">
                                            <div class="row">
                                                <div style="width:20%;" class="pl-2 form-group">
                                                    <label><b>Transaction Date <span class="text-danger">*</span></b></label>
                                                    <input class="form-control" type="date" name="transaction_date" value="<?php if (isset($_REQUEST['xedit'])) { echo $transaction_date;} ?>" required>
                                                </div>
                                     

                                                <div style="width:30%;" class="pl-2 form-group">
                                                    <label><b>Vendor <span class="text-danger">*</span></b></label>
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



                                                <div style="width:50%;" class="pl-2 form-group">
                                                <label><b>Description <span class="text-danger">*</span></b></label>
                                                <input class="form-control" type="text" name="description" list="descriptionList" placeholder="Enter description" value="<?php if (isset($_REQUEST['xedit'])) { echo $description; } ?>" onkeyup="convert_data_to_upper(this);" required>
                                                <datalist id="descriptionList">
                                                    <?php
                                                    // Assuming $connection is your MySQLi connection
                                                    $query = "SELECT `description` FROM `cc_loan_description` WHERE 1=1
                                                  
                                                    ";
                                                    $result = mysqli_query($conn, $query);
                                                    if ($result) {
                                                        while ($row = mysqli_fetch_assoc($result)) {
                                                            echo "<option value='" . htmlspecialchars($row['description']) . "'>";
                                                        }
                                                    } else {
                                                        echo "<option value='ERROR LOADING DESCRIPTIONS'>";
                                                    }
                                                    ?>
                                                </datalist>
                                            </div>
                                            <!-- TNX Type Dropdown -->
                                            <div style="width:20%;" class="pl-2 form-group">
                                                <label><b>TNX Type <span class="text-danger">*</span></b></label>
                                                <select class="form-control" name="transaction_type" id="transaction_type" required>
                                                    <option value="">Select Type</option>
                                                    <option value="Debit" <?php if (isset($_REQUEST['xedit']) && $transaction_type == 'Debit') { echo "selected"; } ?>>Debit</option>
                                                    <option value="Credit" <?php if (isset($_REQUEST['xedit']) && $transaction_type == 'Credit') { echo "selected"; } ?>>Credit</option>
                                                </select>
                                            </div>


                                           <!-- TNX Mode Dropdown -->
                                            <div style="width:15%;" class="pl-2 form-group">
                                                <label><b>Tnx Mode <span class="text-danger">*</span></b></label>
                                                <?php
                                                // Fetch all transaction modes
                                                $sql_2 = mysqli_query($conn, "SELECT * FROM transaction_modes ORDER BY mode_name");
                                                $modes = [];
                                                while ($fetch_2 = mysqli_fetch_array($sql_2)) {
                                                    $modes[$fetch_2['mode_name']] = $fetch_2['trans_mode_id'];
                                                }

                                                // Determine current values for edit mode
                                                $current_transaction_type = isset($_REQUEST['xedit']) && isset($transaction_type) ? $transaction_type : '';
                                                $current_trans_mode_id = isset($_REQUEST['xedit']) && isset($trans_mode_id) ? $trans_mode_id : '';

                                                if ($current_transaction_type === 'Debit') {
                                                    // Debit: Dropdown with Cheque and Bank Charges
                                                    ?>
                                                    <select class="form-control" name="trans_mode_id" id="trans_mode_id" required>
                                                        <option value="">Choose</option>
                                                        <?php
                                                        foreach (['Cheque', 'Bank Charges'] as $mode_name) {
                                                            if (isset($modes[$mode_name])) {
                                                                ?>
                                                                <option value="<?php echo htmlspecialchars($modes[$mode_name]); ?>" 
                                                                        <?php echo $current_trans_mode_id == $modes[$mode_name] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($mode_name); ?>
                                                                </option>
                                                                <?php
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                    <?php
                                                } else if ($current_transaction_type === 'Credit') {
                                                    // Credit: Dropdown with Google Pay and Cash
                                                    ?>
                                                    <select class="form-control" name="trans_mode_id" id="trans_mode_id" required>
                                                        <option value="">Choose</option>
                                                        <?php
                                                        foreach (['Google Pay', 'Cash'] as $mode_name) {
                                                            if (isset($modes[$mode_name])) {
                                                                ?>
                                                                <option value="<?php echo htmlspecialchars($modes[$mode_name]); ?>" 
                                                                        <?php echo $current_trans_mode_id == $modes[$mode_name] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($mode_name); ?>
                                                                </option>
                                                                <?php
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                    <?php
                                                } else {
                                                    // No selection: Disabled dropdown
                                                    ?>
                                                    <select class="form-control" name="trans_mode_id" id="trans_mode_id" disabled required>
                                                        <option value="">Choose</option>
                                                    </select>
                                                    <?php
                                                }
                                                ?>
                                            </div>

                                             <!-- Cheque No. Input -->
                                            <div style="width:30%;" class="pl-2 form-group">
                                                <label><b>Cheque No. <span id="cheque_no_required" class="text-danger" style="display: none;">*</span></b></label>
                                                <input class="form-control" type="text" name="cheque_no" id="cheque_no" placeholder="Enter No." 
                                                    value="<?php if (isset($_REQUEST['xedit'])) { echo htmlspecialchars($cheque_no); } ?>" 
                                                    <?php if (!isset($_REQUEST['xedit']) || (isset($_REQUEST['xedit']) && isset($trans_mode_id) && strval($trans_mode_id) !== strval($modes['Cheque'] ?? ''))) { echo 'readonly'; } ?> 
                                                    <?php if (isset($_REQUEST['xedit']) && isset($trans_mode_id) && strval($trans_mode_id) === strval($modes['Cheque'] ?? '')) { echo 'required'; } ?>>
                                            </div>
                                            <div class="col-sm-3 pl-2 form-group">
                                                <label><b>Amount <span class="text-danger">*</span></b></label>
                                                <input class="form-control" type="text" name="amount" placeholder="Amount" value="<?php if (isset($_REQUEST['xedit'])) { echo $amount; } ?>" onkeyup="check_decimal(this); validateAmountOnKeyUp(this);" required>
                                            </div>
                                            <div class="form-group" style="width: 6%; padding-left: 5px;">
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
                                        
                                    </div>

                                       
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                    <div class="col-md-3 p-1">
                        <div class="ibox">
                            <div class="ibox-body">
                            <?php
                                // Get credit limit (max allowed balance)
                                $loan_query = mysqli_query($conn, "SELECT loan_amount_issue FROM cc_loan_limit ORDER BY id DESC LIMIT 1");
                                $credit_limit = 0;
                                if (mysqli_num_rows($loan_query) > 0) {
                                    $loan_data = mysqli_fetch_assoc($loan_query);
                                    $credit_limit = $loan_data['loan_amount_issue'];
                                }

                                // Calculate total debit transactions (purchases/charges)
                                $debits_query = mysqli_query($conn, "SELECT SUM(amount) as total_debits 
                                                                FROM cc_loan_management 
                                                                WHERE transaction_type = 'Debit' AND status != 2");
                                $total_debits = 0;
                                if (mysqli_num_rows($debits_query) > 0) {
                                    $debit_data = mysqli_fetch_assoc($debits_query);
                                    $total_debits = $debit_data['total_debits'] ?? 0;
                                }

                                // Calculate total credit transactions (payments)
                                $credits_query = mysqli_query($conn, "SELECT SUM(amount) as total_credits 
                                                                FROM cc_loan_management 
                                                                WHERE transaction_type = 'Credit'");
                                $total_credits = 0;
                                if (mysqli_num_rows($credits_query) > 0) {
                                    $credit_data = mysqli_fetch_assoc($credits_query);
                                    $total_credits = $credit_data['total_credits'] ?? 0;
                                }

                                // Calculate values for credit card system
                                $current_outstanding = $total_debits - $total_credits;  // Current balance owed
                                $current_available_balance = $credit_limit - $current_outstanding;  // Remaining credit available

                                // Ensure values make sense for a credit card
                                $current_outstanding = max(0, $current_outstanding);  // Can't have negative balance owed
                                $current_available_balance = max(0, $current_available_balance);  // Can't have negative available credit

                                
                                ?>

                               
                                <div class="row align-items-center">
                                    <div class="col-sm-12 p-0">
                                        <div class="card-flip-container">
                                            <div class="card-flip">
                                                <!-- Front of the card (Balance Info) -->
                                                <div class="card-front">
                                                    <div class="summary-box">
                                                        
                                                        <div class="balance-item ">
                                                            <h5>Credit Limit</h5>
                                                            <div class="amount"><?php echo number_format($credit_limit, 2, '.', ''); ?></div>

                                                        </div>
                                                        <div class="balance-item ">
                                                            <h5>Available Balance</h5>
                                                            <div class="amount"><?php echo number_format($current_available_balance, 2, '.', ''); ?></div>

                                                        </div>
                                                        <div class="balance-item">
                                                            <h5>Outstanding Amount</h5>
                                                        
                                                            <div class="amount"><?php echo number_format($current_outstanding, 2, '.', ''); ?></div>

                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Back of the card (Chart) -->
                                                <div class="card-back">
                                                    <div class="chart-container">
                                                        <canvas id="financialChart"></canvas>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

               
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="page-content fade-in-up pt-0">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                
                    <div class="bg-red-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold">
                                    <?php 
                                        $total_cheque_payment_sql = mysqli_query($conn,"SELECT SUM(clm.amount) as total_cheque_payment FROM cc_loan_management clm 
                                                LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id 
                                                WHERE tm.mode_name ='Cheque' AND clm.transaction_type ='Debit' ;");
                                        if($row = mysqli_fetch_array($total_cheque_payment_sql))
                                        {
                                            echo number_format($row['total_cheque_payment'], 2); 
                                        }
                                    ?>
                                </h2>
                                <div class="text-sm">Total Cheque Payment</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-yellow-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold">
                                    <?php 
                                        $total_bank_charges_sql = mysqli_query($conn,"SELECT SUM(clm.amount) as total_bank_charges FROM cc_loan_management clm 
                                                LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id 
                                                WHERE tm.mode_name ='Bank Charges' AND clm.transaction_type ='Debit' ;");
                                        if($row = mysqli_fetch_array($total_bank_charges_sql))
                                        {
                                            echo number_format($row['total_bank_charges'], 2); 
                                        }
                                    ?>
                                </h2>
                                <div class="text-sm">Total Bank Charges</div>
                            </div>
                        </div>
                    </div>
                        <div class="bg-green-700 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold">
                                    <?php 
                                        $total_cash_deposite_sql = mysqli_query($conn,"SELECT SUM(clm.amount) as total_cash_deposite FROM cc_loan_management clm 
                                                LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id 
                                                WHERE tm.mode_name ='Cash' AND clm.transaction_type ='Credit' ;");
                                        if($row = mysqli_fetch_array($total_cash_deposite_sql))
                                        {
                                            echo number_format($row['total_cash_deposite'], 2); 
                                        }
                                    ?>
                                </h2>
                                <div class="text-sm">Total Cash Deposite</div>
                            </div>
                        </div>
                    </div>
                        <div class="bg-green-300 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-bold">
                                    <?php 
                                        $total_google_pay_charges_sql = mysqli_query($conn,"SELECT SUM(clm.amount) as total_google_pay_charges FROM cc_loan_management clm 
                                                LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id 
                                                WHERE tm.mode_name ='Google Pay' AND clm.transaction_type ='Credit' ;");
                                        if($row = mysqli_fetch_array($total_google_pay_charges_sql))
                                        {
                                            echo number_format($row['total_google_pay_charges'], 2); 
                                        }
                                    ?>
                                </h2>
                                <div class="text-sm">Total Google Pay Deposite</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                


                <div class="row">
                    <div class="col-lg-12 p-1">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Loan Account Transactions</div>
                                    <a href="cc_loan_management_report.php" class="btn btn-primary">Report</a>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th style="border-right: 1px solid #fff;border-left: 1px solid #fff;">Tnx Date</th>
                                            <th style="border-right: 1px solid #fff;">Description</th>
                                            <th width="150" style="border-right: 1px solid #fff;" class="text-center pr-2">Mode</th>
                                            <th width="100" style="border-right: 1px solid #fff;" class="text-center pr-2">Cheque No</th>
                                            <th width="120" class="text-center pr-2" style="border-right: 1px solid #fff;border-left: 1px solid #fff;">Debit</th>
                                            <th width="120" class="text-center pr-2" style="border-right: 1px solid #fff;">Credit</th>
                                            <th class="text-center">Status</th>
                                            <th style="border-right: 1px solid #fff;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php          
                                        $total_debit_amount = 0;
                                        $total_credit_amount = 0;
                                        $sql1 = "SELECT clm.*, vm.vendor_name, tm.mode_name FROM cc_loan_management clm 
                                        LEFT JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id  
                                        LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id  
                                        ORDER BY transaction_date DESC, transaction_id DESC";
                                        //SELECT `trans_mode_id`, `mode_name` FROM `transaction_modes` WHERE 1
                                        $query1 = mysqli_query($conn, $sql1);
                                        while ($prd = mysqli_fetch_array($query1)) {
                                            $transaction_id = $prd['transaction_id'];
                                            $cheque_no = $prd['cheque_no'];
                                            $description = $prd['description'];
                                            $vendor_name = $prd['vendor_name'];
                                            $transaction_date=$prd['transaction_date'];
                                            $mode_name = $prd['mode_name'];
                                             

                                            if($prd['transaction_type']=='Debit' && $prd['status']!=2)
                                            {
                                                $total_debit_amount += $prd['amount'];
                                            }
                                            if($prd['transaction_type']=='Credit')
                                            {
                                                $total_credit_amount += $prd['amount'];
                                            }
                                            
                                    ?>
                                            <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?php echo date('d/m/Y', strtotime($transaction_date)); ?></td>
                                            <td style="border-right: 1px solid gray;"><b><?php 
                                                if (!empty($cheque_no) && !empty($vendor_name)) {
                                                    echo htmlspecialchars(ucwords(strtolower($vendor_name . " / " . $description)));
                                                } elseif (!empty($cheque_no)) {
                                                    echo htmlspecialchars(ucwords(strtolower("Cheque No. : " . $cheque_no . " / " . $description)));
                                                } else {
                                                    echo htmlspecialchars(ucwords(strtolower($vendor_name . " / " . $description)));
                                                }
                                            ?></b></td>
                                            <td style="border-right: 1px solid gray;" class="text-center pr-2"><?php echo $mode_name; ?></td>
                                            <td style="border-right: 1px solid gray;" class="text-center pr-2"><?php echo $cheque_no; ?></td>
                                            <!-- Debit Column -->
                                            <?php
                                                $debitClass = '';
                                                if ($prd['transaction_type'] == 'Debit' && $prd['amount'] > 0) {
                                                    if ($mode_name == 'Cash') {
                                                        $debitClass = 'bg-green-700';
                                                    } elseif ($mode_name == 'Google Pay') {
                                                        $debitClass = 'bg-green-300';
                                                    } elseif ($mode_name == 'Cheque') {
                                                        $debitClass = 'bg-red-500';
                                                    } elseif ($mode_name == 'Bank Charges') {
                                                        $debitClass = 'bg-yellow-500';
                                                    }
                                                }

                                                $creditClass = '';
                                                if ($prd['transaction_type'] == 'Credit' && $prd['amount'] > 0) {
                                                    if ($mode_name == 'Cash') {
                                                        $creditClass = 'bg-green-700';
                                                    } elseif ($mode_name == 'Google Pay') {
                                                        $creditClass = 'bg-green-300';
                                                    } elseif ($mode_name == 'Cheque') {
                                                        $creditClass = 'bg-red-500';
                                                    } elseif ($mode_name == 'Bank Charges') {
                                                        $creditClass = 'bg-yellow-500';
                                                    }
                                                }
                                            ?>
                                            <td class="text-right pr-2 <?php echo $debitClass; ?>" style="border-right: 1px solid gray;">
                                                <?php echo ($prd['transaction_type'] == 'Debit') ? number_format($prd['amount'], 2, '.', '') : '0.00'; ?>
                                            </td>

                                            <!-- Credit Column -->
                                            <td class="text-right pr-2 <?php echo $creditClass; ?>" style="border-right: 1px solid gray;">
                                                <?php echo ($prd['transaction_type'] == 'Credit') ? number_format($prd['amount'], 2, '.', '') : '0.00'; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?php 
                                                if ($prd['status'] == 1) {
                                                    echo "<span class='badge badge-success'>Approved</span>";
                                                } elseif ($prd['status'] == 2) {
                                                    echo "<span class='badge badge-danger'>Returned</span>";
                                                } else {
                                                    echo "<span class='badge badge-warning'>Processing</span>";
                                                }
                                                ?>
                                            </td>                                        
                                            <td style="border-right: 1px solid gray;">
                                                 <?php 
                                                
                                                // Define dates
                                                $transaction_date = date('Y-m-d', strtotime($prd['transaction_date']));
                                                // $current_date = date('Y-m-d'); // Today's date
                                                 $current_date = date('Y-m-d', strtotime('+50 days')); // Today's date
                                                // Calculate the date 10 days ago (inclusive)
                                                $allowed_date = date('Y-m-d', strtotime($current_date . ' -90 days'));

                                                // Allow edit/delete if transaction_date is between $allowed_date and $current_date (inclusive)
                                                $is_within_allowed_range = (strtotime($transaction_date) >= strtotime($allowed_date) && strtotime($transaction_date) <= strtotime($current_date));
                                                if ($prd['status'] == 0 || ($prd['status'] == 1 && $is_within_allowed_range)) {
                                                ?>
                                                    <form method="post" action="" enctype="multipart/form-data" onsubmit="return myFunction();">          
                                                        <input type="hidden" name="transaction_id" value="<?php echo $prd['transaction_id']; ?>" />
                                                        <div class="d-flex">
                                                            <a href="cc_loan_management?xedit=1&transaction_id=<?php echo $prd['transaction_id']; ?>" title="Update"><img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;"></a>
                                                            <button style="border:none; color:#007bff;background:transparent;" type="submit" title="Delete" name="delete"><img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;"></button>
                                                        </div>
                                                    </form>
                                                <?php 
                                                } else {
                                                    echo "<span class='badge badge-danger'>Not Allowed</span>";
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php }  
                                    

                                    $loan_query = mysqli_query($conn, "SELECT * FROM cc_loan_limit ORDER BY id DESC LIMIT 1");
                                    if($loan_amount_issue = mysqli_fetch_array($loan_query))
                                    {
                                        $loan_amount_issue_amount = $loan_amount_issue['loan_amount_issue'];
                                    ?>
                                    <tr>
                                        <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?= date('d/m/Y', strtotime($loan_amount_issue['transaction_date'])); ?></td>
                                        <td style="border-right: 1px solid gray;"><b><?= $loan_amount_issue['description']; ?> - <?= number_format($loan_amount_issue_amount, 2, '.', ''); ?></b></td>
                                        <td style="border-right: 1px solid gray;"></td>
                                        <td style="border-right: 1px solid gray;"></td>
                                        <td style="border-right: 1px solid gray;" class="text-right pr-1"></td>
                                        <td style="border-right: 1px solid gray;"></td>
                                        <td style="border-right: 1px solid gray;" colspan="2"></td>
                   
                                    </tr>
                                    <?php
                                    }
                                    ?>

                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th></th> <th></th> <th></th>
                                        <th  class="text-right pr-2" style="border-right: 1px solid #fff;">Total</th>
                                        <th class="text-right pr-2" style="border-right: 1px solid #fff;"><?= number_format($total_debit_amount, 2, '.', ''); ?></th>
                                        <th class="text-right pr-2" style="border-right: 1px solid #fff;"><?= number_format($total_credit_amount, 2, '.', ''); ?></th>
                                        <th colspan="2"></th>
                                       
                                    </tr>
                               

                                    </tbody>
                                </table>
                            </div>
                        </div>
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


    <div class="sidenav-backdrop backdrop"></div>
    <div class="preloader-backdrop">
        <div class="page-preloader">Loading</div>
    </div>

    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/popper.js/dist/umd/popper.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js" type="text/javascript"></script>


    



<script>
    // Pass PHP variable to JavaScript
    var currentAvailableBalance = <?php echo json_encode($current_available_balance); ?>;
    
    // New function for onkeyup validation
        // function validateAmountOnKeyUp(input) {
        //     var transactionType = $('#transaction_type').val();
        //     var amount = parseFloat(input.value);
        //     if (transactionType === 'Debit' && !isNaN(amount) && amount > currentAvailableBalance) {
        //         alert('The entered amount (' + amount.toFixed(2) + ') exceeds the available balance (' + currentAvailableBalance.toFixed(2) + ').\n\nPlease enter an amount less than or equal to the available balance.');
        //         input.value = '';  
        //     }
        // }



    function myFunction() {
        if (confirm("Are you sure to delete?") == true) {            
            return true;
        } else {
            return false;
        }
    }

    function convert_data_to_upper(x) {
        x.value = x.value.toUpperCase();
    }

    function check_decimal(x) {
        var str = "0123456789.";
        var i = 0;
        var number_of_decimal_point = 0;
        while (i < x.value.length) {
            if (str.indexOf(x.value.charAt(i)) == -1) {
                x.value = x.value.substring(0, i);
                return false;
            }
            if (".".indexOf(x.value.charAt(i)) != -1) {
                number_of_decimal_point++;
                if (number_of_decimal_point > 1) {
                    x.value = x.value.substring(0, i);
                    return false;
                }
            }
            i++;
        }
    }

    <?php
    // Calculate chart data after table totals to ensure consistency
    // Get credit limit
    $loan_query = mysqli_query($conn, "SELECT loan_amount_issue FROM cc_loan_limit ORDER BY id DESC LIMIT 1");
    $credit_limit = 0;
    if (mysqli_num_rows($loan_query) > 0) {
        $loan_data = mysqli_fetch_assoc($loan_query);
        $credit_limit = $loan_data['loan_amount_issue'];
    }

    // Use the table totals for consistency
    $total_debits = $total_debit_amount;
    $total_credits = $total_credit_amount;

    // Calculate values for credit card system
    $current_outstanding = $total_debits - $total_credits;  // Current balance owed
    $current_available_balance = $credit_limit - $current_outstanding;  // Remaining credit available

    // Ensure values make sense for a credit card
    $current_outstanding = max(0, $current_outstanding);
    $current_available_balance = max(0, $current_available_balance);

    // Debug: Compare values
    echo "<!-- Debug: Table Total Debits: $total_debit_amount, Chart Total Debits: $total_debits -->";
    echo "<!-- Debug: Table Total Credits: $total_credit_amount, Chart Total Credits: $total_credits -->";
    echo "<!-- Debug: Credit Limit: $credit_limit, Outstanding: $current_outstanding, Available: $current_available_balance -->";

    // Prepare chart data
    $chart_data = [$current_available_balance, $current_outstanding];
    $chart_labels = ['Available Credit', 'Outstanding Balance'];
    $chart_data_json = json_encode($chart_data);
    $chart_labels_json = json_encode($chart_labels);
    ?>


document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('financialChart').getContext('2d');
    var financialChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo $chart_labels_json; ?>,
            datasets: [{
                data: <?php echo $chart_data_json; ?>,
                backgroundColor: ['rgba(52, 152, 219, 0.7)', 'rgba(231, 76, 60, 0.7)'],
                borderColor: ['#3498db', '#e74c3c'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed.toLocaleString();
                        }
                    }
                }
            },
            cutout: '60%'
        }
    });
});
</script>

<script>
    $(document).ready(function () {
        $('#vendor_id').select2({
            placeholder: "Select Vendor Name",
            allowClear: true,
            width: '100%'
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

<script>
$(document).ready(function() {
    // Store transaction modes from PHP
    var modes = <?php echo json_encode($modes); ?>;
    var chequeId = String(modes['Cheque'] || '');
    var bankChargesId = String(modes['Bank Charges'] || '');
    var googlePayId = String(modes['Google Pay'] || '');
    var cashId = String(modes['Cash'] || '');
    var isEditMode = <?php echo isset($_REQUEST['xedit']) ? 'true' : 'false'; ?>;
    var currentTransModeId = String(<?php echo json_encode($current_trans_mode_id); ?>);
    var initialChequeNoValue = $('#cheque_no').val();

    // Debug logging
    console.log('chequeId:', chequeId, 'Type:', typeof chequeId);
    console.log('bankChargesId:', bankChargesId, 'Type:', typeof bankChargesId);
    console.log('currentTransModeId:', currentTransModeId, 'Type:', typeof currentTransModeId);
    console.log('initialChequeNoValue:', initialChequeNoValue);

    // Function to toggle Cheque No. read-only state, required attribute, and clear value if needed
    function toggleChequeNoReadonly(isInitialLoad = false) {
        var transModeId = String($('#trans_mode_id').val());
        var $chequeNoInput = $('#cheque_no');
        var $chequeNoRequiredLabel = $('#cheque_no_required');
        console.log('toggleChequeNoReadonly - transModeId:', transModeId, 'Type:', typeof transModeId);
        console.log('Comparing transModeId:', transModeId, 'with chequeId:', chequeId);
        if (transModeId === chequeId && chequeId !== '') {
            console.log('Setting Cheque No. to editable and required');
            $chequeNoInput.prop('readonly', false).prop('required', true);
            $chequeNoRequiredLabel.show();
            if (isEditMode && isInitialLoad && initialChequeNoValue) {
                $chequeNoInput.val(initialChequeNoValue);
            }
        } else {
            console.log('Setting Cheque No. to read-only, not required, and clearing value');
            $chequeNoInput.prop('readonly', true).prop('required', false);
            $chequeNoRequiredLabel.hide();
            if (!(isEditMode && isInitialLoad)) {
                $chequeNoInput.val('');
            }
        }
    }

    // Function to update trans_mode_id field
    function updateTransModeField() {
        var transactionType = $('#transaction_type').val();
        var $transModeContainer = $('#trans_mode_id').parent();

        $transModeContainer.find('input, select').remove();

        if (transactionType === '') {
            $transModeContainer.append(
                '<select class="form-control" name="trans_mode_id" id="trans_mode_id" disabled required>' +
                '<option value="">Choose</option>' +
                '</select>'
            );
            toggleChequeNoReadonly();
        } else if (transactionType === 'Debit') {
            var dropdown = '<select class="form-control" name="trans_mode_id" id="trans_mode_id" required>' +
                '<option value="">Choose</option>';
            if (chequeId) {
                dropdown += '<option value="' + chequeId + '"' + (currentTransModeId === chequeId ? ' selected' : '') + '>Cheque</option>';
            }
            if (bankChargesId) {
                dropdown += '<option value="' + bankChargesId + '"' + (currentTransModeId === bankChargesId ? ' selected' : '') + '>Bank Charges</option>';
            }
            dropdown += '</select>';
            $transModeContainer.append(dropdown);

            if (!isEditMode && !currentTransModeId) {
                $transModeContainer.find('#trans_mode_id').val(chequeId);
            }
            toggleChequeNoReadonly();
        } else if (transactionType === 'Credit') {
            var dropdown = '<select class="form-control" name="trans_mode_id" id="trans_mode_id" required>' +
                '<option value="">Choose</option>';
            if (googlePayId) {
                dropdown += '<option value="' + googlePayId + '"' + (currentTransModeId === googlePayId ? ' selected' : '') + '>Google Pay</option>';
            }
            if (cashId) {
                dropdown += '<option value="' + cashId + '"' + (currentTransModeId === cashId ? ' selected' : '') + '>Cash</option>';
            }
            dropdown += '</select>';
            $transModeContainer.append(dropdown);

            if (!isEditMode && !currentTransModeId) {
                $transModeContainer.find('#trans_mode_id').val(googlePayId);
            }
            toggleChequeNoReadonly();
        }
    }

    // Run on page load
    if (!isEditMode) {
        updateTransModeField();
    } else {
        toggleChequeNoReadonly(true);
    }

    // Run on transaction_type change
    $('#transaction_type').change(function() {
        updateTransModeField();
    });

    // Use event delegation for trans_mode_id change
    $(document).on('change', '#trans_mode_id', function() {
        console.log('trans_mode_id changed to:', $(this).val());
        toggleChequeNoReadonly();
    });

    // Fallback validation for form submission
    $('form').submit(function(e) {
        var transModeId = String($('#trans_mode_id').val());
        var chequeNo = $('#cheque_no').val();
        if (transModeId === chequeId && chequeId !== '' && chequeNo === '') {
            alert('Cheque No. is required for Cheque transactions');
            e.preventDefault();
        }
    });
});
</script>
</body>
</html>