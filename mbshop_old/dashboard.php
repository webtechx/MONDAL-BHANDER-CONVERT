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
    <title>DASHBOARD</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <!-- GLOBAL MAINLY STYLES-->
     <!-- Tailwind CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" /> 
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <!-- PLUGINS STYLES-->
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
    <div class="page-wrapper">
        <!-- START HEADER-->
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html">
                    <span class="brand">Mondal Bhander
                        <span class="brand-tip"></span>
                    </span>
                    <span class="brand-mini">S</span>
                </a>
            </div>
            <div class="flexbox flex-1">
                <!-- START TOP-LEFT TOOLBAR-->
                <ul class="nav navbar-toolbar">
                    <li>
                        <a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a>
                    </li>
                    <li class="header-name">
                        <h5><b>DASHBOARD</b></h5>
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
 
 






<!--=========== START PAGE CONTENT======================================================================-->
                <?php

                    // Function to calculate percentage difference with 2 decimal places
                    function calculatePercentageDifference($current, $previous) {
                        if ($previous == 0) {
                            return ["value" => 0, "text" => "N/A"];
                        }
                        $diff = (($current - $previous) / $previous) * 100;
                        $abs_diff = number_format(abs($diff), 2, '.', '');
                        if ($diff == 0) {
                            $direction = "Neutral";
                        } else {
                            $direction = $diff > 0 ? "Higher" : "Lower";
                        }
                        // Format percentage to exactly 2 decimal places
                        return ["value" => $abs_diff, "text" => $abs_diff . "% $direction"];
                    }

                    
                    // --- Daily Metrics ---
                    // Today's data
                    $daily_query = "SELECT * FROM daily_sale_report WHERE report_date = CURDATE()";
                    $daily_result = mysqli_query($conn, $daily_query);
                    $daily_row = mysqli_fetch_array($daily_result);
                    $total_vendor_purchase = isset($daily_row['total_vendor_purchase']) ? $daily_row['total_vendor_purchase'] : 0;
                    $total_vendor_payments = isset($daily_row['total_vendor_payments']) ? $daily_row['total_vendor_payments'] : 0;
                    $total_expenses_amount = isset($daily_row['expenses_amount']) ? $daily_row['expenses_amount'] : 0;
                    $opening_cash = isset($daily_row['opening_cash']) ? $daily_row['opening_cash'] : 0;
                    $closing_cash = isset($daily_row['closing_cash']) ? $daily_row['closing_cash'] : 0;
                    $total_sales_daily = isset($daily_row['total_sales']) ? $daily_row['total_sales'] : 0;

                    // Yesterday's data for comparison
                    $yesterday_query = "SELECT * FROM daily_sale_report WHERE report_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                    $yesterday_result = mysqli_query($conn, $yesterday_query);
                    $yesterday_row = mysqli_fetch_array($yesterday_result);
                    $yesterday_vendor_purchase = isset($yesterday_row['total_vendor_purchase']) ? $yesterday_row['total_vendor_purchase'] : 0;
                    $yesterday_vendor_payments = isset($yesterday_row['total_vendor_payments']) ? $yesterday_row['total_vendor_payments'] : 0;
                    $yesterday_opening_cash = isset($yesterday_row['opening_cash']) ? $yesterday_row['opening_cash'] : 0;
                    $yesterday_closing_cash = isset($yesterday_row['closing_cash']) ? $yesterday_row['closing_cash'] : 0;
                    $yesterday_sales = isset($yesterday_row['total_sales']) ? $yesterday_row['total_sales'] : 0;

                    // Calculate percentage differences
                    $opening_cash_diff = calculatePercentageDifference($opening_cash, $yesterday_opening_cash);
                    $closing_cash_diff = calculatePercentageDifference($closing_cash, $yesterday_closing_cash);
                    $vendor_purchase_diff = calculatePercentageDifference($total_vendor_purchase, $yesterday_vendor_purchase);
                    $vendor_payments_diff = calculatePercentageDifference($total_vendor_payments, $yesterday_vendor_payments);
                    $daily_sales_diff = calculatePercentageDifference($total_sales_daily, $yesterday_sales);

                    // --- Weekly Sales ---
                    // Last 7 days (current week)
                    $weekly_from_date = date('Y-m-d', strtotime('-6 days'));
                    $weekly_to_date = date('Y-m-d');
                    $weekly_query = "SELECT SUM(total_sales) AS weekly_sales 
                                    FROM daily_sale_report 
                                    WHERE report_date >= '$weekly_from_date' 
                                    AND report_date <= '$weekly_to_date'";
                    $weekly_result = mysqli_query($conn, $weekly_query);
                    $weekly_row = mysqli_fetch_array($weekly_result);
                    $total_sales_weekly = isset($weekly_row['weekly_sales']) ? $weekly_row['weekly_sales'] : 0;

                    // Previous 7 days (days -13 to -7)
                    $prev_week_from = date('Y-m-d', strtotime('-13 days'));
                    $prev_week_to = date('Y-m-d', strtotime('-7 days'));
                    $prev_week_query = "SELECT SUM(total_sales) AS prev_weekly_sales 
                                    FROM daily_sale_report 
                                    WHERE report_date >= '$prev_week_from' 
                                    AND report_date <= '$prev_week_to'";
                    $prev_week_result = mysqli_query($conn, $prev_week_query);
                    $prev_week_row = mysqli_fetch_array($prev_week_result);
                    $prev_weekly_sales = isset($prev_week_row['prev_weekly_sales']) ? $prev_week_row['prev_weekly_sales'] : 0;

                    // Calculate percentage difference
                    $weekly_sales_diff = calculatePercentageDifference($total_sales_weekly, $prev_weekly_sales);

                    // --- Monthly Sales ---
                    // This month (from 1st to today)
                    $monthly_from_date = date('Y-m-01');
                    $monthly_to_date = date('Y-m-d');
                    $monthly_query = "SELECT SUM(total_sales) AS monthly_sales 
                                    FROM daily_sale_report 
                                    WHERE report_date >= '$monthly_from_date' 
                                    AND report_date <= '$monthly_to_date'";
                    $monthly_result = mysqli_query($conn, $monthly_query);
                    $monthly_row = mysqli_fetch_array($monthly_result);
                    $total_sales_monthly = isset($monthly_row['monthly_sales']) ? $monthly_row['monthly_sales'] : 0;

                    // Previous month (same day range in the previous month)
                    $prev_month_from = date('Y-m-01', strtotime('-1 month'));
                    $prev_month_to = date('Y-m-d', strtotime('-1 month', strtotime($monthly_to_date)));
                    $prev_month_query = "SELECT SUM(total_sales) AS prev_monthly_sales 
                                        FROM daily_sale_report 
                                        WHERE report_date >= '$prev_month_from' 
                                        AND report_date <= '$prev_month_to'";
                    $prev_month_result = mysqli_query($conn, $prev_month_query);
                    $prev_month_row = mysqli_fetch_array($prev_month_result);
                    $prev_monthly_sales = isset($prev_month_row['prev_monthly_sales']) ? $prev_month_row['prev_monthly_sales'] : 0;

                    // Calculate percentage difference
                    $monthly_sales_diff = calculatePercentageDifference($total_sales_monthly, $prev_monthly_sales);

                    // --- Financial Year Sales ---
                    // Current financial year (April 1st to today)
                    $current_year = date('Y');
                    $current_month = date('m');
                    $fy_start_year = ($current_month < 4) ? $current_year - 1 : $current_year;
                    $fy_from_date = "$fy_start_year-04-01";
                    $fy_to_date = date('Y-m-d');
                    $fy_query = "SELECT SUM(total_sales) AS fy_sales 
                                FROM daily_sale_report 
                                WHERE report_date >= '$fy_from_date' 
                                AND report_date <= '$fy_to_date'";
                    $fy_result = mysqli_query($conn, $fy_query);
                    $fy_row = mysqli_fetch_array($fy_result);
                    $total_sales_fy = isset($fy_row['fy_sales']) ? $fy_row['fy_sales'] : 0;

                    // Previous financial year (same period last year)
                    $prev_fy_start_year = $fy_start_year - 1;
                    $prev_fy_from_date = "$prev_fy_start_year-04-01";
                    $prev_fy_to_date = date('Y-m-d', strtotime('-1 year', strtotime($fy_to_date)));
                    $prev_fy_query = "SELECT SUM(total_sales) AS prev_fy_sales 
                                    FROM daily_sale_report 
                                    WHERE report_date >= '$prev_fy_from_date' 
                                    AND report_date <= '$prev_fy_to_date'";
                    $prev_fy_result = mysqli_query($conn, $prev_fy_query);
                    $prev_fy_row = mysqli_fetch_array($prev_fy_result);
                    $prev_fy_sales = isset($prev_fy_row['prev_fy_sales']) ? $prev_fy_row['prev_fy_sales'] : 0;

                    // Calculate percentage difference
                    $fy_sales_diff = calculatePercentageDifference($total_sales_fy, $prev_fy_sales);

                    // --- Vendor Outstanding ---
                    // Current outstanding (no historical data, so no percentage difference)
                    $outstanding_query = "SELECT SUM(due_amount) AS total_outstanding FROM vendor_due WHERE due_amount < 0";
                    $outstanding_result = mysqli_query($conn, $outstanding_query);
                    $outstanding_row = mysqli_fetch_array($outstanding_result);
                    $total_outstanding = isset($outstanding_row['total_outstanding']) ? $outstanding_row['total_outstanding'] : 0;
               
                    ?>
                    

                    <div class="page-content bg-gray-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                            <!-- Opening Cash -->
                            <div class="bg-red-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($opening_cash, 2) ?></h2>
                                        <div class="text-sm">Opening Cash</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $opening_cash_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $opening_cash_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-money text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Today's Closing Balance -->
                            <div class="bg-yellow-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <?php if ($closing_cash == 0) { ?>
                                            <button type="button" class="btn bg-red-600 text-white text-xs px-2 py-1 rounded" data-toggle="modal" data-target="#exampleModalCenter">Close Shop</button>
                                            <div class="modal fade" id="exampleModalCenter" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-gray-800 text-white">
                                                            <h5 class="modal-title" id="exampleModalLongTitle">Update Closing Amount</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body bg-gray-50">
                                                            <form action="process_close_shop.php" method="post">
                                                                <label for="closing_cash" class="text-gray-800 text-sm">Closing Amount <span class="text-red-500">*</span></label>
                                                                <input type="text" name="closing_cash" id="closing_cash" class="form-control w-full p-2 border rounded" onkeyup="check_decimal(this)" required>
                                                                <div class="modal-footer mt-3">
                                                                    <button type="button" class="btn bg-gray-500 text-white px-2 py-1 rounded text-xs" data-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn bg-blue-500 text-white px-2 py-1 rounded text-xs" name="submit_closing_shop">Close Shop</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php } else { ?>
                                            <h2 class="text-lg font-bold"><?= number_format($closing_cash, 2) ?></h2>
                                            <div class="text-sm">Today's Closing Balance</div>
                                        <?php } ?>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= ($closing_cash != 0) ? ($closing_cash_diff['value'] >= 0 ? 'up' : 'down') : 'up' ?> mr-1"></i>
                                            <span><?= $closing_cash != 0 ? $closing_cash_diff['text'] : 'N/A' ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-stats-up text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Today's Vendor Purchase -->
                            <div class="bg-green-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_vendor_purchase, 2) ?></h2>
                                        <div class="text-sm">Today's Vendor Purchase</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $vendor_purchase_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $vendor_purchase_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-shopping-cart text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Today's Vendor Payment -->
                            <div class="bg-green-600 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_vendor_payments, 2) ?></h2>
                                        <div class="text-sm">Today's Vendor Payment</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $vendor_payments_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $vendor_payments_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-credit-card text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Vendor Outstanding -->
                            <a href="vendor_outstanding.php" class="bg-red-600 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_outstanding, 2) ?></h2>
                                        <div class="text-sm">Vendor Outstanding</div>
                                        <div class="text-xs mt-1">&nbsp;</div>
                                    </div>
                                    <i class="ti-receipt text-2xl opacity-50"></i>
                                </div>
                            </a>

                            <!-- Today's Expenses -->
                            <div class="bg-red-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_expenses_amount, 2) ?></h2>
                                        <div class="text-sm">Today's Expenses</div>
                                        <div class="text-xs mt-1">N/A</div>
                                    </div>
                                    <i class="ti-wallet text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Today's Sale -->
                            <div class="bg-red-600 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_sales_daily, 2) ?></h2>
                                        <div class="text-sm">Today's Sale</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $daily_sales_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $daily_sales_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-money text-2xl opacity-50"></i>
                                </div>
                            </div>

                            <!-- Weekly Sales -->
                            <a href="daily_sale_report.php?from_date=<?= $weekly_from_date ?>&to_date=<?= $weekly_to_date ?>&search=" class="bg-blue-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_sales_weekly, 2) ?></h2>
                                        <div class="text-sm">Weekly Sales (Last 7 Days)</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $weekly_sales_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $weekly_sales_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-bar-chart text-2xl opacity-50"></i>
                                </div>
                            </a>

                            <!-- Monthly Sales -->
                            <a href="daily_sale_report.php?from_date=<?= $monthly_from_date ?>&to_date=<?= $monthly_to_date ?>&search=" class="bg-gray-500 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_sales_monthly, 2) ?></h2>
                                        <div class="text-sm">Monthly Sales (This Month)</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $monthly_sales_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $monthly_sales_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-bar-chart text-2xl opacity-50"></i>

                                </div>
                            </a>

                            <!-- Current Financial Year Sale -->
                            <a href="daily_sale_report.php?from_date=<?= $fy_from_date ?>&to_date=<?= $fy_to_date ?>&search=" class="bg-gray-800 text-white rounded-lg shadow-md p-3 transition-transform hover:scale-105">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="text-lg font-bold"><?= number_format($total_sales_fy, 2) ?></h2>
                                        <div class="text-sm">Current Financial Year Sale</div>
                                        <div class="text-xs mt-1">
                                            <i class="fa fa-level-<?= $fy_sales_diff['value'] >= 0 ? 'up' : 'down' ?> mr-1"></i>
                                            <span><?= $fy_sales_diff['text'] ?></span>
                                        </div>
                                    </div>
                                    <i class="ti-bar-chart text-2xl opacity-50"></i>
                                </div>
                            </a>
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
                                    <div class="ibox-body">
                                        <table class="table" style="border:1px solid #000;">
                                            <thead class="bg-primary text-white">
                                                <tr>
                                                    <th class="text-center">Date</th>
                                                    <th class="text-center" style="border-left:1px solid #fff;">Account Type</th>
                                                    <th style="border-left:1px solid #fff;">Vendor</th>
                                                    <th style="border-left:1px solid #fff;" class="text-right">Amount</th>
                                                    <th style="border-left:1px solid #fff;" class="text-center">Mode</th>
                                                    <th style="border-left:1px solid #fff;" class="text-center">Chq No.</th>
                                                    <th style="border-left:1px solid #fff;">Remarks</th>
                                                    <th style="border-left:1px solid #fff;" class="text-center">Status</th>
                                                    <th style="border-left:1px solid #fff;" class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $payments = mysqli_query($conn, "
                                                    SELECT clm.transaction_id, clm.transaction_date, clm.vendor_id, clm.description, 
                                                        clm.transaction_type, clm.trans_mode_id, clm.cheque_no, clm.amount, 
                                                        clm.status, clm.created_at, clm.update_at, vm.vendor_name, 
                                                        tm.mode_name, 'LOAN ACCOUNT' AS account_type, 'cc_loan_management' AS source_table
                                                    FROM cc_loan_management clm
                                                    JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id
                                                    JOIN transaction_modes tm ON tm.mode_name = 'Cheque'
                                                    WHERE clm.status = 0
                                                    UNION
                                                    SELECT cam.transaction_id, cam.transaction_date, cam.vendor_id, cam.description, 
                                                        cam.transaction_type, cam.trans_mode_id, cam.cheque_no, cam.amount, 
                                                        cam.status, cam.created_at, cam.update_at, vm.vendor_name, 
                                                        tm.mode_name, 'CURRENT ACCOUNT' AS account_type, 'current_account_management' AS source_table
                                                    FROM current_account_management cam
                                                    JOIN vendor_master vm ON cam.vendor_id = vm.vendor_id
                                                    JOIN transaction_modes tm ON tm.mode_name = 'Cheque'
                                                    WHERE cam.status = 0
                                                    UNION
                                                    SELECT ams.transaction_id, ams.transaction_date, ams.vendor_id, ams.description, 
                                                        ams.transaction_type, ams.trans_mode_id, ams.cheque_no, ams.amount, 
                                                        ams.status, ams.created_at, ams.update_at, vm.vendor_name, 
                                                        tm.mode_name, 'SAVEING ACCOUNT' AS account_type, 'account_management_saveings' AS source_table
                                                    FROM account_management_saveings ams
                                                    JOIN vendor_master vm ON ams.vendor_id = vm.vendor_id
                                                    JOIN transaction_modes tm ON tm.mode_name = 'Cheque'
                                                    WHERE ams.status = 0
                                                    UNION
                                                    SELECT amp.transaction_id, amp.transaction_date, amp.vendor_id, amp.description, 
                                                        amp.transaction_type, amp.trans_mode_id, amp.cheque_no, amp.amount, 
                                                        amp.status, amp.created_at, amp.update_at, vm.vendor_name, 
                                                        tm.mode_name, 'PPF ACCOUNT' AS account_type, 'account_management_ppf' AS source_table
                                                    FROM account_management_ppf amp
                                                    JOIN vendor_master vm ON amp.vendor_id = vm.vendor_id
                                                    JOIN transaction_modes tm ON tm.mode_name = 'Cheque'
                                                    WHERE amp.status = 0
                                                    ORDER BY transaction_date");

                                                while ($payment = mysqli_fetch_array($payments)) {
                                                    $transaction_id = $payment['transaction_id'];
                                                    $cheque_no = $payment['cheque_no'];
                                                    $description = $payment['description'];
                                                    $vendor_name = $payment['vendor_name'];
                                                    $amount = $payment['amount'];
                                                    $source_table = $payment['source_table'];
                                                ?>
                                                    <tr>
                                                        <td class="text-center"><?php echo htmlspecialchars((new DateTime($payment['transaction_date']))->format('d/m/Y')); ?></td>
                                                        <td class="text-center"><?php echo htmlspecialchars(ucwords(strtolower($payment['account_type']))); ?></td>
                                                        <td style="border-left:1px solid #000;"><b><?php echo htmlspecialchars( ucwords(strtolower($payment['vendor_name'])) ); ?></b></td>
                                                        <td style="border-left:1px solid #000;" class="text-right"><?php echo htmlspecialchars($payment['amount']); ?></td>
                                                        <td style="border-left:1px solid #000;" class="text-center"><?php echo htmlspecialchars($payment['mode_name']); ?></td>
                                                        <td style="border-left:1px solid #000;" class="text-center"><?php echo htmlspecialchars($payment['cheque_no']); ?></td>
                                                        <td style="border-left:1px solid #000;" class="text-center"><?php echo htmlspecialchars(ucwords(strtolower($payment['description']))); ?></td>
                                                        <td style="border-left:1px solid #000;" class="text-center">
                                                            <?= ($payment['status'] == 1) 
                                                                ? "<span class='badge badge-success'>Approved</span>" 
                                                                : "<span class='badge badge-warning'>Processing</span>" 
                                                            ?>
                                                        </td>
                                                        <td style="border-left:1px solid #000;">
                                                            <?php if ($payment['status'] == 0) { ?>
                                                                <div class="d-flex justify-content-center">
                                                                    <form action="process_cheque_approved_return.php" method="post" onsubmit="return confirm('Are you sure to approve?\nVendor: <?= addslashes($vendor_name) ?>\nCheque No.: <?= addslashes($cheque_no) ?>\nAmount: <?= $amount ?>');">
                                                                        <input type="hidden" name="transaction_id" value="<?php echo $transaction_id; ?>">
                                                                        <input type="hidden" name="source_table" value="<?php echo $source_table; ?>">
                                                                        <button type="submit" class="border-0 bg-white" name="approved_cheque_status">
                                                                            <span class="badge badge-success">Approved</span>
                                                                        </button>
                                                                    </form>
                                                                    <form action="process_cheque_approved_return.php" method="post" onsubmit="return confirm('Are you sure to return?\nVendor: <?= addslashes($vendor_name) ?>\nCheque No.: <?= addslashes($cheque_no) ?>\nAmount: <?= $amount ?>');">
                                                                        <input type="hidden" name="transaction_id" value="<?php echo $transaction_id; ?>">
                                                                        <input type="hidden" name="source_table" value="<?php echo $source_table; ?>">
                                                                        <button type="submit" class="border-0 bg-white pl-2" name="return_cheque_status">
                                                                            <span class="badge badge-danger">Return</span>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            <?php } ?>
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

<!--=========== End PAGE CONTENT======================================================================-->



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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <!-- PAGE LEVEL PLUGINS-->
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript"></script>
    <!-- CORE SCRIPTS-->
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>

    
</body>

</html>