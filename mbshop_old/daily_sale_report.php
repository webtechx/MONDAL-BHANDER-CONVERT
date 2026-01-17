<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");


if (isset($_POST['update_sale'])) {
    $report_id=trim($_REQUEST['report_id']);
    $closing_cash = floatval($_POST['closing_cash']); // Get input value safely
    $report_date = trim($_POST['report_date']); // Get today's date
    $next_day = date('Y-m-d', strtotime($report_date . " +1 day")); // Get next day's date based on report_date

    // Check if today's record exists
    $check_existing = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$report_date'");
    
    if (mysqli_num_rows($check_existing) > 0) {
        // Update closing cash for today
        $update_query = "UPDATE daily_sale_report SET closing_cash = '$closing_cash' WHERE report_date = '$report_date'";
        
        if (mysqli_query($conn, $update_query)) {
            // Check if next day's record already exists
            $check_next_day = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$next_day'");
            
            if (mysqli_num_rows($check_next_day) == 0) {
                // Insert closing_cash as opening_cash for next day
                $insert_query = "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$next_day', '$closing_cash')";
                
                if (mysqli_query($conn, $insert_query)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash set.'); window.location.href='daily_sale_report.php';</script>";
                } else {
                    echo "<script>alert('Error setting next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                // Next day's record already exists, update opening_cash
                $update_next_day = "UPDATE daily_sale_report SET opening_cash = '$closing_cash' WHERE report_date = '$next_day'";
                if (mysqli_query($conn, $update_next_day)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash updated.'); window.location.href='daily_sale_report.php';</script>";
                } else {
                    echo "<script>alert('Error updating next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            }
        } else {
            echo "<script>alert('Error updating closing cash: " . mysqli_error($conn) . "');</script>";
        }
    } else {
        // No record for today, insert new record for today with closing_cash
        $insert_today_query = "INSERT INTO daily_sale_report (report_date, closing_cash) VALUES ('$report_date', '$closing_cash')";
        
        if (mysqli_query($conn, $insert_today_query)) {

            // Check if next day's record already exists
            $check_next_day = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_date = '$next_day'");

            if (mysqli_num_rows($check_next_day) == 0) {
                // Insert closing_cash as opening_cash for next day
                $insert_query = "INSERT INTO daily_sale_report (report_date, opening_cash) VALUES ('$next_day', '$closing_cash')";
                
                if (mysqli_query($conn, $insert_query)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash set.'); window.location.href='daily_sale_report.php';</script>";
                } else {
                    echo "<script>alert('Error setting next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                // Next day's record already exists, update opening_cash
                $update_next_day = "UPDATE daily_sale_report SET opening_cash = '$closing_cash' WHERE report_date = '$next_day'";
                if (mysqli_query($conn, $update_next_day)) {
                    echo "<script>alert('Shop Closed Successfully! Next day opening cash updated.'); window.location.href='daily_sale_report.php';</script>";
                } else {
                    echo "<script>alert('Error updating next day opening cash: " . mysqli_error($conn) . "');</script>";
                }
            }

        } else {
            echo "<script>alert('Error creating today\\'s record: " . mysqli_error($conn) . "');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Sale Report</title>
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
    <script>
        function myFunction() {
            if (confirm("Are you sure to delete?") == true) {            
                return true;
            } else {
                return false;
            }
        }

        function convert_data_to_upper(x) {
            x.value=x.value.toUpperCase();
        }
    </script>
</head>

<body class="fixed-navbar">
    <?php 
    $report_date = $total_vendor_payments = $closing_cash = $total_sales = "";

    if (isset($_REQUEST['edit'])) {
        $report_id = intval($_REQUEST['report_id']);
        $result = mysqli_query($conn, "SELECT * FROM daily_sale_report WHERE report_id='$report_id'");
        
        if ($row = mysqli_fetch_assoc($result)) {
            $report_date = $row['report_date'];
            $total_vendor_payments = $row['total_vendor_payments'];
            $closing_cash = $row['closing_cash'];
            $total_sales = $row['total_sales'];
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
                        <h5><b>Sale Report</b></h5>
                    </li>
                </ul>
                <!-- END TOP-LEFT TOOLBAR-->
                <!-- START TOP-RIGHT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li class="dropdown dropdown-user">
                        <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                            <img src="dashboard-source/assets/img/admin-avatar.png" />
                            <span>Admin</span>
                            <i class="fa fa-angle-down m-l-5"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="logout"><i class="fa fa-power-off"></i>Logout</a>
                        </ul>
                    </li>
                </ul>
                <!-- END TOP-RIGHT TOOLBAR-->
            </div>
        </header>
        <!-- END HEADER-->
        <!-- Nav header side -->
        <?php include 'dashboard_header.php'; ?>
        <!-- Nav header side -->

        <div class="content-wrapper">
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
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Sale Report Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Report Date</th>
                                            <th class="text-right">Opening Balance</th>
                                            <th class="text-right">Total Vendor Payments</th>
                                            <th class="text-right">Expenses Amount</th>
                                            <th class="text-right">Closing Cash</th>
                                            <th class="text-right">Total Sales</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                         if (isset($_REQUEST['search'])) {
                                            $from_date = mysqli_real_escape_string($conn, $_REQUEST['from_date']);
                                            $to_date = mysqli_real_escape_string($conn, $_REQUEST['to_date']);

                                            $sql1="SELECT * FROM daily_sale_report WHERE 1 = 1";

                                            if (!empty($from_date)) {
                                                $sql1 .= " AND report_date >= '$from_date'";
                                            }
                                            if (!empty($to_date)) {
                                                $sql1 .= " AND report_date <= '$to_date'";
                                            }
                                            
                                            $sql1 .=" ORDER BY report_date DESC";

                                         }
                                         else
                                         {
                                            $sql1="SELECT * FROM daily_sale_report ORDER BY report_date DESC";
                                         }

                                        $query1=mysqli_query($conn,$sql1);
                                        $grand_total_sales = 0;
                                        while($row=mysqli_fetch_array($query1)) 
                                        {
                                            $report_id = $row['report_id'];
                                            $grand_total_sales += $row['total_sales'];
                                        ?>
                                            <tr>
                                                <td><?php echo (new DateTime($row['report_date']))->format('d/m/Y'); ?></td>
                                                <td class="text-right"><?php echo $row['opening_cash']; ?></td>
                                                <td class="text-right"><?php echo $row['total_vendor_payments']; ?></td>
                                                <td class="text-right"><?php echo $row['expenses_amount']; ?></td>
                                                <td class="text-right"><?php echo $row['closing_cash']; ?></td>
                                                <td class="text-right"><?php echo $row['total_sales']; ?></td>
                                                <td class="text-right">
                                                    <button type="button" class="btn btn-warning btn-sm"   data-toggle="modal" data-target="#exampleModal<?= $report_id; ?>">Update</button>
                                                </td>
                                            </tr>



                                            <!-- Modal -->
                                            <div class="modal fade" id="exampleModal<?= $report_id; ?>" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog " role="document">
                                                <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLabel">Update Sale </h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form action="" method="post">
                                                    <input type="hidden" name="report_id" id="report_id" value="<?= $report_id; ?>">

                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <label for="">Report Date</label>
                                                                <input type="date" class="form-control" id="report_date" name="report_date" value="<?php echo $row['report_date']; ?>" readonly>
                                                            </div>
                                                           
                                                           
                                                            <div class="col-md-6">
                                                                <label for="">Closing Cash <span class="text-danger">*</span> </label>
                                                                <input type="text" class="form-control" id="closing_cash" name="closing_cash" value="<?php echo $row['closing_cash']; ?>" required>
                                                            </div>
                                                        </div>
                                                   </div>
                                                   <div class="modal-footer">
                                                       <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                       <button type="submit" class="btn btn-primary" name="update_sale">Save changes</button>
                                                   </div>
                                                </form>
                                                
                                                </div>
                                            </div>
                                            </div>



                                        <?php 
                                        } 
                                        ?>
                                        <tr  class="bg-primary text-white">
                                            <th colspan="6" class="text-right">
                                            Grand Total Sales: &nbsp;&nbsp;&nbsp; <?php echo number_format((float)$grand_total_sales, 2, '.', ''); ?>
                                            </th>
                                            <th></th>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nav header side -->
            <?php include 'dashboard_footer.php'; ?>
            <!-- Nav header side -->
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
</body>
</html>