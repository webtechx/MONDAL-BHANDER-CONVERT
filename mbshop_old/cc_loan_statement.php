<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

if(isset($_POST['delete']))    
{
    $cc_loan_statement_id = $_POST['cc_loan_statement_id'];
    // Delete the attached file if it exists
    $qry = mysqli_query($conn, "SELECT statement_attached FROM cc_loan_statement WHERE cc_loan_statement_id='$cc_loan_statement_id'");
    if($row = mysqli_fetch_array($qry)) {
        if(!empty($row['statement_attached']) && file_exists("uploads/statement_files/".$row['statement_attached'])) {
            unlink("uploads/statement_files/".$row['statement_attached']);
        }
    }
    $query = mysqli_query($conn, "DELETE FROM `cc_loan_statement` WHERE cc_loan_statement_id='$cc_loan_statement_id'");
    header("location:cc_loan_statement?err=Successfully deleted");
}

if(isset($_POST['submit']))
{ 
    $statement_from_date = $_POST['statement_from_date'];
    $statement_to_date = $_POST['statement_to_date'];
    
    // Handle file upload
    $statement_attached = "";
    if(isset($_FILES['statement_attached']) && $_FILES['statement_attached']['name'] != "") {
        $target_dir = "uploads/statement_files/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        // Sanitize dates for filename (remove dashes)
        // Format dates as "1st June 2025" and "31st June 2025"
        $from_date_obj = DateTime::createFromFormat('Y-m-d', $statement_from_date);
        $to_date_obj = DateTime::createFromFormat('Y-m-d', $statement_to_date);

        $from_date_str = $from_date_obj ? $from_date_obj->format('jS F Y') : $statement_from_date;
        $to_date_str = $to_date_obj ? $to_date_obj->format('jS F Y') : $statement_to_date;

        $file_ext = pathinfo($_FILES["statement_attached"]["name"], PATHINFO_EXTENSION);
        $statement_attached = "Statement_{$from_date_str}_to_{$to_date_str}." . $file_ext;
        // Replace spaces with underscores for filename safety
        $statement_attached = str_replace(' ', '_', $statement_attached);
        $target_file = $target_dir . $statement_attached;
        move_uploaded_file($_FILES["statement_attached"]["tmp_name"], $target_file);
    }
    
    $sql = "INSERT INTO cc_loan_statement (`statement_from_date`, `statement_to_date`, `statement_attached`)
            VALUES ('$statement_from_date', '$statement_to_date', '$statement_attached')";
    $query = mysqli_query($conn, $sql);
    if($query){
        header("Location:cc_loan_statement?msg=New record submitted successfully");
    }
    else{
        echo "Failed: " . mysqli_error($conn);
    }
}

