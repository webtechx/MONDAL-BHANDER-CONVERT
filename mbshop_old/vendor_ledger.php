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
    <title>Vendor Transactions Report</title>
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
                        <h5><b>Vendor Transactions Report</b></h5>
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
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Vendor Payment Ledger Details</div>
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
                                        <form action="" method="post" enctype="multipart/form-data">
                                          
                                        <!-- SELECT `vendor_payment_id`, `vendor_id`, `tnx_date`, `tnx_amount`, `trans_mode_id`, `tnx_remarks`, `tnx_file` FROM `vendor_payment` WHERE 1 -->
                                            <div class="row">
                                                <div class="col-2">
                                                    <label><b>From Date</b></label>
                                                    <input type="date" class="form-control" name="from_date" value="<?php if(isset($_POST['from_date'])){ echo $_POST['from_date'];}?>" >
                                                </div>
                                                <div class="col-2 ">
                                                    <label><b>To Date</b>  </label>
                                                    <input type="date" class="form-control" name="to_date" value="<?php if(isset($_POST['to_date'])){ echo $_POST['to_date'];}?>" >
                                                </div>
                                                <div class="col-3 ">
                                                    <label><b>Vendor</b> <span class="text-danger">*</span></label>
                                                    <select class="form-control" name="vendor_id" id="vendor_id" required>
                                                        <option value="" selected>Choose Vendor</option>
                                                        <?php
                                                        $sql = mysqli_query($conn, "SELECT * FROM vendor_master ORDER BY vendor_name");
                                                        while ($fetch1 = mysqli_fetch_array($sql)) { ?>
                                                            <option value="<?php echo $fetch1['vendor_id']; ?>" <?php if((isset($_POST['vendor_id'])) && ($_POST['vendor_id']==$fetch1['vendor_id'])){ echo "selected";}?>><?php echo $fetch1['vendor_name']; ?></option>
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                                 
                                                 

                                                <div class="col-sm-1 form-group">
                                                    <label>&nbsp;</label>
                                                    <div>
                                                        <button class="btn btn-success" name="search" type="submit">Search</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <?php 
            if(isset($_REQUEST['from_date']))
            {
            ?>

            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Vendor Payment Ledger</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                            <table class="table" >
                                <thead class="bg-primary text-white">
                                        <tr>
                                            <th class="text-center">Date</th>
                                            <th class="text-center">Particular</th>
                                            <th class="text-right">Receive</th>
                                            <th class="text-right">Payment</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $from_date='';
                                        $to_date='';  
                                        $vendor_id="";

                                        $early_from_date="";
                                        $early_to_date="";

                                        $early_site_received=0;
                                        $early_site_payment=0;
                                        $total_early_site_received=0;
                                        $total_early_site_payment=0;

                                        if($_POST['vendor_id'] !=''){
                                            $vendor_id=$_POST['vendor_id'];
                                        }


                                        if($_POST['from_date'] !=''){
                                            $from_date=$_POST['from_date'];
                                            $early_from_date1=" AND purchase_date<'$from_date' ";
                                            $early_from_date2=" AND tnx_date<'$from_date' ";
                                        }
                                        
                                        $early_difference=0;


                                        






                                        //receive
                                        // SELECT `vendor_purchase_id`, `vendor_id`, `purchase_date`, `bill_no`, `bill_amount`, `remarks`, `bill_file` FROM `vendor_purchase` WHERE 1

                                        //payment
                                        //SELECT `vendor_payment_id`, `vendor_purchase_id`, `vendor_id`, `tnx_date`, `tnx_amount`, `trans_mode_id`, `tnx_remarks`, `tnx_file` FROM `vendor_payment` WHERE 1


                                        if($_POST['from_date'] !=''){
                                            $sql1="(SELECT bill_amount as recieve, null as payment FROM vendor_purchase as Rec WHERE vendor_id={$vendor_id} {$early_from_date1})
                                            UNION ALL
                                            (SELECT null as recieve,tnx_amount as payment  FROM vendor_payment as Pay WHERE vendor_id={$vendor_id} {$early_from_date2})";
                                            $result=mysqli_query($conn,$sql1);
                                            while($row=mysqli_fetch_array($result))
                                            {
                                                


                                                $total_early_site_received=$total_early_site_received+$row['recieve'];
                                                $total_early_site_payment=$total_early_site_payment+$row['payment'];

                                            }


                                            if($total_early_site_received>$total_early_site_payment)
                                            {
                                                $early_difference_rec=$total_early_site_received-$total_early_site_payment;
                                            }
                        
                                            if($total_early_site_received<$total_early_site_payment)
                                            {
                                                $early_difference_pay=$total_early_site_payment - $total_early_site_received;
                                            }
                                        }
                                        ?>
                                        <tr>
                                            <td class="text-center border">-</td>
                                            <td class="text-center border"><?php if($total_early_site_received>$total_early_site_payment){echo "B/D" ;}?> <?php if($total_early_site_received<$total_early_site_payment){echo "B/D" ;}?></td>
                                            <td class="text-right border"><?php if($total_early_site_received>$total_early_site_payment){echo  number_format($early_difference_rec , 2);}?></td>
                                            <td class="text-right border"><?php if($total_early_site_received<$total_early_site_payment){echo number_format($early_difference_pay ,2) ;}?></td>
                                        </tr>
                                        <?php
                                        $rec_f_d='';
                                        $pay_f_d='';
                                        $rec_t_d="";
                                        $pay_t_d="";
                                        if($_POST['from_date'] !='')
                                        {
                                            $from_date=$_POST['from_date'];
                                            $rec_f_d="AND Rec.purchase_date >= '$from_date'";
                                            $pay_f_d="AND Pay.tnx_date >= '$from_date'";
                                        }

                                        if($_POST['to_date'] !='')
                                        {
                                            $to_date=$_POST['to_date'];
                                            $rec_t_d="AND Rec.purchase_date <= '$to_date'";
                                            $pay_t_d="AND Pay.tnx_date <= '$to_date'";
                                        }

                                        //receive
                                        // SELECT `vendor_purchase_id`, `vendor_id`, `purchase_date`, `bill_no`, `bill_amount`, `remarks`, `bill_file` FROM `vendor_purchase` WHERE 1

                                        //payment
                                        //SELECT `vendor_payment_id`, `vendor_purchase_id`, `vendor_id`, `tnx_date`, `tnx_amount`, `trans_mode_id`, `tnx_remarks`, `tnx_file` FROM `vendor_payment` WHERE 1

                                        $sql2="
                                        
                                        (SELECT purchase_date AS trans_date, bill_amount AS receive_amt, NULL AS payment_amt, CONCAT('Received/bill no - ',bill_no) AS particulars FROM vendor_purchase AS Rec WHERE vendor_id = '$vendor_id' {$rec_f_d} {$rec_t_d} )
                                        
                                        UNION ALL
                                        
                                        (SELECT tnx_date AS trans_date, NULL AS receive_amt, tnx_amount AS payment_amt, CONCAT('Payment/',tm.mode_name,'/',tnx_remarks) AS particulars FROM vendor_payment AS Pay JOIN transaction_modes tm ON tm.trans_mode_id=Pay.trans_mode_id WHERE vendor_id = '$vendor_id' {$pay_f_d} {$pay_t_d}) 
                                        
                                        ORDER BY trans_date;";

                                        $result2=mysqli_query($conn,$sql2);
                                        $total_receive_amt=0;
                                        $total_payment_amt=0;
                                        while($row2=mysqli_fetch_array($result2))
                                        {
                                            $trans_date=$row2['trans_date'];
                                            $recieve_amt=$row2['receive_amt'];
                                            $total_receive_amt += $recieve_amt;
                                            $payment_amt=$row2['payment_amt'];
                                            $total_payment_amt += $payment_amt;
                                            $particulars=$row2['particulars'];

                                            if($recieve_amt!='')
                                            {  
                                        ?>
                                            <tr>
                                                <td class="text-center border"><?php echo date('d/m/Y', strtotime($trans_date)); ?></td>
                                                <td class="text-center border"><?php echo $particulars; ?></td>
                                                <td class="text-right border"><?php echo number_format($recieve_amt ,2); ?></td>
                                                <td class="border"></td>
                                                
                                            </tr>
                                            <?php
                                            }
                                            if($payment_amt!='')
                                            {
                                            ?>
                                            <tr>
                                                
                                                <td class="text-center border"><?php echo date('d/m/Y', strtotime($trans_date)); ?></td>
                                                <td class="text-center border"><?php echo $particulars; ?></td>
                                                <td class="border"></td>
                                                <td class="text-right border"><?php echo number_format($payment_amt ,2); ?></td>
                                            </tr>
                                        <?php
                                            }
                                        }
                                        if($total_early_site_received>=$total_early_site_payment)
                                        {
                                            $early_difference_pay=0;
                                           
                                        }
                    
                                        if($total_early_site_received<=$total_early_site_payment)
                                        {
                                            $early_difference_rec=0;
                                        }
                                        
                                        $total_receive_amt += $early_difference_rec;
                                        $total_payment_amt += $early_difference_pay;
                                        $max_value=$total_receive_amt;
                                        $max_value=0;
                                        $due_value=0;
                                        $additional_value=0;

                                        if($total_receive_amt>$total_payment_amt){
                                            $due_value=$total_receive_amt-$total_payment_amt;
                                            $max_value=$total_receive_amt;
                                        }
                                        if($total_receive_amt<$total_payment_amt){
                                            $additional_value=$total_payment_amt-$total_receive_amt;
                                            $max_value=$total_payment_amt;
                                        }
                                        ?>
                                        <tr>
                                            <td class="text-center border">-</td>
                                            <td class="text-center border"><?php echo ($total_receive_amt < $total_payment_amt) ? "C/D":'';?><?php echo ($total_receive_amt > $total_payment_amt) ? "C/D":'';?></td>
                                            <td class="text-right border"><?php echo ($total_receive_amt < $total_payment_amt) ? number_format($additional_value,2):'';?></td>
                                            <td class="text-right border"><?php echo ($total_receive_amt > $total_payment_amt) ? number_format($due_value,2):'';?></td>
                                            
                                        </tr>
                                        <tr class="bg-secondary">
                                            <td class="text-right border font-bold text-white" colspan="2">TOTAL</td>
                                            <td class="text-right border text-white"><b><?php echo number_format($max_value,2);?></b></td>
                                            <td class="text-right border text-white"><b><?php echo number_format($max_value,2);?></b></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
 

            </div>

            <?php
            }
            ?>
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
            $('#vendor_id').select2({
                placeholder: "Select Vendor Name",
                allowClear: true,
                width: '100%'
            });

        });
    </script>
</body>

</html>