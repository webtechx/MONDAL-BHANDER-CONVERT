```php
<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Initialize variables
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_stock'])) {
    if (!empty($_POST['selected_products'])) {
        $selected_products = $_POST['selected_products'];
        
        // Escape and prepare product IDs for the query
        $product_ids = array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $selected_products);
        $product_ids_str = implode(',', $product_ids);
        
        // Update add_stock to 1 for selected products
        $update_sql = "UPDATE product_master SET add_stock = 1 WHERE product_id IN ($product_ids_str)";
        $result = mysqli_query($conn, $update_sql);
        
        if ($result) {
            $success_message = "Selected products added to stock successfully.";
        } else {
            $error_message = "Error adding products to stock: " . mysqli_error($conn);
        }
    } else {
        $error_message = "No products selected.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stock</title>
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
        .floating-save-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: bold;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 50px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .floating-save-btn:hover {
            background-color: #0056b3;
            transform: scale(1.05);
        }
        .floating-save-btn i {
            margin-right: 5px;
        }
    </style>
    <script>
        function toggleSelectAll(source) {
            checkboxes = document.getElementsByName('selected_products[]');
            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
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
                        <h5><b>Manage Stock</b></h5>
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
                                ?>
                                <form action="" method="post" id="stockForm">
                                    <!-- Floating Save Button -->
                                    <button type="submit" name="submit_stock" class="floating-save-btn mt-5">
                                        <i class="fa fa-save"></i> Save
                                    </button>
                                    <!-- Table for product master -->
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                                <tr>
                                                    <th><input type="checkbox" onclick="toggleSelectAll(this)" title="Select All"></th>
                                                    <th>Product</th>
                               
                                                    <th>Product Name</th>
                            
                                                    <th>Unit</th>
                                                    <th>MRP</th>
                                                    <th>Wholesale Price</th>
                                                    <th>Old Purchase Price</th>
                                                    <th>New Purchase Price</th>
                                                    <th>Sales Price</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Prepare SQL query to fetch products where add_stock is NULL
                                                $sql = "SELECT product_id, product_barcode_no, product_name, product_shot_name, unit_name, 
                                                        product_mrp, whole_sale_price, old_purchas_price, new_purchas_price, sales_price 
                                                        FROM product_master 
                                                         LEFT JOIN unit_master ON product_master.unit_id = unit_master.unit_id
                                                        WHERE add_stock IS NULL 
                                                        ORDER BY product_id ASC";
                                                
                                                $result = mysqli_query($conn, $sql);

                                                if (!$result) {
                                                    echo "<tr><td colspan='11' class='error'>Error executing query: " . mysqli_error($conn) . "</td></tr>";
                                                } else if (mysqli_num_rows($result) == 0) {
                                                    echo "<tr><td colspan='11' class='error'>No products available to add to stock.</td></tr>";
                                                } else {
                                                    while ($row = mysqli_fetch_assoc($result)) {
                                                ?>
                                                    <tr>
                                                        <td><input type="checkbox" name="selected_products[]" value="<?php echo htmlspecialchars($row['product_id']); ?>"></td>
                                                        <td><?php echo htmlspecialchars($row['product_id']); ?></td>
                                                       
                                                        <td><?php echo htmlspecialchars($row['product_name']); ?></td>

                                                        <td><?php echo htmlspecialchars($row['unit_name']); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($row['product_mrp'], 2, '.', '')); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($row['whole_sale_price'], 2, '.', '')); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($row['old_purchas_price'], 2, '.', '')); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($row['new_purchas_price'], 2, '.', '')); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($row['sales_price'], 2, '.', '')); ?></td>
                                                    </tr>
                                                <?php
                                                    }
                                                }
                                                mysqli_free_result($result);
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </form>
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
```