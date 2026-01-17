<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Delete operation
if (isset($_POST['delete'])) {
    $expenses_id = mysqli_real_escape_string($conn, $_POST['expenses_id']);
    mysqli_begin_transaction($conn);
    $qre = mysqli_query($conn, "SELECT expenses_date, expenses_amount, expenses_files FROM expenses_master WHERE expenses_id='$expenses_id'");
    if (!$qre) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Database Error");
        exit;
    }
    $expense = mysqli_fetch_array($qre);
    if ($expense && $expense['expenses_files'] && file_exists("expenses_files/" . $expense['expenses_files'])) {
        unlink("expenses_files/" . $expense['expenses_files']);
    }
    $delete_result = mysqli_query($conn, "DELETE FROM expenses_master WHERE expenses_id='$expenses_id'");
    if (!$delete_result) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Failed to Delete Expense");
        exit;
    }
    $check = mysqli_query($conn, "SELECT expenses_amount FROM daily_sale_report WHERE report_date='{$expense['expenses_date']}'");
    if ($check && mysqli_num_rows($check)) {
        $new_amount = (float)mysqli_fetch_array($check)['expenses_amount'] - (float)$expense['expenses_amount'];
        $update_result = mysqli_query($conn, "UPDATE daily_sale_report SET expenses_amount='$new_amount' WHERE report_date='{$expense['expenses_date']}'");
        if (!$update_result) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
            exit;
        }
    }
    mysqli_commit($conn);
    header("Location: expenses_master.php?msg=Expense Deleted Successfully");
    exit;
}

// Insert operation
if (isset($_POST['submit'])) {
    $expenses_category_id = mysqli_real_escape_string($conn, $_POST['expenses_category_id']);
    $expenses_date = mysqli_real_escape_string($conn, $_POST['expenses_date']);
    $expenses_amount = (float)mysqli_real_escape_string($conn, $_POST['expenses_amount']);
    $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $expenses_files = '';
    if (isset($_FILES['expenses_files']) && $_FILES['expenses_files']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "expenses_files/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $unique_name = uniqid() . '.' . pathinfo($_FILES["expenses_files"]["name"], PATHINFO_EXTENSION);
        $expenses_files = $unique_name;
        if (!move_uploaded_file($_FILES["expenses_files"]["tmp_name"], $target_dir . $unique_name)) {
            header("Location: expenses_master.php?err=Failed to Upload File");
            exit;
        }
    }
    
    mysqli_begin_transaction($conn);
    $insert_result = mysqli_query($conn, "INSERT INTO expenses_master (expenses_category_id, expenses_date, expenses_amount, trans_mode_id, description, expenses_files)
                        VALUES ('$expenses_category_id', '$expenses_date', '$expenses_amount', '$trans_mode_id', '$description', '$expenses_files')");
    if (!$insert_result) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Failed to Add Expense");
        exit;
    }
    $check = mysqli_query($conn, "SELECT expenses_amount FROM daily_sale_report WHERE report_date='$expenses_date'");
    if (!$check) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Database Error");
        exit;
    }
    if (!mysqli_num_rows($check)) {
        $insert_report = mysqli_query($conn, "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES ('$expenses_date', '$expenses_amount')");
        if (!$insert_report) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
            exit;
        }
    } else {
        $new_amount = (float)mysqli_fetch_array($check)['expenses_amount'] + $expenses_amount;
        $update_report = mysqli_query($conn, "UPDATE daily_sale_report SET expenses_amount='$new_amount' WHERE report_date='$expenses_date'");
        if (!$update_report) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
            exit;
        }
    }
    mysqli_commit($conn);
    header("Location: expenses_master.php?msg=Expense Added Successfully");
    exit;
}

