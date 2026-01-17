<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
if (isset($_POST['delete'])) {
    mysqli_begin_transaction($conn); // Start transaction
    try {
        $vendor_payment_id = mysqli_real_escape_string($conn, $_POST['vendor_payment_id']);
        $target_dir = "./vendor_payment_file/";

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
        header("Location: vendor_payment_report.php?msg=Successfully deleted");
    } catch (Exception $e) {
        mysqli_rollback($conn); // Rollback on error
        header("Location: vendor_payment_report.php?msg=Error: " . $e->getMessage());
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
    <title>Vendor Payment Report</title>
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
    <script language="javascript">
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


    function check_numeric(x) {
        var str = "-0123456789.";
        i = 0;
        number_of_decimal_point = 0;
        while (i < x.value.length) {
            //alert(x.value);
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

    function check_decimal(x) {
        var str = "0123456789.";
        i = 0;
        number_of_decimal_point = 0;
        while (i < x.value.length) {
            //alert(x.value);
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
    </script>
</head>

<body class="fixed-navbar">

<?php
if (isset($_REQUEST['xedit']) && isset($_REQUEST['vendor_purchase_id'])) {
    $vendor_purchase_id = (int) $_REQUEST['vendor_purchase_id']; // Ensure it's an integer

    // SELECT `vendor_purchase_id`, `vendor_id`, `purchase_date`, `bill_no`, `bill_amount`, `remarks`, `bill_file` FROM `vendor_purchase` WHERE 1
    $query = mysqli_query($conn, "SELECT * FROM vendor_purchase WHERE vendor_purchase_id = $vendor_purchase_id");

    if ($fetch = mysqli_fetch_array($query)) {
        $vendor_id = $fetch['vendor_id'];
        $purchase_date = $fetch['purchase_date'];
        $bill_no = $fetch['bill_no'];
        $bill_amount = $fetch['bill_amount'];
        $paid_amount = $fetch['paid_amount'];
        $due_amount = $fetch['due_amount'];
        $status  = $fetch['status'];
        $remarks = $fetch['remarks'];
        $bill_file = $fetch['bill_file'];

        $payment_query = mysqli_query($conn, "SELECT trans_mode_id FROM vendor_payment WHERE vendor_purchase_id = '$vendor_purchase_id'");
        $trans_mode_id = ($payment_fetch = mysqli_fetch_assoc($payment_query)) ? $payment_fetch['trans_mode_id'] : null;

    } else {
        die("Record not found!"); // Handle cases where no record exists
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
                        <h5><b>Vendor Payment Report</b></h5>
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
                                <form action="" method="GET">
                                 
                                    <div class="row">
                                        <div class="col-sm-2 form-group">
                                            <label><b> From Date</b></label>
                                            <input class="form-control" type="date" name="from_date" value="<?= (isset($_REQUEST['from_date'])) ? $_REQUEST['from_date'] : '';?>" placeholder=""  >
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b> To Date </b></label>
                                            <input class="form-control" type="date" name="to_date" value="<?= (isset($_REQUEST['to_date'])) ? $_REQUEST['to_date'] : '';?>" placeholder=""  >
                                        </div>
                                        <div class="col-lg-3 form-group">
                                                    <label><b> Vendor </b></label>
                                                    <select class="form-control vendor_id select2" name="vendor_id" id="vendor_id" >
                                                        <option value="" selected>Choose Vendor</option>
                                                        <?php
                                                        $sql = mysqli_query($conn, "SELECT * FROM vendor_master ORDER BY vendor_name");
                                                        while ($fetch1 = mysqli_fetch_array($sql)) { ?>
                                                            <option value="<?php echo $fetch1['vendor_id']; ?>" 
                                                                <?php if ((isset($_REQUEST['vendor_id'])) && ($_REQUEST['vendor_id'] == $fetch1['vendor_id'])) { echo "selected"; } ?>>
                                                                <?php echo $fetch1['vendor_name']; ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                </div>

                                        <div class="col-sm-1 form-group">
                                            <label>&nbsp;</label>
                                                <div class="form-group">
                                                    <button class="btn btn-success" type="submit" name="search">Search</button>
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
                                <div class="ibox-title">Vendor Payment All Details</div>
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
                            <table class="table"  style="border: 1px solid gray;" >
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th style="border-right: 1px solid #fff;" class="text-center">Date</th>
                                            <th style="border-right: 1px solid #fff;">Vendor</th>
                                            <th style="border-right: 1px solid #fff;" class="text-right">Amount</th>
                                            <th style="border-right: 1px solid #fff;" class="text-center">Mode</th>
                                            <th>Remarks</th>
                                            <th>File</th>
                                            <th style="border-right: 1px solid #fff;" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="paymentRecordTable">
                                        <?php
                                            if (isset($_REQUEST['search'])) {
                                                $from_date = mysqli_real_escape_string($conn, $_REQUEST['from_date']);
                                                $to_date = mysqli_real_escape_string($conn, $_REQUEST['to_date']);
                                                $vendor_id = mysqli_real_escape_string($conn, $_REQUEST['vendor_id']);
                                            
                                                // **1. Build Query String**
                                                $query = "SELECT vp.*, vm.vendor_name, tm.mode_name 
                                                        FROM vendor_payment vp 
                                                        LEFT JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                                                        LEFT JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                                                        WHERE 1 = 1"; 
                                            
                                                // **2. Apply Filters**
                                                if (!empty($from_date)) {
                                                    $query .= " AND vp.tnx_date >= '$from_date'";
                                                }
                                                if (!empty($to_date)) {
                                                    $query .= " AND vp.tnx_date <= '$to_date'";
                                                }
                                                if (!empty($vendor_id)) {
                                                    $query .= " AND vp.vendor_id = '$vendor_id'";
                                                }
                                            
                                             
                                                $query .= " ORDER BY vp.tnx_date  DESC";
                                                
                                          
                                            } else {
                                                // **Default Query Without Filters**
                                                $query = "SELECT vp.*, vm.vendor_name, tm.mode_name 
                                                        FROM vendor_payment vp 
                                                        JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                                                        JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                                                        WHERE 1 = 1 ORDER BY vp.tnx_date DESC ";
                                            
                                           
                                            }

                                            // **4. Execute Query**
                                            $payments = mysqli_query($conn, $query);
                                            $grand_tnx_amount =0; 
                                            while ($payment = mysqli_fetch_array($payments)) 
                                            {
                                                $transaction_id = $payment['transaction_id'];
                                                $grand_tnx_amount += $payment['tnx_amount'];
                                                
                                            ?>
                                            <tr>
                                                <td style="border-right: 1px solid gray;" class="text-center"><?php echo (new DateTime($payment['tnx_date']))->format('d/m/Y'); ?></td>
                                                <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?php echo htmlspecialchars($payment['vendor_name']); ?></td>
                                                <td  style="border-right: 1px solid gray;" class="text-right"><?php echo htmlspecialchars($payment['tnx_amount']); ?></td>
                                                <td  style="border-right: 1px solid gray;"  class="text-center"><?php echo htmlspecialchars($payment['mode_name']); ?></td>
                                                <td  style="border-right: 1px solid gray;"><?php echo htmlspecialchars($payment['tnx_remarks']); ?></td>
                                                <td>
                                                    <?php if (!empty($payment['tnx_file'])) { ?>
                                                        <a href='./vendor_payment_file/<?php echo htmlspecialchars($payment['tnx_file']); ?>' download>
                                                            <img src='dashboard-source/assets/img/download.png' alt='Download' style='width:25px;'>
                                                        </a>
                                                    <?php } ?>
                                                </td>
                                                <td  style="border-right: 1px solid gray;" class='text-center'>
                                                <?php 
                                                    if($transaction_id==0)
                                                    {?>
                                                    <a href='vendor_payment?xedit=1&vendor_payment_id=<?php echo htmlspecialchars($payment['vendor_payment_id']); ?>&redirect=vendor_payment_report&search_from_date=<?= isset($_REQUEST['from_date']) ? $_REQUEST['from_date'] : '' ?>&search_to_date=<?= isset($_REQUEST['to_date']) ? $_REQUEST['to_date'] : '' ?>&search_vendor_id=<?= isset($_REQUEST['vendor_id']) ? $_REQUEST['vendor_id'] : '' ?>'>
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
                                            <tr class="bg-primary text-white">
                                                <th colspan="1"></th>
                                                <th>Total Amount:</th>
                                                <th class="text-right"><?= number_format($grand_tnx_amount,2); ?></th>
                                                <th colspan="4"></th>
                                            </tr>
                                    </tbody>
                                </table>

                            </div>
                        </div>
                    </div>



                   
                </div>
 

            </div>





   
            <!--=========== End Party Details===============================-->








          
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
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js" type="text/javascript">
    </script>
    <!-- PAGE LEVEL PLUGINS-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript">
    </script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript">
    </script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript">
    </script>
    <!-- CORE SCRIPTS-->
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <!-- PAGE LEVEL SCRIPTS-->
    <script src="dashboard-source/assets/js/scripts/dashboard_1_demo.js" type="text/javascript"></script>
 

<script>
        $(document).ready(function () {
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
        });
    </script>

</body>

</html>