if(isset($_POST['update']))
{
    $cc_loan_statement_id = trim($_REQUEST['cc_loan_statement_id']);
    $statement_from_date = $_POST['statement_from_date'];
    $statement_to_date = $_POST['statement_to_date'];
    
    // Handle file upload for update
    $statement_attached = $_POST['existing_statement_attached'];
    if(isset($_FILES['statement_attached']) && $_FILES['statement_attached']['name'] != "") {
        // Delete old file if exists
        if(!empty($statement_attached) && file_exists("uploads/statement_files/".$statement_attached)) {
            unlink("uploads/statement_files/".$statement_attached);
        }
        $target_dir = "uploads/statement_files/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $statement_attached = time() . "_" . basename($_FILES["statement_attached"]["name"]);
        $target_file = $target_dir . $statement_attached;
        move_uploaded_file($_FILES["statement_attached"]["tmp_name"], $target_file);
    }
    
    $update = mysqli_query($conn, "UPDATE cc_loan_statement SET 
        statement_from_date='$statement_from_date',
        statement_to_date='$statement_to_date',
        statement_attached='$statement_attached'
        WHERE cc_loan_statement_id='$cc_loan_statement_id'");

    if($update)
    {
        $err = "Successfully Updated";
    }
    else
    {
        $err = mysqli_error($conn);
    }
    header("location:cc_loan_statement?err=".$err);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>CC Loan Statement</title>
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
    </script>
</head>

<body class="fixed-navbar">
    <?php 
        if(isset($_REQUEST['xedit']))
        {
            $cc_loan_statement_id = $_REQUEST['cc_loan_statement_id'];
            $qre = mysqli_query($conn, "SELECT * FROM cc_loan_statement WHERE cc_loan_statement_id=$cc_loan_statement_id");
            if($fetch = mysqli_fetch_array($qre))
            {
                $cc_loan_statement_id = $fetch['cc_loan_statement_id'];
                $statement_from_date = $fetch['statement_from_date'];
                $statement_to_date = $fetch['statement_to_date'];
                $statement_attached = $fetch['statement_attached'];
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
                        <h5><b>CC Loan Statement</b></h5>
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
                                <form action="" method="post" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-sm-2 form-group">
                                            <label><b>From Date<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="date" name="statement_from_date" 
                                            value="<?php 
                                                if(isset($_REQUEST['xedit'])) { 
                                                    echo $statement_from_date; 
                                                } else { 
                                                    echo date('Y-m-01'); 
                                                } 
                                            ?>" required>
                                        </div>
                                        <div class="col-sm-2 form-group">
                                            <label><b>To Date<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="date" name="statement_to_date" 
                                            value="<?php 
                                                if(isset($_REQUEST['xedit'])) { 
                                                    echo $statement_to_date; 
                                                } else { 
                                                    echo date('Y-m-t'); 
                                                } 
                                            ?>" required>
                                        </div>
                                        <div class="col-sm-4 form-group">
                                            <label><b>Statement File<?php if(!isset($_REQUEST['xedit'])){ echo '<span class="text-danger">*</span>'; }?></b></label>
                                            <input class="form-control" type="file" name="statement_attached" 
                                            <?php if(!isset($_REQUEST['xedit'])){ echo 'required'; }?>>
                                            <?php if(isset($_REQUEST['xedit']) && !empty($statement_attached)) { ?>
                                                <small>Current file: <a href="uploads/statement_files/<?php echo $statement_attached; ?>" target="_blank"><?php echo $statement_attached; ?></a></small>
                                            <?php } ?>
                                            <input type="hidden" name="existing_statement_attached" value="<?php if(isset($_REQUEST['xedit'])){ echo $statement_attached; }?>">
                                        </div>
                                        <div class="col-sm-12 form-group">
                                            <label> </label>
                                            <div>
                                                <?php if(isset($_REQUEST['xedit'])) { ?>
                                                    <input type="hidden" name="cc_loan_statement_id" value="<?php echo $cc_loan_statement_id; ?>">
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
                                <div class="ibox-title">CC Loan Statement Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>From Date</th>
                                            <th>To Date</th>
                                            <th>Statement File</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php          
                                        $sql1 = "SELECT * FROM cc_loan_statement ORDER BY statement_from_date DESC";
                                        $query1 = mysqli_query($conn, $sql1);
                                        while($stmt = mysqli_fetch_array($query1)) 
                                        {
                                            $cc_loan_statement_id = $stmt['cc_loan_statement_id'];
                                        ?>
                                            <tr>
                                                <td><?php echo date('jS F Y', strtotime($stmt['statement_from_date'])); ?></td>
                                                <td><?php echo date('jS F Y', strtotime($stmt['statement_to_date'])); ?></td>
                                                <td>
                                                    <?php if(!empty($stmt['statement_attached'])) { ?>
                                                        <a href="uploads/statement_files/<?php echo $stmt['statement_attached']; ?>" class="btn btn-primary btn-sm" target="_blank">View File</a>
                                                    <?php } else { ?>
                                                        No File
                                                    <?php } ?>
                                                </td>
                                                <td class="d-flex">
                                                    <form method="post" action="" enctype="multipart/form-data" onsubmit="return myFunction();">          
                                                        <input type="hidden" name="cc_loan_statement_id" value="<?php echo $stmt['cc_loan_statement_id']; ?>" />
                                                        <div class="d-flex">
                                                            <a href="cc_loan_statement?xedit=1&cc_loan_statement_id=<?php echo $stmt['cc_loan_statement_id']; ?>" 
                                                               title="Update">
                                                                <img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;">
                                                            </a>
                                                            <button style="border:none; color:#007bff;background:transparent;" 
                                                                    type="submit" title="Delete" name="delete">
                                                                <img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;">
                                                            </button>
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