// Update operation
if (isset($_POST['update'])) {
    $expenses_id = mysqli_real_escape_string($conn, $_POST['expenses_id']);
    $expenses_category_id = mysqli_real_escape_string($conn, $_POST['expenses_category_id']);
    $expenses_date = mysqli_real_escape_string($conn, $_POST['expenses_date']);
    $expenses_amount = (float)mysqli_real_escape_string($conn, $_POST['expenses_amount']);
    $trans_mode_id = mysqli_real_escape_string($conn, $_POST['trans_mode_id']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $expenses_files = isset($_POST['existing_files']) ? mysqli_real_escape_string($conn, $_POST['existing_files']) : '';
    if (isset($_FILES['expenses_files']) && $_FILES['expenses_files']['error'] == UPLOAD_ERR_OK) {
        if ($expenses_files && file_exists("expenses_files/" . $expenses_files)) {
            unlink("expenses_files/" . $expenses_files);
        }
        $target_dir = "expenses_files/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $unique_name = uniqid() . '.' . pathinfo($_FILES["expenses_files"]["name"], PATHINFO_EXTENSION);
        $expenses_files = $unique_name;
        if (!move_uploaded_file($_FILES["expenses_files"]["tmp_name"], $target_dir . $unique_name)) {
            header("Location: expenses_master.php?err=Failed to Upload File");
            exit;
        }
    }
    
    mysqli_begin_transaction($conn);
    $qre = mysqli_query($conn, "SELECT expenses_date, expenses_amount FROM expenses_master WHERE expenses_id='$expenses_id'");
    if (!$qre) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Database Error");
        exit;
    }
    $original = mysqli_fetch_array($qre);
    if (!$original) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Expense Not Found");
        exit;
    }
    $update_expense = mysqli_query($conn, "UPDATE expenses_master SET 
                        expenses_category_id='$expenses_category_id', expenses_date='$expenses_date', expenses_amount='$expenses_amount',
                        trans_mode_id='$trans_mode_id', description='$description', expenses_files='$expenses_files'
                        WHERE expenses_id='$expenses_id'");
    if (!$update_expense) {
        mysqli_rollback($conn);
        header("Location: expenses_master.php?err=Failed to Update Expense");
        exit;
    }
    
    if ($original['expenses_date'] == $expenses_date) {
        $check = mysqli_query($conn, "SELECT expenses_amount FROM daily_sale_report WHERE report_date='$expenses_date'");
        if (!$check) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Database Error");
            exit;
        }
        if (mysqli_num_rows($check)) {
            $new_amount = (float)mysqli_fetch_array($check)['expenses_amount'] - (float)$original['expenses_amount'] + $expenses_amount;
            $update_report = mysqli_query($conn, "UPDATE daily_sale_report SET expenses_amount='$new_amount' WHERE report_date='$expenses_date'");
            if (!$update_report) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        } else {
            $insert_report = mysqli_query($conn, "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES ('$expenses_date', '$expenses_amount')");
            if (!$insert_report) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        }
    } else {
        $check_old = mysqli_query($conn, "SELECT expenses_amount FROM daily_sale_report WHERE report_date='{$original['expenses_date']}'");
        if (!$check_old) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Database Error");
            exit;
        }
        if (mysqli_num_rows($check_old)) {
            $new_old_amount = (float)mysqli_fetch_array($check_old)['expenses_amount'] - (float)$original['expenses_amount'];
            $update_old = mysqli_query($conn, "UPDATE daily_sale_report SET expenses_amount='$new_old_amount' WHERE report_date='{$original['expenses_date']}'");
            if (!$update_old) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        } else {
            $insert_old = mysqli_query($conn, "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES ('{$original['expenses_date']}', '-{$original['expenses_amount']}')");
            if (!$insert_old) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        }
        $check_new = mysqli_query($conn, "SELECT expenses_amount FROM daily_sale_report WHERE report_date='$expenses_date'");
        if (!$check_new) {
            mysqli_rollback($conn);
            header("Location: expenses_master.php?err=Database Error");
            exit;
        }
        if (mysqli_num_rows($check_new)) {
            $new_amount = (float)mysqli_fetch_array($check_new)['expenses_amount'] + $expenses_amount;
            $update_new = mysqli_query($conn, "UPDATE daily_sale_report SET expenses_amount='$new_amount' WHERE report_date='$expenses_date'");
            if (!$update_new) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        } else {
            $insert_new = mysqli_query($conn, "INSERT INTO daily_sale_report (report_date, expenses_amount) VALUES ('$expenses_date', '$expenses_amount')");
            if (!$insert_new) {
                mysqli_rollback($conn);
                header("Location: expenses_master.php?err=Failed to Update Daily Sale Report");
                exit;
            }
        }
    }
    mysqli_commit($conn);
    header("Location: expenses_master.php?msg=Expense Updated Successfully");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses Master</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <script>
        function myFunction() {
            return confirm("Are you sure to delete?");
        }
    </script>
</head>

