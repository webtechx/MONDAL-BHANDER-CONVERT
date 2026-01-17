<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

//SELECT `unit_id`, `unit_name` FROM `unit_master` WHERE 1

if(isset($_POST['delete']))    
{
    $unit_id=$_POST['unit_id'];
    $qury=mysqli_query($conn,"DELETE FROM `unit_master` WHERE unit_id='$unit_id'");
    header("location:unit_master?err=Successfully deleted");
}

if(isset($_POST['submit']))
{ 
    $unit_name= $_POST['unit_name'];
    
    $sql="INSERT INTO unit_master (`unit_name`)
    VALUES ('$unit_name')";
    $query=mysqli_query($conn,$sql);
    if($query){
        header("Location:unit_master?msg=New record submit successfully");
    }
    else{
        echo "Failed: " . mysqli_error($conn);
    }
}

if(isset($_POST['update']))
{
    $unit_id=trim($_REQUEST['unit_id']);
    $unit_name= $_POST['unit_name'];
 
    $update=mysqli_query($conn,"UPDATE unit_master SET 
        unit_name='$unit_name'
        WHERE unit_id='$unit_id'");

    if($update)
    {
        $err="Successfully Updated";
    }
    else
    {
        $err=mysqli_error($conn);
    }
    header("location:unit_master?err=".$err);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Unit Master</title>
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

        function convert_data_to_upper(x) {
            x.value=x.value.toUpperCase();
        }
    </script>
</head>

<body class="fixed-navbar">
    <?php 
        if(isset($_REQUEST['xedit']))
        {
            $unit_id=$_REQUEST['unit_id'];
            $qre=mysqli_query($conn,"SELECT * FROM unit_master where unit_id=$unit_id");
            if($fetch=mysqli_fetch_array($qre))
            {
                $unit_id=$fetch['unit_id'];
                $unit_name=$fetch['unit_name'];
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
                        <h5><b>Unit Master</b></h5>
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
                                        <div class="col-sm-3 form-group">
                                            <label><b> Unit Name<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="text" name="unit_name" placeholder="" 
                                            value="<?php if(isset($_REQUEST['xedit'])){ echo $unit_name; }?>" 
                                            onkeyup="convert_data_to_upper(this)" required>
                                        </div>
                                        <div class="col-sm-6 form-group">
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
                                <div class="ibox-title">Unit Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th >Unit Name</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php          
                                        $sql1="SELECT * FROM unit_master order by unit_name";
                                        $query1=mysqli_query($conn,$sql1);
                                        while($prd=mysqli_fetch_array($query1)) 
                                        {
                                            $unit_id=$prd['unit_id'];
                                        ?>
                                            <tr>
                                                <td width="200px"><b><?php echo $prd['unit_name'];?></b></td>
                                                <td class="d-flex">
                                                    <form method="post" action="" enctype="multipart/form-data" onsubmit="return myFunction();">          
                                                        <input type="hidden" name="unit_id" value="<?php echo $prd['unit_id'];?>" />
                                                        <div class="d-flex">
                                                            
                                                                <a href="unit_master?xedit=1&unit_id=<?php echo $prd['unit_id'];?>" 
                                                                   title="Update">
                                                                    <img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;">
                                                                </a>
                                                               
                                                                    <!-- <button style="border:none; color:#007bff;background:transparent;" 
                                                                    type="submit" title="Delete" name="delete">
                                                                    <img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;">
                                                                </button> -->
                                                             
                                                            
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