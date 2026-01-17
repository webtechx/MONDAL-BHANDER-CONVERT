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
    <title>Cheque Payment Reminder</title>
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
                        <h5><b>Cheque Payment Reminder</b></h5>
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
                                                <span aria-hidden="true">×</span>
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
                                <div class="ibox-title">Cheque Payment Reminder</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                            <table class="table">
                                <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Date</th>
                                            <th>Vendor</th>
                                            <th class="text-right">Amount</th>
                                            <th>Mode</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                         
                                         if (isset($_REQUEST['search'])) {
                                             $from_date = mysqli_real_escape_string($conn, $_REQUEST['from_date']);
                                             $to_date = mysqli_real_escape_string($conn, $_REQUEST['to_date']);
                                         
                                             // Start with base query as a string
                                             $payments_sql = "SELECT vp.*, vm.vendor_name, tm.mode_name 
                                                              FROM vendor_payment vp 
                                                              JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                                                              JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                                                              WHERE tm.mode_name = 'Cheque'";
                                         
                                             // Append conditions based on user input
                                             if (!empty($from_date)) {
                                                 $payments_sql .= " AND vp.tnx_date >= '$from_date'";
                                             }
                                             if (!empty($to_date)) {
                                                 $payments_sql .= " AND vp.tnx_date <= '$to_date'";
                                             }
                                         
                                             $payments_sql .= " ORDER BY vp.tnx_date DESC"; // Add sorting
                                         } 
                                         else {
                                             // Default query if no search
                                             $payments_sql = "SELECT vp.*, vm.vendor_name, tm.mode_name  
                                                              FROM vendor_payment vp 
                                                              JOIN vendor_master vm ON vp.vendor_id = vm.vendor_id 
                                                              JOIN transaction_modes tm ON vp.trans_mode_id = tm.trans_mode_id 
                                                              WHERE tm.mode_name = 'Cheque' 
                                                              ORDER BY vp.tnx_date DESC";
                                         }
                                         
                                         // Now execute the query
                                         $payments_query = mysqli_query($conn, $payments_sql);
                                          
                                         
                                            while ($payment_fetch = mysqli_fetch_array($payments_query)) {
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((new DateTime($payment_fetch['tnx_date']))->format('d/m/Y')); ?></td>
                                                <td><?php echo htmlspecialchars($payment_fetch['vendor_name']); ?></td>
                                                <td class="text-right"><?php echo htmlspecialchars($payment_fetch['tnx_amount']); ?></td>
                                                <td><?php echo htmlspecialchars($payment_fetch['mode_name']); ?></td>
                                                <td><?php echo htmlspecialchars($payment_fetch['tnx_remarks']); ?></td>
                                               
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
        $('#vendor_id').change(function() {
            var vendorId = $(this).val();
            
            if(vendorId) {
                // Show loading state
                $('#due_amount').val('Loading...');
                
                $.ajax({
                    url: 'get_vendor_due_amount.php',
                    type: 'POST',
                    data: {vendor_id: vendorId},
                    success: function(response) {
                        // Check if response is a valid number
                        if(isNaN(response) || response === '') {
                            $('#due_amount').val('Error');
                        } else {
                            // Format number to 2 decimal places
                            $('#due_amount').val(parseFloat(response).toFixed(2));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('Error: ' + error);
                        $('#due_amount').val('Error fetching amount');
                    }
                });
            } else {
                // Clear field if no vendor selected
                $('#due_amount').val('');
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