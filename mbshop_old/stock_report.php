<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");


/* ===============================
   🔴 SEARCH CONDITION (ADDED)
=============================== */
$where = " WHERE 1 ";

if (isset($_POST['Search'])) {

    if (!empty($_POST['product_id'])) {
        $product_id = (int) $_POST['product_id'];
        $where .= " AND ps.product_id = '$product_id' ";
    }

    if (!empty($_POST['unit_id'])) {
        $unit_id = (int) $_POST['unit_id'];
        $where .= " AND ps.unit_id = '$unit_id' ";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Stock Report</title>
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
                        <h5><b>Vendor Master</b></h5>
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

        <!--=========== Start Vendor Details===============================-->
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body">
                            <?php
                            if(isset($_GET["succ"]))
                            {
                                echo 
                                '<div id="timeout_message" class="alert alert-success alert-dismissible fade show" role="alert" >
                                    <strong>' . $_GET["succ"] . '</strong>
                                </div>';
                            }
                            if(isset($_GET["err"]))
                            {
                                echo 
                                '<div id="timeout_message" class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <strong>' . $_GET["err"] . '</strong>
                                </div>';
                            }
                            ?>

                                <form action="" method="post" enctype="multipart/form-data">
                                    <div class="row">
                                       
                                        <div class="col-sm-4 form-group">
                                            <label class="col-sm-1 col-form-label"><b>Product</b></label>
                                            <select name="product_id" class="form-control product_id">
                                                <option value="">Choose</option>
                                                <?php
                                                $selected_product = $_POST['product_id'] ?? '';

                                                $p = mysqli_query($conn,"SELECT product_id, product_name FROM product_master ORDER BY product_name");
                                                while($pr = mysqli_fetch_assoc($p)){
                                                    $sel = ($selected_product == $pr['product_id']) ? 'selected' : '';
                                                    echo "<option value='{$pr['product_id']}' $sel>{$pr['product_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        

                                         <div class="col-sm-3 form-group">
                                            <label class="col-sm-1 col-form-label"><b>Unit</b></label>
                                            <select name="unit_id" class="form-control unit_id" >
                                                <option value="">Choose</option>
                                            </select>
                                         </div>
                                       

                                        <div class="col-sm-1 form-group">
                                            <label>&nbsp;</label>
                                            <div>
                                                    <button class="btn btn-success" name="Search" type="submit">Search</button>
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
                                <div class="ibox-title">Current Stock Report</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">

                            <table class="table table-bordered table-sm">
                                 <thead class="bg-primary text-white">
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th class="text-center">Unit</th>
                                        <th class="text-right">Available Qty</th>
                                        <th class="text-right">Last Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $sql = "
                                SELECT 
                                    ps.product_id,
                                    ps.unit_id,
                                    ps.available_qty,
                                    ps.last_updated,
                                    pm.product_name,
                                    um.unit_name
                                FROM product_stock ps
                                LEFT JOIN product_master pm ON pm.product_id = ps.product_id
                                LEFT JOIN unit_master um ON um.unit_id = ps.unit_id
                                $where
                                ORDER BY pm.product_name
                            ";

                                $q = mysqli_query($conn, $sql);
                                $i = 1;

                                if ($q && mysqli_num_rows($q) > 0) {
                                    while ($row = mysqli_fetch_assoc($q)) {
                                ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                                        <td class="text-center"><?= htmlspecialchars($row['unit_name']) ?></td>
                                        <td class="text-right" ><?= number_format($row['available_qty'], 2) ?></td>
                                        <td class="text-right"><?= date('d-m-Y H:i', strtotime($row['last_updated'])) ?></td>
                                    </tr>
                                <?php
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center text-muted'>No stock data found</td></tr>";
                                }
                                ?>
                                </tbody>
                                 <?php
                                    // Calculate total available quantity using the same WHERE condition
                                    $sum_sql = "
                                        SELECT SUM(ps.available_qty) AS total_qty
                                        FROM product_stock ps
                                        LEFT JOIN product_master pm ON pm.product_id = ps.product_id
                                        LEFT JOIN unit_master um ON um.unit_id = ps.unit_id
                                        $where
                                    ";

                                    $sum_result = mysqli_query($conn, $sum_sql);
                                    $sum_row = mysqli_fetch_assoc($sum_result);
                                    $total_qty = $sum_row['total_qty'] ?? 0;
                                    ?>
                                <tfoot>
                                    <tr class="bg-info text-white font-weight-bold">
                                        <td colspan="3" class="text-right">Total Available Qty:</td>
                                        <td class="text-right"><?= number_format($total_qty, 2) ?></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <!--=========== End Vendor Details===============================-->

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
$(document).ready(function () {
    $('.product_id').select2({
        placeholder: "Select Product",
        allowClear: true,
        width: '100%'
    });
});
</script>

<script>
$(document).ready(function () {
    $('.product_id').select2({
        placeholder: "Select Product",
        allowClear: true,
        width: '100%'
    });

    $('.unit_id').select2({
        placeholder: "Select Unit",
        allowClear: true,
        width: '100%'
    });

    let selectedProduct = "<?= $_POST['product_id'] ?? '' ?>";
    let selectedUnit    = "<?= $_POST['unit_id'] ?? '' ?>";

    function loadUnits(productId, preselectUnit = '') {
        let unitSelect = $('.unit_id');
        unitSelect.html('<option value="">Loading...</option>').prop('disabled', true);

        if (!productId) {
            unitSelect.html('<option value="">Choose</option>').prop('disabled', false);
            return;
        }

        $.ajax({
            url: 'ajax_get_unit_rate.php',
            type: 'GET',
            dataType: 'json',
            data: { product_id: productId },
            success: function (res) {
                unitSelect.empty().append('<option value="">Choose</option>').prop('disabled', false);

                if (res.success && res.units.length > 0) {
                    $.each(res.units, function (i, unit) {
                        let selected = (preselectUnit == unit.unit_id) ? 'selected' : '';
                        unitSelect.append(`<option value="${unit.unit_id}" ${selected}>${unit.unit_name}</option>`);
                    });
                }
            },
            error: function() {
                unitSelect.html('<option value="">Error loading</option>').prop('disabled', false);
            }
        });
    }

    // Load units on product change
    $('.product_id').on('change', function () {
        loadUnits($(this).val());
    });

    // Initial load if product is pre-selected after search
    if (selectedProduct) {
        loadUnits(selectedProduct, selectedUnit);
    }
});
</script>

</body>
</html>