<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Initialize variables
$month = isset($_POST['month']) ? $_POST['month'] : date('Y-m'); // Default to current year-month
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($month)) {
    // Extract year and month for filtering
    $year_month = $month . '-01'; // Assuming first day of the month for filtering
}

if (isset($_POST['delete_report'])) {
    $report_id = mysqli_real_escape_string($conn, $_POST['report_id']);
    
    // Delete from stock_report_details first
    $delete_details_sql = "DELETE FROM stock_report_details WHERE report_id = '$report_id'";
    $result_details = mysqli_query($conn, $delete_details_sql);
    
    if ($result_details) {
        // Then delete from stock_report
        $delete_sql = "DELETE FROM stock_report WHERE report_id = '$report_id'";
        $result_report = mysqli_query($conn, $delete_sql);
        
        if ($result_report) {
            $success_message = "Stock report deleted successfully.";
        } else {
            $error_message = "Error deleting stock report: " . mysqli_error($conn);
        }
    } else {
        $error_message = "Error deleting stock report details: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Report History</title>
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
        .table-responsive {
            overflow-x: auto;
        }
        .signature {
            margin-top: 40px;
            text-align: right;
            font-size: 14px;
        }
        .error {
            color: red;
            text-align: center;
            font-size: 14px;
        }
        .success {
            color: green;
            text-align: center;
            font-size: 14px;
        }
    </style>
    <script>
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
                        <h5><b>Stock Report History</b></h5>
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
                                if (!empty($success_message)) {
                                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>' . htmlspecialchars($success_message) . '</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                          </div>';
                                }
                                if (!empty($error_message)) {
                                    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <strong>' . htmlspecialchars($error_message) . '</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                          </div>';
                                }
                                if (isset($_GET["msg"])) {
                                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>' . htmlspecialchars($_GET["msg"]) . '</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                          </div>';
                                }
                                ?>
                                <form action="" method="post">
                                    <div class="row">
                                        <div class="col-sm-2 form-group">
                                            <label for="month">Select Month:</label>
                                            <input type="month" id="month" name="month" value="<?php echo htmlspecialchars($month); ?>" class="form-control" required>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label> </label>
                                            <div>
                                                <button type="submit" class="btn btn-primary">Search</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>

                                <!-- Table for stock report -->
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead>
                                            <tr>
                                                <th>Report Date</th>
                                                <th>From Date - To Date</th>
                                                <th>Month</th>
                                                <th class="text-center">Total Quantity</th>
                                                <th class="text-right">Total Amount</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Prepare SQL query
                                            $sql = "SELECT report_id, report_date, from_date, to_date, total_quantity, total_amount 
                                                    FROM stock_report";
                                            if (!empty($month)) {
                                                $month = mysqli_real_escape_string($conn, $month);
                                                $sql .= " WHERE DATE_FORMAT(report_date, '%Y-%m') = '$month'";
                                            }
                                            $sql .= " ORDER BY report_date DESC";

                                            $result = mysqli_query($conn, $sql);

                                            if (!$result) {
                                                echo "<tr><td colspan='6' class='error'>Error executing query: " . mysqli_error($conn) . "</td></tr>";
                                            } else if (mysqli_num_rows($result) == 0) {
                                                echo "<tr><td colspan='6' class='error'>No stock report data found for the selected month.</td></tr>";
                                            } else {
                                                while ($row = mysqli_fetch_assoc($result)) {
                                            ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($row['report_date']))); ?></td>
                                                    <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($row['from_date']))); ?> - <?php echo htmlspecialchars(date('d/m/Y', strtotime($row['to_date']))); ?></td>
                                                    <td><?php echo htmlspecialchars(date('F Y', strtotime($row['report_date']))); ?></td>
                                                    <td class="text-center"><?php echo htmlspecialchars($row['total_quantity']); ?></td>
                                                    <td class="text-right"><?php echo htmlspecialchars(number_format($row['total_amount'], 2, '.', '')); ?></td>
                                                    <td>
                                                        <form action="" method="post">
                                                            <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($row['report_id']); ?>">
                                                            <a href="print_stock_management_report.php?report_id=<?php echo htmlspecialchars($row['report_id']); ?>" class="btn btn-warning btn-sm" title="Print" target="_blank">
                                                                <i class="fa fa-print"></i>
                                                            </a>
                                                            <button type="submit" name="delete_report" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this report?');">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php
                                                }
                                            }
                                            mysqli_free_result($result);
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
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
    <script src="dashboard-source/assets/venders/jvectormap/jquery-jvectormap-2.0.3.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/venders/jvectormap/jquery-jvectormap-world-mill-en.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/venders/jvectormap/jquery-jvectormap-us-aea-en.js" type="text/javascript"></script>
    <!-- CORE SCRIPTS-->
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js" type="text/javascript"></script>
</body>
</html>
<?php
// Close database connection
mysqli_close($conn);
?>