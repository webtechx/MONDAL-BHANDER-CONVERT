<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Enable error logging for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Processing cc_loan_management.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CC Loan Management Report</title>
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
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .ibox-head, .ibox-title {
                background-color: transparent !important;
                color: #000 !important;
            }
            .table thead {
                background-color: #007bff !important;
                color: #fff !important;
            }
        }
        .loan-issue-row {
            background-color: #e0f7fa;
        }
    </style>
</head>

<body class="fixed-navbar">
    <div class="page-wrapper">
        <!-- START HEADER-->
        <header class="header no-print">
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
                        <h5><b>CC Loan Management Report</b></h5>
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
        <!-- Nav header side =========================================-->
        <?php include 'dashboard_header.php'; ?>
        <!-- Nav header side =========================================-->

        <!--=====================================-->
        <div class="content-wrapper">
            <!--=====================================-->

            <!--=========== Start CC Loan Management Report===============================-->
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body no-print">
                                <?php
                                if (isset($_GET["msg"])) {
                                    $msg = htmlspecialchars($_GET["msg"]);
                                    $alert_class = strpos($msg, "Error") === false ? "alert-success" : "alert-danger";
                                    echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">
                                        <strong>' . $msg . '</strong>
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </div>';
                                }
                                ?>
                                <form action="" method="GET">
                                    <div class="row">
                                        <div class="col-sm-2 form-group">
                                            <label><b>From Date</b></label>
                                            <input class="form-control" type="date" name="from_date" value="<?= isset($_REQUEST['from_date']) ? htmlspecialchars($_REQUEST['from_date']) : ''; ?>" required>
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b>To Date</b></label>
                                            <input class="form-control" type="date" name="to_date" value="<?= isset($_REQUEST['to_date']) ? htmlspecialchars($_REQUEST['to_date']) : ''; ?>" required>
                                        </div>
                                        <div class="col-sm-1 pl-0 form-group">
                                            <label>&nbsp;</label>
                                            <button class="btn btn-primary w-100" name="search" type="submit">Search</button>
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
                                <div class="ibox-title">CC Loan Transactions</div>
                                <div class="ibox-tools no-print">
                                    <button class="btn btn-primary btn-sm" <?php echo (!isset($_REQUEST['from_date']) || !isset($_REQUEST['to_date'])) ? "disabled" : ""; ?> 
                                        onclick="window.open('cc_loan_management_report_excel.php?from_date=<?= isset($_REQUEST['from_date']) ? urlencode($_REQUEST['from_date']) : ''; ?>&to_date=<?= isset($_REQUEST['to_date']) ? urlencode($_REQUEST['to_date']) : ''; ?>', '_blank')">
                                        <i class="fa fa-file-excel-o"></i> Export to Excel
                                    </button>
                                    <button class="btn btn-secondary btn-sm" <?php echo (!isset($_REQUEST['from_date']) || !isset($_REQUEST['to_date'])) ? "disabled" : ""; ?>
                                        onclick="window.open('cc_loan_management_report_print.php?from_date=<?= isset($_REQUEST['from_date']) ? urlencode($_REQUEST['from_date']) : ''; ?>&to_date=<?= isset($_REQUEST['to_date']) ? urlencode($_REQUEST['to_date']) : ''; ?>', '_blank')">
                                        <i class="fa fa-print"></i> Print
                                    </button>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table class="table" id="loanTable">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th style="border-right: 1px solid #fff;border-left: 1px solid #fff;">Tnx Date</th>
                                            <th style="border-right: 1px solid #fff;">Description</th>
                                            <th width="100" style="border-right: 1px solid #fff;" class="text-center pr-2">Mode</th>
                                            <th width="120" class="text-center pr-2" style="border-right: 1px solid #fff;border-left: 1px solid #fff;">Debit</th>
                                            <th width="120" class="text-center pr-2" style="border-right: 1px solid #fff;">Credit</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $total_debit_amount = $total_credit_amount = 0;

                                        // Query for cc_loan_limit (latest record)
                                        $sql_loan = "SELECT transaction_date, 
                                                            CONCAT(description, ' - ', FORMAT(loan_amount_issue, 2)) AS description, 
                                                            '' AS mode_name, 
                                                            CASE WHEN transaction_type = 'Debit' THEN loan_amount_issue ELSE 0 END AS debit_amount, 
                                                            CASE WHEN transaction_type = 'Credit' THEN loan_amount_issue ELSE 0 END AS credit_amount, 
                                                            NULL AS status 
                                                     FROM cc_loan_limit";
                                        $params_loan = [];
                                        if (isset($_REQUEST['search']) && !empty($_REQUEST['from_date']) && !empty($_REQUEST['to_date'])) {
                                            $from_date = $_REQUEST['from_date'];
                                            $to_date = $_REQUEST['to_date'];
                                            $sql_loan .= " WHERE transaction_date >= ? AND transaction_date <= ?";
                                            $params_loan[] = $from_date;
                                            $params_loan[] = $to_date;
                                        }
                                        else {
                                            $sql_loan .= " WHERE 1=0"; // No results if no date range
                                        }
                                        $sql_loan .= " ORDER BY id DESC LIMIT 1";
                                        error_log("Loan Query: $sql_loan");
                                        error_log("Loan Params: " . json_encode($params_loan));

                                        $stmt_loan = $conn->prepare($sql_loan);
                                        if (!$stmt_loan) {
                                            error_log("Loan Prepare failed: " . $conn->error);
                                            die("Loan Prepare failed: " . $conn->error);
                                        }
                                        if ($params_loan) {
                                            $stmt_loan->bind_param(str_repeat('s', count($params_loan)), ...$params_loan);
                                        }
                                        if (!$stmt_loan->execute()) {
                                            error_log("Loan Execute failed: " . $stmt_loan->error);
                                            die("Loan Execute failed: " . $stmt_loan->error);
                                        }
                                        $query_loan = $stmt_loan->get_result();

                                        // Display cc_loan_limit row (but exclude from totals)
                                        if ($loan_row = $query_loan->fetch_assoc()) {
                                        ?>
                                            <tr class="loan-issue-row">
                                                <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?= date('d/m/Y', strtotime($loan_row['transaction_date'])); ?></td>
                                                <td style="border-right: 1px solid gray;"><b><?= htmlspecialchars($loan_row['description']); ?></b></td>
                                                <td style="border-right: 1px solid gray;" class="text-center pr-2"><?= htmlspecialchars($loan_row['mode_name']); ?></td>
                                                <td class="text-right pr-2" style="border-right: 1px solid gray;"><?= number_format($loan_row['debit_amount'], 2, '.', ''); ?></td>
                                                <td class="text-right pr-2" style="border-right: 1px solid gray;"><?= number_format($loan_row['credit_amount'], 2, '.', ''); ?></td>
                                                <td class="text-center"><span class="badge badge-info">N/A</span></td>
                                            </tr>
                                        <?php
                                        }

                                        // Query for cc_loan_management
                                        $sql_mgmt = "SELECT clm.transaction_date, 
                                                            CONCAT(COALESCE(vm.vendor_name, 'N/A'), 
                                                                   IF(clm.cheque_no != '', CONCAT(' / Cheque No. : ', clm.cheque_no), ''), 
                                                                   ' / ', clm.description) AS description, 
                                                            COALESCE(tm.mode_name, 'N/A') AS mode_name, 
                                                            CASE WHEN clm.transaction_type = 'Debit' THEN clm.amount ELSE 0 END AS debit_amount, 
                                                            CASE WHEN clm.transaction_type = 'Credit' THEN clm.amount ELSE 0 END AS credit_amount, 
                                                            clm.status 
                                                     FROM cc_loan_management clm 
                                                     LEFT JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id  
                                                     LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id";
                                        $params_mgmt = [];
                                        if (isset($_REQUEST['search']) && !empty($_REQUEST['from_date']) && !empty($_REQUEST['to_date'])) {
                                            $sql_mgmt .= " WHERE clm.transaction_date >= ? AND clm.transaction_date <= ?";
                                            $params_mgmt[] = $from_date;
                                            $params_mgmt[] = $to_date;
                                        } else {
                                            $sql_mgmt .= " WHERE 1=0"; // No results if no date range
                                        }
                                        $sql_mgmt .= " ORDER BY clm.transaction_date, clm.transaction_id";
                                        error_log("Management Query: $sql_mgmt");
                                        error_log("Management Params: " . json_encode($params_mgmt));

                                        $stmt_mgmt = $conn->prepare($sql_mgmt);
                                        if (!$stmt_mgmt) {
                                            error_log("Management Prepare failed: " . $conn->error);
                                            die("Management Prepare failed: " . $conn->error);
                                        }
                                        if ($params_mgmt) {
                                            $stmt_mgmt->bind_param(str_repeat('s', count($params_mgmt)), ...$params_mgmt);
                                        }
                                        if (!$stmt_mgmt->execute()) {
                                            error_log("Management Execute failed: " . $stmt_mgmt->error);
                                            die("Management Execute failed: " . $stmt_mgmt->error);
                                        }
                                        $query_mgmt = $stmt_mgmt->get_result();

                                        // Display cc_loan_management rows
                                        if ($query_mgmt->num_rows === 0 && !$query_loan->num_rows) {
                                            echo '<tr><td colspan="6" class="text-center">No transactions found for the selected date range.</td></tr>';
                                        } else {
                                            while ($prd = $query_mgmt->fetch_assoc()) {
                                                // Include debits in total
                                                if ($prd['debit_amount'] > 0 && $prd['status'] != 2) {
                                                    $total_debit_amount += $prd['debit_amount'];
                                                }
                                                // Include credits in total
                                                if ($prd['credit_amount'] > 0) {
                                                    $total_credit_amount += $prd['credit_amount'];
                                                }
                                        ?>
                                                <tr>
                                                    <td style="border-right: 1px solid gray;border-left: 1px solid gray;"><?= date('d/m/Y', strtotime($prd['transaction_date'])); ?></td>
                                                    <td style="border-right: 1px solid gray;"><b><?= htmlspecialchars($prd['description']); ?></b></td>
                                                    <td style="border-right: 1px solid gray;" class="text-center pr-2"><?= htmlspecialchars($prd['mode_name']); ?></td>
                                                    <td class="text-right pr-2" style="border-right: 1px solid gray;"><?= number_format($prd['debit_amount'], 2, '.', ''); ?></td>
                                                    <td class="text-right pr-2" style="border-right: 1px solid gray;"><?= number_format($prd['credit_amount'], 2, '.', ''); ?></td>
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
                                                </tr>
                                        <?php
                                            }
                                        }
                                        ?>
                                    </tbody>
                                    <tfoot class="bg-primary text-white">
                                        <tr>
                                            <th></th><th></th>
                                            <th class="text-right pr-2" style="border-right: 1px solid #fff;">Total</th>
                                            <th class="text-right pr-2" style="border-right: 1px solid #fff;"><?= number_format($total_debit_amount, 2, '.', ''); ?></th>
                                            <th class="text-right pr-2" style="border-right: 1px solid #fff;"><?= number_format($total_credit_amount, 2, '.', ''); ?></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--=========== End CC Loan Management Report===============================-->

            <!--=====================================-->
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
        <!-- TableExport Plugin -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js" type="text/javascript"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js" type="text/javascript"></script>
        <!-- CORE SCRIPTS-->
        <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
        <!-- PAGE LEVEL SCRIPTS-->
        <script src="dashboard-source/assets/js/scripts/dashboard_1_demo.js" type="text/javascript"></script>
        <!-- Client-side date validation -->
        <script>
            $(document).ready(function () {
                $('form').on('submit', function (e) {
                    var fromDate = $('input[name="from_date"]').val();
                    var toDate = $('input[name="to_date"]').val();
                    if (!fromDate || !toDate) {
                        alert('Both From Date and To Date are required');
                        e.preventDefault();
                    } else if (fromDate > toDate) {
                        alert('To Date must be after From Date');
                        e.preventDefault();
                    }
                });
            });
        </script>
    </body>
</html>