<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Vendor Outstanding</title>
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
                        <h5><b>Vendor Outstanding</b></h5>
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






        <div class="page-content fade-in-up">
            <div class="row">
                <div class="col-lg-12">
                    <div class="ibox">
                        <div class="ibox-head">
                            <div class="ibox-title d-flex pt-3">
                                <div>
                                    Vendor Due Records
                                </div>
                               
                            </div>
                           
                        </div>
                        <div class="ibox-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <input type="text" id="searchInput" class="form-control" placeholder="Search for vendor names..">
                                </div>
                            </div>
                                <table class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th width="400px">Vendor</th>
                                            <th width="100px" class="text-right">Due Amount</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="vendorDue">
                                        <?php
                                        $sql = "SELECT 
                                                    vd.vendor_due_id, 
                                                    vd.vendor_id, 
                                                    vm.vendor_name, 
                                                    vd.due_amount,
                                                    vd.outstanding_update
                                                FROM vendor_due vd
                                                LEFT JOIN vendor_master vm ON vm.vendor_id = vd.vendor_id
                                                ORDER BY vm.vendor_name";

                                        $query = mysqli_query($conn, $sql);

                                        while ($due = mysqli_fetch_array($query)) { 
                                            $vendor_due_id = $due['vendor_due_id'];
                                            $vendor_name = $due['vendor_name'];
                                            $due_amount = number_format((float)$due['due_amount'], 2, '.', '');
                                            $outstanding_update = $due['outstanding_update'];

                                            // Apply consistent styling to both span and input
                                            $commonStyle = "style='width:100px; display:inline-block; text-align:right;'";
                                            
                                            $dueAmountField = ($outstanding_update == 1) 
                                                ? "<span class='due-amount-text' $commonStyle>$due_amount</span>"
                                                : "<input type='text' name='due_amount' class='form-control due-amount-input' value='$due_amount' $commonStyle>";
                                            $hideButton = ($outstanding_update == 1) ? "style='display:none;'" : "";
                                        ?>
                                        <tr>
                                            <td  width="400px"><?php echo $vendor_name; ?></td>
                                            <td  width="100px" class="text-right">
                                                <form class="update-form" method="POST">
                                                    <input type="hidden" name="vendor_due_id" value="<?php echo $vendor_due_id; ?>">
                                                    <?php echo $dueAmountField; ?>
                                            </td>
                                            <td>
                                                    <button type="submit" class="btn btn-sm btn-primary update-due" <?php echo $hideButton; ?>>
                                                        Update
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
$(document).ready(function() {
    $(".update-form").on("submit", function(e) {
        e.preventDefault();
        
        var form = $(this);
        var row = form.closest('tr');
        var inputField = form.find(".due-amount-input");
        var updateButton = row.find(".update-due"); // Changed targeting
        var newDueAmount = inputField.val().trim();

        if (newDueAmount === "" || isNaN(newDueAmount)) {
            alert("Please enter a valid due amount!");
            return;
        }

        $.ajax({
            url: "update_due_amount.php",
            type: "POST",
            data: form.serialize(),
            success: function(response) {
                if (response.trim() === "success") {
                    alert("Due Amount updated successfully!");
                    
                    var formattedAmount = parseFloat(newDueAmount).toFixed(2);
                    
                    inputField.replaceWith(
                        $('<span/>', {
                            'class': 'due-amount-text',
                            'text': formattedAmount
                        })
                    );
                    
                    // More explicit hide methods
                    updateButton.css('display', 'none'); // Option 1
                    // or
                    // updateButton.hide(); // Option 2
                    // or
                    // updateButton.addClass('d-none'); // Option 3 (Bootstrap class)
                } else {
                    alert("Error updating Due Amount: " + response);
                }
            },
            error: function(xhr, status, error) {
                alert("AJAX request failed: " + error);
            }
        });
    });
});
        </script>

<script>
        $(document).ready(function () {
            $("#searchInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#vendorDue tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>

   
</body>

</html>