<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// DELETE PRODUCT CATEGORY
if (isset($_POST['delete'])) {
    $product_category_id = (int)$_POST['product_category_id'];

    // EXTRA SAFETY: Don't allow delete if any product uses this category
    $chk = mysqli_query($conn, "SELECT 1 FROM product_master WHERE product_category_id = '$product_category_id' LIMIT 1");
    if (mysqli_num_rows($chk) > 0) {
        header("location:product_category?err=Cannot delete. Category is already used in one or more products.");
        exit;
    }

    $query = mysqli_query($conn, "DELETE FROM product_category WHERE product_category_id='$product_category_id'");
    if ($query) {
        header("location:product_category?err=Successfully deleted");
    } else {
        header("location:product_category?err=" . mysqli_error($conn));
    }
    exit;
}

// INSERT PRODUCT CATEGORY
if (isset($_POST['submit'])) { 
    $product_category_name = trim($_POST['product_category_name']);

    $sql = "INSERT INTO product_category (`product_category_name`)
            VALUES ('$product_category_name')";
    $query = mysqli_query($conn, $sql);
    if ($query) {
        header("Location:product_category?msg=New record submitted successfully");
    } else {
        echo "Failed: " . mysqli_error($conn);
    }
}

// UPDATE PRODUCT CATEGORY
if (isset($_POST['update'])) {
    $product_category_id   = (int)$_REQUEST['product_category_id'];
    $product_category_name = trim($_POST['product_category_name']);

    $update = mysqli_query($conn, "UPDATE product_category SET 
        product_category_name='$product_category_name'
        WHERE product_category_id='$product_category_id'");

    if ($update) {
        $err = "Successfully Updated";
    } else {
        $err = mysqli_error($conn);
    }
    header("location:product_category?err=" . $err);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Product Category Master</title>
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
            return confirm("Are you sure to delete?");
        }

        function convert_data_to_upper(x) {
            x.value = x.value.toUpperCase();
        }
    </script>
</head>

<body class="fixed-navbar">
<?php 
    // Edit mode
    if (isset($_REQUEST['xedit'])) {
        $product_category_id = (int)$_REQUEST['product_category_id'];
        $qre = mysqli_query($conn, "SELECT * FROM product_category WHERE product_category_id=$product_category_id");
        if ($fetch = mysqli_fetch_array($qre)) {
            $product_category_id   = $fetch['product_category_id'];
            $product_category_name = $fetch['product_category_name'];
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
                    <h5><b>Product Category Master</b></h5>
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
                                    echo '
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>'. $msg . '</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                        </div>';
                                }
                                if (isset($_GET["err"])) {
                                    $err = $_GET["err"];
                                    echo '
                                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                            <strong>'. $err . '</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                        </div>';
                                }
                            ?>
                            <form action="" method="post" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-sm-3 form-group">
                                        <label><b> Category Name<span class="text-danger">*</span></b></label>
                                        <input class="form-control" type="text" name="product_category_name" placeholder=""
                                            value="<?php if (isset($_REQUEST['xedit'])) { echo htmlspecialchars($product_category_name); } ?>"
                                            onkeyup="convert_data_to_upper(this)" required>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label>&nbsp;</label>
                                        <div>
                                            <?php if (isset($_REQUEST['xedit'])) { ?>
                                                <input type="hidden" name="product_category_id" value="<?php echo $product_category_id; ?>">
                                                <button class="btn btn-warning" name="update" type="submit">Update</button>
                                            <?php } else { ?>
                                                <button class="btn btn-success" name="submit" type="submit">Submit</button>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div> <!-- /.ibox-body -->
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content fade-in-up">
            <div class="row">
                <div class="col-lg-12">
                    <div class="ibox">
                        <div class="ibox-head">
                            <div class="ibox-title">Product Category Details</div>
                            <div class="ibox-tools">
                                <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                            </div>
                        </div>
                        <div class="ibox-body">
                            <table class="table">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th>Category Name</th>
                                        <th width="160">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get categories + usage count
                                    $sql1 = "SELECT pc.*, 
                                                COUNT(pm.product_id) AS used_count
                                             FROM product_category pc
                                             LEFT JOIN product_master pm 
                                                   ON pm.product_category_id = pc.product_category_id
                                             GROUP BY pc.product_category_id
                                             ORDER BY pc.product_category_name";
                                    $query1 = mysqli_query($conn, $sql1);
                                    while ($prd = mysqli_fetch_array($query1)) {
                                        $product_category_id   = $prd['product_category_id'];
                                        $product_category_name = $prd['product_category_name'];
                                        $used_count            = (int)$prd['used_count'];
                                    ?>
                                        <tr>
                                            <td><b><?php echo htmlspecialchars($product_category_name); ?></b></td>
                                            <td class="d-flex">
                                                <form method="post" action="" enctype="multipart/form-data" 
                                                      onsubmit="return myFunction();">
                                                    <input type="hidden" name="product_category_id" value="<?php echo $product_category_id; ?>" />
                                                    <div class="d-flex align-items-center">
                                                        <!-- Edit button -->
                                                        <a href="product_category?xedit=1&product_category_id=<?php echo $product_category_id; ?>"
                                                           title="Update" class="mr-2">
                                                            <img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;">
                                                        </a>

                                                        <?php if ($used_count == 0) { ?>
                                                            <!-- Delete button visible only if no product uses this category -->
                                                            <button style="border:none; color:#007bff;background:transparent;" 
                                                                    type="submit" title="Delete" name="delete">
                                                                <img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;">
                                                            </button>
                                                        <?php } else { ?>
                                                            <!-- Category in use: hide delete OR show disabled icon -->
                                                            <span class="text-muted" title="Category in use, cannot delete">
                                                                In use
                                                            </span>
                                                        <?php } ?>
                                                    </div>
                                                </form>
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

        <!-- Nav footer side -->
        <?php include 'dashboard_footer.php'; ?>
        <!-- Nav footer side -->
    </div>
</div>

<!-- BEGIN PAGE BACKDROPS-->
<div class="sidenav-backdrop backdrop"></div>
<div class="preloader-backdrop">
    <div class="page-preloader">Loading</div>
</div>
<!-- END PAGE BACKDROPS-->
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
