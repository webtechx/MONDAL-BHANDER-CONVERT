<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

//SELECT `vendor_id`, `vendor_name`, `vendor_email`, `vendor_phone`, `vendor_address`, `vendor_gst_no`, `vendor_status` FROM `vendor_master` WHERE 1

if(isset($_POST['delete']))    
{
    $vendor_id=$_POST['vendor_id'];
    $qury=mysqli_query($conn,"DELETE FROM `vendor_master` WHERE vendor_id='$vendor_id'");
    //SELECT `vendor_due_id`, `vendor_id`, `due_amount` FROM `vendor_due` WHERE 1
    $query = mysqli_query($conn, "DELETE FROM `vendor_due` WHERE vendor_id='$vendor_id'");
    if($qury && $query){
        header("location:vendor_master?msg=Successfully deleted");
    }
    else{
        echo "Failed: " . mysqli_error($conn);
    }
}

if (isset($_POST['submit'])) {
    // Trim and escape inputs
    $vendor_name = mysqli_real_escape_string($conn, trim($_POST['vendor_name']));
    $vendor_email = mysqli_real_escape_string($conn, trim($_POST['vendor_email']));
    $vendor_phone = mysqli_real_escape_string($conn, trim($_POST['vendor_phone']));
    $vendor_address = mysqli_real_escape_string($conn, trim($_POST['vendor_address']));
    $vendor_gst_no = mysqli_real_escape_string($conn, trim($_POST['vendor_gst_no']));
    $vendor_status = mysqli_real_escape_string($conn, trim($_POST['vendor_status']));

    // Validate vendor_name
    if (empty($vendor_name)) {
        header("Location: vendor_master?err=" . urlencode("Vendor name is required"));
        exit;
    }

    // Check if vendor_name already exists
    $check_query = "SELECT COUNT(*) as count FROM vendor_master WHERE vendor_name = '$vendor_name'";
    $check_result = mysqli_query($conn, $check_query);
    $row = mysqli_fetch_assoc($check_result);

    if ($row['count'] > 0) {
        header("Location: vendor_master?err=" . urlencode("Vendor name already exists"));
        exit;
    }

    // Insert into vendor_master
    $sql = "INSERT INTO vendor_master (`vendor_name`, `vendor_email`, `vendor_phone`, `vendor_address`, `vendor_gst_no`, `vendor_status`)
            VALUES ('$vendor_name', '$vendor_email', '$vendor_phone', '$vendor_address', '$vendor_gst_no', '$vendor_status')";
    $query = mysqli_query($conn, $sql);

    if ($query) {
        // Insert into vendor_due
        $vendor_id = mysqli_insert_id($conn);
        $due_amount = 0;
        $outstanding_update = 1; // New vendor, no outstanding
        $due_sql = "INSERT INTO `vendor_due` (`vendor_id`, `due_amount`, `outstanding_update`) 
                    VALUES ('$vendor_id', '$due_amount', '$outstanding_update')";
        $due_query = mysqli_query($conn, $due_sql);

        if ($due_query) {
            header("Location: vendor_master?msg=" . urlencode("New record submitted successfully"));
        } else {
            header("Location: vendor_master?err=" . urlencode("Failed to insert vendor due: " . mysqli_error($conn)));
        }
        exit;
    } else {
        header("Location: vendor_master?err=" . urlencode("Failed to insert vendor: " . mysqli_error($conn)));
        exit;
    }
}