<body class="fixed-navbar">
    <?php 
    if(isset($_REQUEST['xedit'])) {
        $expenses_id = mysqli_real_escape_string($conn, $_REQUEST['expenses_id']);
        $qre = mysqli_query($conn, "SELECT * FROM expenses_master WHERE expenses_id='$expenses_id'");
        if($fetch = mysqli_fetch_array($qre)) {
            $expenses_id = $fetch['expenses_id'];
            $expenses_category_id = $fetch['expenses_category_id'];
            $expenses_date = $fetch['expenses_date'];
            $expenses_amount = $fetch['expenses_amount'];
            $trans_mode_id = $fetch['trans_mode_id'];
            $description = $fetch['description'];
            $expenses_files = $fetch['expenses_files'];
        }
    }
    ?>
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
                    <li class="header-name"><h5><b>Expenses Master</b></h5></li>
                </ul>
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
            </div>
        </header>
        <?php include 'dashboard_header.php'; ?>

        <div class="content-wrapper">
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body">
                                <?php
                                if(isset($_GET["msg"])) {
                                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <strong>'.$_GET["msg"].'</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                          </div>';
                                } elseif(isset($_GET["err"])) {
                                    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                                            <strong>'.$_GET["err"].'</strong>
                                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                                <span aria-hidden="true">×</span>
                                            </button>
                                          </div>';
                                }
                                ?>
                                <form action="" method="post" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-sm-3 form-group">
                                            <label><b>Expense Date<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="date" name="expenses_date" 
                                                   value="<?php echo isset($expenses_date) ? $expenses_date : ''; ?>" required>
                                        </div>
                                        <div class="col-sm-3 form-group">
                                            <label><b>Category<span class="text-danger">*</span></b></label>
                                            <select class="form-control select2" name="expenses_category_id" required>
                                                <option value="">Select Category</option>
                                                <?php
                                                $cat_query = mysqli_query($conn, "SELECT expenses_category_id, category_name FROM expenses_categories");
                                                while($cat = mysqli_fetch_array($cat_query)) {
                                                    $selected = (isset($expenses_category_id) && $expenses_category_id == $cat['expenses_category_id']) ? 'selected' : '';
                                                    echo "<option value='{$cat['expenses_category_id']}' $selected>{$cat['category_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-sm-3 form-group">
                                            <label><b>Amount<span class="text-danger">*</span></b></label>
                                            <input class="form-control" type="number" step="0.01" name="expenses_amount" 
                                                   value="<?php echo isset($expenses_amount) ? $expenses_amount : ''; ?>" required>
                                        </div>
                                        <div class="col-sm-3 form-group">
                                            <label><b>Transaction Mode<span class="text-danger">*</span></b></label>
                                            <select class="form-control select2" name="trans_mode_id" required>
                                                <option value="">Select Mode</option>
                                                <?php
                                                $mode_query = mysqli_query($conn, "SELECT trans_mode_id, mode_name FROM transaction_modes");
                                                while($mode = mysqli_fetch_array($mode_query)) {
                                                    $selected = (isset($trans_mode_id) && $trans_mode_id == $mode['trans_mode_id']) ? 'selected' : '';
                                                    echo "<option value='{$mode['trans_mode_id']}' $selected>{$mode['mode_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label><b>Description</b></label>
                                            <textarea class="form-control" name="description" rows="2"><?php echo isset($description) ? $description : ''; ?></textarea>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label><b>Expense File</b></label>
                                            <input class="form-control" type="file" name="expenses_files">
                                            <?php if(isset($expenses_files) && $expenses_files != '') { ?>
                                                <a href="expenses_files/<?php echo $expenses_files; ?>" target="_blank">View Current File</a>
                                                <input type="hidden" name="existing_files" value="<?php echo $expenses_files; ?>">
                                            <?php } ?>
                                        </div>
                                        <div class="col-sm-12 form-group">
                                            <?php if(isset($_REQUEST['xedit'])) { ?>
                                                <input type="hidden" name="expenses_id" value="<?php echo $expenses_id; ?>">
                                                <button class="btn btn-warning" name="update" type="submit">Update</button>
                                            <?php } else { ?>
                                                <button class="btn btn-success" name="submit" type="submit">Submit</button>
                                            <?php } ?>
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
                                <div class="ibox-title">Expense Details</div>
                            </div>
                            <div class="ibox-body">
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Category</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Transaction Mode</th>
                                            <th>Description</th>
                                            <th>File</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $sql = "SELECT e.*, ec.category_name, tm.mode_name 
                                                FROM expenses_master e 
                                                LEFT JOIN expenses_categories ec ON e.expenses_category_id = ec.expenses_category_id 
                                                LEFT JOIN transaction_modes tm ON e.trans_mode_id = tm.trans_mode_id 
                                                ORDER BY e.expenses_date DESC";
                                        $query = mysqli_query($conn, $sql);
                                        while($row = mysqli_fetch_array($query)) {
                                        ?>
                                            <tr>
                                                <td><b><?php echo $row['category_name']; ?></b></td>
                                                <td><?php echo date('d-m-Y', strtotime($row['expenses_date'])); ?></td>
                                                <td><?php echo number_format($row['expenses_amount'], 2); ?></td>
                                                <td><?php echo $row['mode_name']; ?></td>
                                                <td><?php echo $row['description']; ?></td>
                                                <td>
                                                    <?php if($row['expenses_files'] != '') { ?>
                                                        <a href="expenses_files/<?php echo $row['expenses_files']; ?>" target="_blank">View</a>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <form method="post" onsubmit="return myFunction();">
                                                        <input type="hidden" name="expenses_id" value="<?php echo $row['expenses_id']; ?>">
                                                        <a href="expenses_master.php?xedit=1&expenses_id=<?php echo $row['expenses_id']; ?>" 
                                                           title="Update">
                                                            <img src="dashboard-source/assets/img/pencil.png" alt="" style="width:25px;">
                                                        </a>
                                                        <button style="border:none; background:transparent;" 
                                                                type="submit" name="delete" title="Delete">
                                                            <img src="dashboard-source/assets/img/delete.png" alt="" style="width:25px;">
                                                        </button>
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
            <?php include 'dashboard_footer.php'; ?>
        </div>
    </div>

    <div class="sidenav-backdrop backdrop"></div>
    <div class="preloader-backdrop">
        <div class="page-preloader">Loading</div>
    </div>
    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/venders/popper.js/dist/umd/popper.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js" type="text/javascript"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="dashboard-source/assets/js/app.min.js" type="text/javascript"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2();
        });
    </script>
</body>
</html>