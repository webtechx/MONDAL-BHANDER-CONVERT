<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");



?>




<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Vendor Purchase Report</title>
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
                        <h5><b>Vendor Purchase Report</b></h5>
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
                        <div class="col-lg-12">
                            <div class="ibox">
                                <div class="ibox-head">
                                    <div class="ibox-title">Vendor Purchase Records</div>
                                    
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
                                                <th style="border-right: 1px solid #fff;">Purchase Date</th>
                                                <th style="border-right: 1px solid #fff;">Bill Type</th>
                                                <th style="border-right: 1px solid #fff;">Vendor</th>
                                                <th style="border-right: 1px solid #fff;">Bill No.</th>
                                                <th style="border-right: 1px solid #fff;" class="text-right">Bill Amount</th>
                                                <th style="border-right: 1px solid #fff;" class="text-right">Paid Amount</th>
                                                <th style="border-right: 1px solid #fff;" class="text-right">Due</th>
                                                <th style="border-right: 1px solid #fff;">Remarks</th>
                                                <th>Bill</th>
                                                <th style="border-right: 1px solid #fff;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="purchaseRecordTable">
                                            <?php
                                            if(isset($_REQUEST['search']))
                                            {
                                                $from_date = mysqli_real_escape_string($conn, $_REQUEST['from_date']);
                                                $to_date = mysqli_real_escape_string($conn, $_REQUEST['to_date']);
                                                $vendor_id = mysqli_real_escape_string($conn, $_REQUEST['vendor_id']);
                                            
                                                $sql1 = "SELECT vp.*, 
                                                                vm.vendor_name,
                                                                btm.bill_type_name
                                                            FROM vendor_purchase vp
                                                            LEFT JOIN bill_type_master btm ON btm.bill_type_id = vp.bill_type_id
                                                            LEFT JOIN vendor_master vm ON vm.vendor_id = vp.vendor_id  WHERE 1 = 1
                                                            ";
                    
                                                if($from_date != "") {
                                                    $sql1 .= " AND str_to_date(vp.purchase_date, '%Y-%m-%d') >= str_to_date('$from_date', '%Y-%m-%d') ";
                                                }
                                                if($to_date != "") {
                                                    $sql1 .= " AND str_to_date(vp.purchase_date, '%Y-%m-%d') <= str_to_date('$to_date', '%Y-%m-%d') ";
                                                }
                                                if($vendor_id != "") {
                                                    $sql1 .= " AND vp.vendor_id ='$vendor_id' ";                                                
                                                }
                                            
                                                $sql1 .= "ORDER BY vp.vendor_purchase_id, vp.purchase_date  DESC";
                                            }
                                            else
                                            {
                                            $sql1 = "SELECT 
                                                        vp.*, 
                                                        vm.vendor_name,
                                                        btm.bill_type_name
                                                    FROM vendor_purchase vp
                                                    LEFT JOIN vendor_master vm ON vm.vendor_id = vp.vendor_id
                                                     LEFT JOIN bill_type_master btm ON btm.bill_type_id = vp.bill_type_id
                                                    ORDER BY vp.vendor_purchase_id, vp.purchase_date  DESC";

                                            }
                                            $query1 = mysqli_query($conn, $sql1);
                                            
                                            $grand_bill_amount = 0;
                                            $grand_paid_amount = 0;
                                            $grand_due_amount = 0;

                                            while ($prd = mysqli_fetch_array($query1)) { 
                                                $vendor_purchase_id = $prd['vendor_purchase_id'];
                                                $purchase_date = $prd['purchase_date'];
                                                $bill_type_name = $prd['bill_type_name'];
                                                $vendor_name = $prd['vendor_name'];
                                                $bill_no = $prd['bill_no'];
                                                $bill_amount = $prd['bill_amount'];
                                                $paid_amount = $prd['paid_amount'];
                                                $due_amount = $bill_amount - $paid_amount;
                                                $status= $prd['status'];
                                                $remarks = $prd['remarks'];
                                                $bill_file = $prd['bill_file'];

                                           
                                                $grand_bill_amount += $bill_amount;
                                                $grand_paid_amount += $paid_amount;
                                                $grand_due_amount += $due_amount;
                                            ?>
                                            <tr>
                                                <td style="border-right: 1px solid gray;border-left: 1px solid gray;" ><?php echo (new DateTime($purchase_date))->format('d/m/Y'); ?></td>
                                                <td style="border-right: 1px solid gray;" ><?php echo $bill_type_name; ?></td>
                                                <td style="border-right: 1px solid gray;" ><?php echo $vendor_name; ?></td>
                                                <td style="border-right: 1px solid gray;" ><?php echo $bill_no; ?></td>
                                                <td style="border-right: 1px solid gray;"  class="text-right"><?php echo $bill_amount; ?></td>
                                                <td style="border-right: 1px solid gray;"  class="text-right"><?php echo $paid_amount; ?></td>
                                                <td style="border-right: 1px solid gray;"  class="text-right"><?php echo number_format($due_amount,2); ?></td>
                                                <td style="border-right: 1px solid gray;" ><?php echo $status . (($remarks != '') ? "/".$remarks : ''); ?></td>
                                                <td>
                                                    <?php if (!empty($bill_file)) { ?>
                                                        <a href="vendor_purchase_files/<?php echo $bill_file; ?>" download>
                                                            <img src="dashboard-source/assets/img/download.png" alt="Download" style="width:25px;">
                                                        </a>
                                                    <?php } ?>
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

                                                        <form method="post" onsubmit="return confirm('Are you sure you want to delete?');">
                                                            <input type="hidden" name="vendor_purchase_id" value="<?= $vendor_purchase_id ?>">
                                                            <button type="submit" name="delete" style="border:none;background:none;">
                                                                <img src="dashboard-source/assets/img/delete.png">
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php  
                                             
                                            } 
                                            ?>
                                            <tr class="bg-primary text-white">
                                                <th style="border-right: 1px solid #fff;" colspan="3"></th>
                                                <th style="border-right: 1px solid #fff;">Total:</th>
                                                <th style="border-right: 1px solid #fff;" class="text-right"><?= number_format($grand_bill_amount,2); ?></th>
                                                <th style="border-right: 1px solid #fff;" class="text-right"><?= number_format($grand_paid_amount,2); ?></th>
                                                <th style="border-right: 1px solid #fff;" class="text-right"><?= number_format($grand_due_amount,2); ?></th>
                                                <th style="border-right: 1px solid #fff;" colspan="3"></th>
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
                $("#purchaseRecordTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
           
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