if (isset($_POST['update'])) {
    // Trim and escape inputs
    $vendor_id = mysqli_real_escape_string($conn, trim($_REQUEST['vendor_id']));
    $vendor_name = mysqli_real_escape_string($conn, trim($_POST['vendor_name']));
    $vendor_email = mysqli_real_escape_string($conn, trim($_POST['vendor_email']));
    $vendor_phone = mysqli_real_escape_string($conn, trim($_POST['vendor_phone']));
    $vendor_address = mysqli_real_escape_string($conn, trim($_POST['vendor_address']));
    $vendor_gst_no = mysqli_real_escape_string($conn, trim($_POST['vendor_gst_no']));
    $vendor_status = mysqli_real_escape_string($conn, trim($_POST['vendor_status']));

    // Validate vendor_name
    if (empty($vendor_name)) {
        header("Location: vendor_master?err=" . urlencode("Vendor name is required"));
        exit;
    }

    // Check if vendor_name already exists (excluding current vendor_id)
    $check_query = "SELECT COUNT(*) as count FROM vendor_master WHERE vendor_name = '$vendor_name' AND vendor_id != '$vendor_id'";
    $check_result = mysqli_query($conn, $check_query);
    $row = mysqli_fetch_assoc($check_result);

    if ($row['count'] > 0) {
        header("Location: vendor_master?err=" . urlencode("Vendor name already exists"));
        exit;
    }

    // Update vendor_master
    $sql = "UPDATE vendor_master SET 
            vendor_name = '$vendor_name',
            vendor_email = '$vendor_email',
            vendor_phone = '$vendor_phone',
            vendor_address = '$vendor_address',
            vendor_gst_no = '$vendor_gst_no',
            vendor_status = '$vendor_status'
            WHERE vendor_id = '$vendor_id'";
    $query = mysqli_query($conn, $sql);

    if ($query) {
        header("Location: vendor_master?msg=" . urlencode("Successfully updated"));
        exit;
    } else {
        header("Location: vendor_master?err=" . urlencode("Failed to update: " . mysqli_error($conn)));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Vendor Master</title>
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
    <?php 
    if(isset($_REQUEST['xedit']))
    {
        $vendor_id=$_REQUEST['vendor_id'];
        $qre=mysqli_query($conn,"SELECT * FROM vendor_master where vendor_id=$vendor_id");
        if($fetch=mysqli_fetch_array($qre))
        {
            $vendor_id=$fetch['vendor_id'];
            $vendor_name=$fetch['vendor_name'];
            $vendor_email=$fetch['vendor_email'];
            $vendor_phone=$fetch['vendor_phone'];
            $vendor_address=$fetch['vendor_address'];
            $vendor_gst_no=$fetch['vendor_gst_no'];
            $vendor_status=$fetch['vendor_status'];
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
                                        <div class="col-sm-3 form-group">
                                            <label><b>Name<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="text" name="vendor_name" placeholder="" id="searchInput" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_name; }?>" onkeyup="convert_data_to_upper(this);" required>
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b>Phone</b></label>
                                            <input class="form-control" type="text" name="vendor_phone" placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_phone; }?>">
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b>Address</b></label>
                                            <input class="form-control" type="text" name="vendor_address" placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_address; }?>">

                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b>Email</b></label>
                                            <input class="form-control" type="email" name="vendor_email" placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_email; }?>">
                                        </div>
                                        <div class="col-sm-1 form-group">
                                            <label><b>GST No</b></label>
                                            <input class="form-control" type="text" name="vendor_gst_no" placeholder="" value="<?php if(isset($_REQUEST['xedit'])){ echo $vendor_gst_no; }?>">
                                        </div>
                                        
                                        <div class="col-sm-1 form-group">
                                            <label><b>Status</b></label>
                                            <select class="form-control" name="vendor_status">
                                                <option value="Active" <?php if(isset($_REQUEST['xedit']) && $vendor_status=='Active'){ echo "selected"; }?>>Active</option>
                                                <option value="Inactive" <?php if(isset($_REQUEST['xedit']) && $vendor_status=='Inactive'){ echo "selected"; }?>>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-1 form-group">
                                            <label>&nbsp;</label>
                                            <div>
                                                <?php if(isset($_REQUEST['xedit'])) { ?>
                                                    <button class="btn btn-warning" name="update" type="submit">Update</button>
                                                <?php } else { ?>
                                                    <button class="btn btn-success" name="submit" type="submit">Submit</button>
                                                <?php } ?>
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
                                <div class="ibox-title">Vendor Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Address</th>
                                            <th>GST No</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="VendorTable">
                                    <?php          
                                        $sql1="SELECT * FROM vendor_master order by vendor_name";
                                        $query1=mysqli_query($conn,$sql1);
                                        while($prd=mysqli_fetch_array($query1)) {
                                            $vendor_id=$prd['vendor_id'];
                                    ?>
                                        <tr>
                                            <td><b><?php echo $prd['vendor_name'];?></b></td>
                                            <td><?php echo $prd['vendor_email'];?></td>
                                            <td><?php echo $prd['vendor_phone'];?></td>
                                            <td><?php echo $prd['vendor_address'];?></td>
                                            <td><?php echo $prd['vendor_gst_no'];?></td>
                                            <td><?php echo $prd['vendor_status'];?></td>
                                           
                                            <td>
                                                <form method="post" action="" enctype="multipart/form-data" onsubmit="return myFunction();">          
                                                    <input type="hidden" name="vendor_id" value="<?php echo $prd['vendor_id'];?>" />
                                                    <div class="d-flex">
                                                        <a href="vendor_master?xedit=1&vendor_id=<?php echo $prd['vendor_id'];?>" title="Update"><img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;"></a>
                                                        <?php 
                                                        // Check if vendor exists in vendor_payment or vendor_purchase
                                                        $vendor_id = $prd['vendor_id'];
                                                        $check_payment = mysqli_query($conn, "SELECT vendor_payment_id FROM vendor_payment WHERE vendor_id = '$vendor_id' LIMIT 1");
                                                        $check_purchase = mysqli_query($conn, "SELECT vendor_purchase_id FROM vendor_purchase WHERE vendor_id = '$vendor_id' LIMIT 1");
                                                        
                                                        if (mysqli_num_rows($check_payment) == 0 && mysqli_num_rows($check_purchase) == 0) {
                                                        ?>
                                                        <button style="border:none; color:#007bff;background:transparent;" type="submit" title="Delete" name="delete"><img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;"></button>
                                                        <?php } ?>
                                                    </div>
                                                    </form>
                                                </td>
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
            $("#searchInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#VendorTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>