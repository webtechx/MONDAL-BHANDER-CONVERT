<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

/* ===============================
   SEARCH CONDITION
=============================== */
$where = " WHERE 1 ";

if (isset($_POST['Search'])) {

    if (!empty($_POST['product_id'])) {
        $product_id = (int)$_POST['product_id'];
        $where .= " AND psl.product_id = '$product_id' ";
    }

    if (!empty($_POST['unit_id'])) {
        $unit_id = (int)$_POST['unit_id'];
        $where .= " AND psl.unit_id = '$unit_id' ";
    }

    if (!empty($_POST['from_date'])) {
        $from_date = date('Y-m-d', strtotime($_POST['from_date']));
        $where .= " AND DATE(psl.created_at) >= '$from_date' ";
    }

    if (!empty($_POST['to_date'])) {
        $to_date = date('Y-m-d', strtotime($_POST['to_date']));
        $where .= " AND DATE(psl.created_at) <= '$to_date' ";
    }
} else {
    // Default: Show last 30 days if no search performed yet
    $default_from = date('Y-m-d', strtotime('-30 days'));
    $default_to = date('Y-m-d');
    $where .= " AND DATE(psl.created_at) >= '$default_from' AND DATE(psl.created_at) <= '$default_to' ";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Ledger</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <!-- GLOBAL STYLES -->
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <!-- PLUGINS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <!-- THEME STYLES -->
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
</head>

<body class="fixed-navbar">
    <div class="page-wrapper">
        <!-- HEADER -->
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html">
                    <span class="brand">Mondal Bhander</span>
                    <span class="brand-mini">M</span>
                </a>
            </div>
            <div class="flexbox flex-1">
                <ul class="nav navbar-toolbar">
                    <li><a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a></li>
                    <li class="header-name"><h5><b>Stock Ledger</b></h5></li>
                </ul>
                <ul class="nav navbar-toolbar">
                    <li class="dropdown dropdown-user">
                        <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                            <img src="dashboard-source/assets/img/admin-avatar.png" />
                            <span>Admin</span><i class="fa fa-angle-down m-l-5"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="logout"><i class="fa fa-power-off"></i>Logout</a>
                        </ul>
                    </li>
                </ul>
            </div>
        </header>
        <!-- END HEADER -->

        <?php include 'dashboard_header.php'; ?>

        <div class="content-wrapper">
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body">
                                <?php
                                if (isset($_GET["succ"])) {
                                    echo '<div class="alert alert-success alert-dismissible fade show"><strong>' . $_GET["succ"] . '</strong></div>';
                                }
                                if (isset($_GET["err"])) {
                                    echo '<div class="alert alert-danger alert-dismissible fade show"><strong>' . $_GET["err"] . '</strong></div>';
                                }
                                ?>

                                <form action="" method="post">
                                    <div class="row">
                                        <div class="col-sm-3 form-group">
                                            <label><b>Product</b></label>
                                            <select name="product_id" class="form-control product_id">
                                                <option value="">All Products</option>
                                                <?php
                                                $selected_product = $_POST['product_id'] ?? '';
                                                $p = mysqli_query($conn, "SELECT product_id, product_name FROM product_master ORDER BY product_name");
                                                while ($pr = mysqli_fetch_assoc($p)) {
                                                    $sel = ($selected_product == $pr['product_id']) ? 'selected' : '';
                                                    echo "<option value='{$pr['product_id']}' $sel>{$pr['product_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div class="col-sm-2 form-group">
                                            <label><b>Unit</b></label>
                                            <select name="unit_id" class="form-control unit_id">
                                                <option value="">All Units</option>
                                            </select>
                                        </div>

                                        <div class="col-sm-2 form-group">
                                            <label><b>From Date</b></label>
                                            <input type="date" name="from_date" class="form-control" 
                                                   value="<?= $_POST['from_date'] ?? date('Y-m-d', strtotime('-30 days')) ?>">
                                        </div>

                                        <div class="col-sm-2 form-group">
                                            <label><b>To Date</b></label>
                                            <input type="date" name="to_date" class="form-control" 
                                                   value="<?= $_POST['to_date'] ?? date('Y-m-d') ?>">
                                        </div>

                                        <div class="col-sm-1 form-group">
                                            <label>&nbsp;</label>
                                            <button class="btn btn-success btn-block" name="Search" type="submit">Search</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Stock Ledger Report</div>
                                <div class="ibox-tools"><a class="ibox-collapse"><i class="fa fa-minus"></i></a></div>
                            </div>
                            <div class="ibox-body">
                                <table class="table table-bordered table-sm">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th>Reference Type</th>
                                            <th>Reference ID</th>
                                            <th class="text-right">In Qty</th>
                                            <th class="text-right">Out Qty</th>
                                            <th class="text-right">Balance Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $sql = "
                                        SELECT 
                                            psl.product_id,
                                            psl.unit_id,
                                            psl.ref_type,
                                            psl.ref_id,
                                            psl.in_qty,
                                            psl.out_qty,
                                            psl.balance_qty,
                                            psl.created_at,
                                            pm.product_name,
                                            um.unit_name
                                        FROM product_stock_ledger psl
                                        LEFT JOIN product_master pm ON pm.product_id = psl.product_id
                                        LEFT JOIN unit_master um ON um.unit_id = psl.unit_id
                                        $where
                                        ORDER BY psl.created_at DESC
                                    ";

                                    $q = mysqli_query($conn, $sql);
                                    $i = 1;
                                    $total_in = 0;
                                    $total_out = 0;

                                    if ($q && mysqli_num_rows($q) > 0) {
                                        while ($row = mysqli_fetch_assoc($q)) {
                                            $total_in += $row['in_qty'];
                                            $total_out += $row['out_qty'];
                                    ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                                            <td><?= htmlspecialchars($row['unit_name']) ?></td>
                                            <td><?= htmlspecialchars($row['ref_type']) ?></td>
                                            <td><?= htmlspecialchars($row['ref_id']) ?></td>
                                            <td class="text-right"><?= round($row['in_qty'], 2) ?></td>
                                            <td class="text-right"><?= round($row['out_qty'], 2) ?></td>
                                            <td class="text-right"><?= round($row['balance_qty'], 2) ?></td>
                                        </tr>
                                    <?php
                                        }
                                    } else {
                                        echo "<tr><td colspan='9' class='text-center text-muted'>No ledger data found</td></tr>";
                                    }
                                    ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-info text-white font-weight-bold">
                                            <td colspan="6" class="text-right"><strong>Total:</strong></td>
                                            <td class="text-right"><strong><?= round($total_in, 2) ?></strong></td>
                                            <td class="text-right"><strong><?= round($total_out, 2) ?></strong></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include 'dashboard_footer.php'; ?>
    </div>

    <!-- BACKDROPS -->
    <div class="sidenav-backdrop backdrop"></div>
    <div class="preloader-backdrop"><div class="page-preloader">Loading</div></div>

    <!-- CORE PLUGINS -->
    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js"></script>
    <script src="dashboard-source/assets/vendors/popper.js/dist/umd/popper.min.js"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/js/app.min.js"></script>

    <script>
    $(document).ready(function () {
        $('.product_id').select2({
            placeholder: "All Products",
            allowClear: true,
            width: '100%'
        });

        $('.unit_id').select2({
            placeholder: "All Units",
            allowClear: true,
            width: '100%'
        });

        let selectedProduct = "<?= $_POST['product_id'] ?? '' ?>";
        let selectedUnit    = "<?= $_POST['unit_id'] ?? '' ?>";

        function loadUnits(productId, preselectUnit = '') {
            let unitSelect = $('.unit_id');
            unitSelect.html('<option value="">Loading...</option>').prop('disabled', true);

            if (!productId) {
                unitSelect.html('<option value="">All Units</option>').prop('disabled', false);
                return;
            }

            $.ajax({
                url: 'ajax_get_unit_rate.php',
                type: 'GET',
                dataType: 'json',
                data: { product_id: productId },
                success: function (res) {
                    unitSelect.empty().append('<option value="">All Units</option>').prop('disabled', false);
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

        $('.product_id').on('change', function () {
            loadUnits($(this).val());
        });

        if (selectedProduct) {
            loadUnits(selectedProduct, selectedUnit);
        }
    });
    </script>
</body>
</html>