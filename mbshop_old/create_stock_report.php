<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

$month        = $_POST['month'] ?? date('Y-m');
$num_products = $_POST['num_products'] ?? '';
$min_amount   = $_POST['min_amount'] ?? '';
$max_amount   = $_POST['max_amount'] ?? '';
$max_qty      = $_POST['max_qty'] ?? '';

$error_message = $success_message = '';
$report_id = (int)($_GET['report_id'] ?? 0);

$rows = [];
$total_qty = $total_amount = 0;

 
 
// ======================== GENERATE PREVIEW ========================
if (isset($_POST['generate_report'])) {
    if (empty($num_products) || empty($min_amount) || empty($max_amount) || empty($max_qty)) {
        $error_message = "All fields are required.";
    } elseif ($min_amount > $max_amount) {
        $error_message = "Min amount cannot be greater than max amount.";
    } else {

        // NEW QUERY: use unit-wise purchase price from product_unit_price_master
        $sql = "SELECT 
                    pm.product_id, 
                    pm.product_name AS product, 
                    pupm.new_purchas_price AS rate, 
                    um.unit_id,
                    um.unit_name
                FROM product_master pm
                JOIN product_unit_price_master pupm 
                    ON pupm.product_id = pm.product_id
                JOIN unit_master um 
                    ON um.unit_id = pupm.unit_id
                WHERE pupm.new_purchas_price > 0
                ORDER BY RAND()
                LIMIT ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $num_products);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $details = [];
        $total_qty = $total_amount = 0.0;

        while ($row = mysqli_fetch_assoc($result)) {
            $rate = (float)$row['rate'];
            if ($rate <= 0) continue;

            $remaining = $max_amount - $total_amount;
            if ($remaining < $rate) break;

            $max_possible = min($max_qty, floor($remaining / $rate));
            if ($max_possible < 1) continue;

            $qty = rand(1, $max_possible);
            $amt = $rate * $qty;

            $total_qty    += $qty;
            $total_amount += $amt;

            $details[] = [
                'product_id' => $row['product_id'],
                'product'    => $row['product'],
                'unit_id'    => $row['unit_id'],
                'unit_name'    => $row['unit_name'] ?? '',
                'rate'       => $rate,
                'quantity'   => $qty,
                'amount'     => $amt
            ];
        }
        mysqli_stmt_close($stmt);

        if ($total_amount < $min_amount) {
            $error_message = "Could not reach minimum amount. Generated: ₹" . number_format($total_amount,2);
        } else {
            $_SESSION['preview_report'] = [
                'month'        => $month,
                'details'      => $details,
                'total_qty'    => $total_qty,
                'total_amount' => round($total_amount, 2)
            ];
            $_SESSION['preview_id'] = 'prev_' . time();
            $success_message = "Preview generated successfully! Total: ₹" . number_format($total_amount,2);
        }
    }
}

// ======================== SAVE TO DATABASE ========================
if (isset($_POST['save_report']) && isset($_SESSION['preview_report'])) {
    $data = $_SESSION['preview_report'];
    $from = date('Y-m-01', strtotime($data['month']));
    $to   = date('Y-m-t', strtotime($data['month']));

    mysqli_begin_transaction($conn);
    try {
        $q = "INSERT INTO stock_report (from_date, to_date, total_quantity, total_amount) VALUES (?, ?, ?, ?)";
        $s = mysqli_prepare($conn, $q);
        mysqli_stmt_bind_param($s, "ssdd", $from, $to, $data['total_qty'], $data['total_amount']);
        mysqli_stmt_execute($s);
        $new_id = mysqli_insert_id($conn);
        mysqli_stmt_close($s);

        $qd = "INSERT INTO stock_report_details (report_id, product_id, unit_id, rate, quantity, amount) 
               VALUES (?, ?, ?, ?, ?, ?)";
        $sd = mysqli_prepare($conn, $qd);

        foreach ($data['details'] as $d) {
            mysqli_stmt_bind_param($sd, "iidssd",
                $new_id,
                $d['product_id'],
                $d['unit_id'],
                $d['rate'],
                $d['quantity'],
                $d['amount']
            );
            mysqli_stmt_execute($sd);
        }
        mysqli_stmt_close($sd);

        mysqli_commit($conn);

        unset($_SESSION['preview_report'], $_SESSION['preview_id']);

        $success_message = "Report saved successfully!";
        header("Location: create_stock_report.php?report_id=$new_id&msg=" . urlencode($success_message));
        exit();
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_message = "Save failed: " . $e->getMessage();
    }
}

