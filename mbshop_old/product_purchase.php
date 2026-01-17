<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

if (isset($_POST["save"])) {
    if (!empty($_POST["product_id"])) {
        foreach ($_POST["product_id"] as $product_id) {
            // Insert into product_purchase table
            $sql = "INSERT INTO product_purchase (product_id) VALUES ('$product_id')";
            $query = mysqli_query($conn, $sql);
        }
        if ($query) {
            $msg = "Product purchase saved successfully!";
        } else {
            $msg = "Error saving purchase: " . mysqli_error($conn);
        }
    } else {
        $msg = "Please select at least one product.";
    }
    header("Location: product_purchase.php?msg=" . urlencode($msg));
    exit();
}
 
 
if (isset($_POST['send'])) 
{
    $selected_products = $_POST['product_id'] ?? [];

    if (!empty($selected_products)) {
        // Email details
        $to_email = "subhendumondal256@gmail.com"; 
        $subject = "Selected Product Details";
        $message = "<h3>Product Details</h3><table border='1' cellpadding='5'><tr><th>Product Name</th><th>Unit</th><th>Old Purchase Price</th><th>New Purchase Price</th><th>Sales Price</th></tr>";

        // Fetch product details for selected IDs
        foreach ($selected_products as $product_id) {
            $sql = "SELECT pm.product_name, um.unit_name, pm.product_mrp,  pm.new_purchas_price, pm.sales_price 
                    FROM product_master pm 
                    LEFT JOIN unit_master um ON pm.unit_id = um.unit_id 
                    WHERE pm.product_id = '$product_id'";
            $result = mysqli_query($conn, $sql);
            $row = mysqli_fetch_array($result);

            $message .= "<tr>
                            <td>{$row['product_name']}</td>
                            <td>{$row['unit_name']}</td>
                            <td>{$row['old_purchas_price']}</td>
                            <td>{$row['new_purchas_price']}</td>
                            <td>{$row['sales_price']}</td>
                        </tr>";
        }
        $message .= "</table>";

        // Initialize PHPMailer
        $mail = new PHPMailer(true);
        try {
            // SMTP Configuration
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $authentication_email;
            $mail->Password   = $authentication_password;
            $mail->SMTPSecure = 'ssl';
            $mail->Port       = 465;

            // Email content
            $mail->setFrom($authentication_email, 'Mondalbhander.store');
            $mail->addAddress($to_email);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $message;

            if ($mail->send()) {
                $delete_sql = "TRUNCATE TABLE product_purchase"; 
                if (mysqli_query($conn, $delete_sql)) {
                    echo "<script>alert('Email sent successfully! Product purchase records have been deleted.');</script>";
                } else {
                    echo "<script>alert('Email sent, but error deleting records: " . mysqli_error($conn) . "');</script>";
                }
            }
        } catch (Exception $e) {
            echo "<script>alert('Email sending failed: {$mail->ErrorInfo}');</script>";
        }
    } else {
        echo "<script>alert('No products selected!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Product Purchase</title>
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
                    //alert(x.value);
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
                    //alert(x.value);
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
                        <h5><b>Product Purchase</b></h5>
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

<!--=========== Start Party Details===============================-->
        <form action="" method="post" enctype="multipart/form-data">

            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Product Purchase</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                            
                            <?php
                            if (isset($_GET["msg"])) {
                            $msg = $_GET["msg"];
                            
                            echo'
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <strong>'. $msg . '</strong>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                                </div>';
                            }
                            ?>
                                        
                                <div class="row">
                                    <div class="col-sm-2 pr-0 form-group">
                                        <label>Search Product </label>
                                        <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search for products..."> 
                                    </div>
                                    
                                    <div class="col-sm-1   form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button class="btn btn-success" name="save" type="submit">Save</button>
                                            <button class="btn btn-danger ml-3" name="send" type="submit">Send</button>
                                        </div>
                                    </div>
                                    
                                </div>
                            
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            
                            <div class="ibox-body">
                                <table class="table">
                                    <thead>
                                        <tr class="bg-primary">
                                            <th width="30px"></th>
                                            <th class="text-white">Product Name</th>
                                            <th class="text-center text-white">Unit </th>
                                            <th class="text-center text-white">MRP</th>
                                            <th class="text-center text-white">Old Price</th>
                                            <th class="text-center text-white">New Price</th>
                                            <th class="text-center text-white">Sales Price</th>
                                            <th class="text-white"> </th>
                                        </tr>
                                    </thead>
                                        <tbody id="productTable">
                                        <?php
                                            // Fetch products + all unit wise prices
                                            $sql1 = "
                                                SELECT 
                                                    pm.product_id,
                                                    pm.product_name,
                                                    pm.product_mrp,
                                                    pupm.unit_id,
                                                    pupm.new_purchas_price,
                                                    pupm.sale_price,
                                                    um.unit_name
                                                FROM product_master pm
                                                LEFT JOIN product_unit_price_master pupm 
                                                    ON pupm.product_id = pm.product_id
                                                LEFT JOIN unit_master um 
                                                    ON um.unit_id = pupm.unit_id
                                                ORDER BY pm.product_name, um.unit_name
                                            ";
                                            $query1 = mysqli_query($conn, $sql1);

                                            // Group into products with units
                                            $products = [];
                                            while ($row = mysqli_fetch_assoc($query1)) {
                                                $pid = $row['product_id'];

                                                if (!isset($products[$pid])) {
                                                    $products[$pid] = [
                                                        'product_id'        => $pid,
                                                        'product_name'      => $row['product_name'],
                                                        'product_mrp'       => $row['product_mrp'],
                                                        'old_purchas_price' => $row['old_purchas_price'],
                                                        'units'             => []
                                                    ];
                                                }

                                                // Handle case with no unit record yet
                                                if ($row['unit_id'] === null && $row['unit_name'] === null) {
                                                    continue; // we'll fill fallback after loop
                                                }

                                                $products[$pid]['units'][] = [
                                                    'unit_name'        => $row['unit_name'] ?: '—',
                                                    'new_purchas_price'=> $row['new_purchas_price'],
                                                    'sale_price'       => $row['sale_price'],
                                                ];
                                            }

                                            // Fallback: if product has no units at all, give one empty unit row
                                            foreach ($products as $pid => &$prod) {
                                                if (empty($prod['units'])) {
                                                    $prod['units'][] = [
                                                        'unit_name'        => '—',
                                                        'new_purchas_price'=> null,
                                                        'sale_price'       => null,
                                                    ];
                                                }
                                            }
                                            unset($prod);

                                            // Output table rows
                                            foreach ($products as $pid => $prod) {
                                                $product_id        = $prod['product_id'];
                                                $product_name      = $prod['product_name'];
                                                $product_mrp       = number_format((float)$prod['product_mrp'], 2);
                                                $old_purchas_price = number_format((float)$prod['old_purchas_price'], 2);

                                                // Check if product already selected
                                                $check_query  = "SELECT product_id FROM product_purchase WHERE product_id = '$product_id'";
                                                $check_result = mysqli_query($conn, $check_query);
                                                $is_checked   = mysqli_num_rows($check_result) > 0 ? 'checked' : '';

                                                $units   = $prod['units'];
                                                $rowspan = count($units);
                                                $first   = true;

                                                foreach ($units as $index => $u) {
                                                    $unit_name        = $u['unit_name'];
                                                    $new_purchas      = $u['new_purchas_price'] !== null ? number_format((float)$u['new_purchas_price'], 2) : '';
                                                    $sales_price      = $u['sale_price'] !== null ? number_format((float)$u['sale_price'], 2) : '';

                                                    echo "<tr>";

                                                    if ($first) {
                                                        // Checkbox + Product + MRP + Old Price span all unit rows
                                                        echo "
                                                            <td rowspan='{$rowspan}'>
                                                                <input type='checkbox' name='product_id[]' value='{$product_id}' {$is_checked}>
                                                            </td>
                                                            <td rowspan='{$rowspan}'><b>{$product_name}</b></td>
                                                            <td class='text-center'><b>{$unit_name}</b></td>
                                                            <td rowspan='{$rowspan}' class='text-center'><b>{$product_mrp}</b></td>
                                                            <td rowspan='{$rowspan}' class='text-center'><b>{$old_purchas_price}</b></td>
                                                            <td class='text-center'><b>{$new_purchas}</b></td>
                                                            <td class='text-center'><b>{$sales_price}</b></td>
                                                        ";
                                                        $first = false;
                                                    } else {
                                                        // Only unit + prices for subsequent rows
                                                        echo "
                                                            <td class='text-center'><b>{$unit_name}</b></td>
                                                            <td class='text-center'><b>{$new_purchas}</b></td>
                                                            <td class='text-center'><b>{$sales_price}</b></td>
                                                        ";
                                                    }

                                                    echo "</tr>";
                                                }
                                            }
                                        ?>
                                        </tbody>

                                </table>


                            </div>
                        </div>
                    </div>

                </div>
                

            </div>

        </form>
<!--=========== End Party Details===============================-->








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
                $("#productTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>

</html>