// ======================== LOAD DATA FOR TABLE ========================
if ($report_id > 0) {
    $sql = "SELECT d.product_id, p.product_name AS product, d.unit_id, d.rate, d.quantity,  d.amount 
            FROM stock_report_details d
            JOIN product_master p ON d.product_id = p.product_id
            WHERE d.report_id = ? 
            ORDER BY d.detail_id";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $report_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
    }
    mysqli_stmt_close($stmt);

    $t = mysqli_fetch_assoc(mysqli_query($conn, "SELECT total_quantity, total_amount FROM stock_report WHERE report_id = $report_id"));
    $total_qty = $t['total_quantity'] ?? 0;
    $total_amount = $t['total_amount'] ?? 0;
} elseif (isset($_SESSION['preview_report'])) {
    $rows = $_SESSION['preview_report']['details'];
    $total_qty = $_SESSION['preview_report']['total_qty'];
    $total_amount = $_SESSION['preview_report']['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Stock Report</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .table-responsive { overflow-x: auto; margin-top: 20px; }
        .btn { margin: 4px 2px; }
    </style>
    <script>
        function myFunction() { return confirm("Are you sure to delete?"); }
        function convert_data_to_upper(x) { x.value = x.value.toUpperCase(); }
    </script>
</head>

<body class="fixed-navbar">
    <div class="page-wrapper">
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
                    <li class="header-name"><h5><b>Create Stock Report</b></h5></li>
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

        <?php include 'dashboard_header.php'; ?>

        <div class="content-wrapper">
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body">

                                <?php if ($success_message): ?>
                                    <div class="alert alert-success alert-dismissible fade show">
                                        <strong><?=htmlspecialchars($success_message)?></strong>
                                        <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
                                    </div>
                                <?php endif; ?>
                                <?php if ($error_message): ?>
                                    <div class="alert alert-danger alert-dismissible fade show">
                                        <strong><?=htmlspecialchars($error_message)?></strong>
                                        <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
                                    </div>
                                <?php endif; ?>
                                <?php if ($_GET['msg'] ?? ''): ?>
                                    <div class="alert alert-success alert-dismissible fade show">
                                        <strong><?=htmlspecialchars($_GET['msg'])?></strong>
                                        <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
                                    </div>
                                <?php endif; ?>

                                <form action="" method="post" class="row">
                                    <div class="col-sm-2 form-group">
                                        <label>Select Month:</label>
                                        <input type="month" name="month" value="<?=htmlspecialchars($month)?>" class="form-control" required>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label>Number of Products:</label>
                                        <input type="number" name="num_products" value="<?=htmlspecialchars($num_products)?>" min="1" class="form-control" required>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label>Min Total Amount (Rs.):</label>
                                        <input type="number" step="0.01" name="min_amount" value="<?=htmlspecialchars($min_amount)?>" class="form-control" required>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label>Max Total Amount (Rs.):</label>
                                        <input type="number" step="0.01" name="max_amount" value="<?=htmlspecialchars($max_amount)?>" class="form-control" required>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label>Max Quantity (Pcs.):</label>
                                        <input type="number" name="max_qty" value="<?=htmlspecialchars($max_qty)?>" min="1" class="form-control" required>
                                    </div>
                                    <div class="col-sm-2 form-group">
                                        <label> </label>
                                        <div>
                                            <button type="submit" name="generate_report" class="btn btn-primary">Generate</button>

                                            <?php if (isset($_SESSION['preview_report'])): ?>
                                                <button type="submit" name="save_report" class="btn btn-success">Save</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead>
                                            <tr>
                                                <th>SL.NO</th>
                                                <th>PRODUCT NAME</th>
                                                <th class="text-center">Unit</th>
                                                <th class="text-right">RATE (Rs.)</th>
                                                <th class="text-center">QUANTITY</th>
                                                <th class="text-right">AMOUNT (Rs.)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($rows)): $sl=0; foreach($rows as $row): $sl++; ?>
                                            <tr>
                                                <td><?= $sl ?></td>
                                                <td><?= htmlspecialchars($row['product']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['unit_name']) ?></td>
                                                <td class="text-right"><?= number_format($row['rate'],2) ?></td>
                                                <td class="text-center"><?= $row['quantity'] ?></td>
                                                <td class="text-right"><?= number_format($row['amount'],2) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <tr class="table-info font-weight-bold">
                                                <td colspan="3" class="text-right">TOTAL</td>
                                                <td class="text-center"><?= $total_qty ?></td>
                                                <td></td>
                                                <td class="text-right">₹<?= number_format($total_amount,2) ?></td>
                                            </tr>
                                            <?php else: ?>
                                            <tr><td colspan="6" class="text-center text-muted">Click "Generate Report" to see data</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'dashboard_footer.php'; ?>
        </div>
    </div>

    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js"></script>
    <script src="dashboard-source/assets/vendors/popper.js/dist/umd/popper.min.js"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/vendors/chart.js/dist/Chart.min.js"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.min.js"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-world-mill-en.js"></script>
    <script src="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-us-aea-en.js"></script>
    <script src="dashboard-source/assets/js/app.min.js"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>