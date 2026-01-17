<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Master</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .short-name-message, .barcode-message {
            font-size: 12px;
            margin-top: 5px;
        }
        .short-name-message.error, .barcode-message.error {
            color: red;
        }
        .short-name-message.success, .barcode-message.success {
            color: green;
        }
        tr {
            background-color: #fff;
        }
        tr:nth-child(even) {
            background-color: #237ABD1E;
        }
        th, td {
            font-size: 13px;
        }
        .barcode-container {
            margin-bottom: 10px;
        }
        .barcode-container img {
            max-width: 100%;
            margin-top: 5px;
        }
        .radio-group {
            margin-bottom: 15px;
        }
        .table td, .table th {
            padding: 0;
            padding-left: 10px;
            padding-right: 10px;
        }
        .form-group.text-right button {
            margin-left: 10px;
        }
    </style>
    <script>
        function myFunction() {
            return confirm("Are you sure to delete?");
        }
        function convert_data_to_upper(x) {
            x.value = x.value.toUpperCase();
        }
        function check_decimal(x) {
            var str = "0123456789.";
            let i = 0, number_of_decimal_point = 0;
            while (i < x.value.length) {
                if (str.indexOf(x.value.charAt(i)) == -1) {
                    x.value = x.value.substring(0, i);
                    return false;
                }
                if (x.value.charAt(i) === '.') {
                    number_of_decimal_point++;
                    if (number_of_decimal_point > 1) {
                        x.value = x.value.substring(0, i);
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
   $original_short_name = '';
$unit_price_rows = [];   // will store all unit rows for edit

if (isset($_GET['xedit'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['product_id']);

    // 1) Load product_master data
    $query = mysqli_query($conn, "SELECT * FROM product_master WHERE product_id='$product_id'");
    if ($fetch = mysqli_fetch_assoc($query)) {
        $product_name        = $fetch['product_name'];
        $product_shot_name   = $fetch['product_shot_name'];
        $original_short_name = $product_shot_name;  
        $product_category_id = $fetch['product_category_id'];
        $product_mrp         = $fetch['product_mrp'];
        $whole_sale_price    = $fetch['whole_sale_price'];
        $hot_item            = $fetch['hot_item'];
    }

    // 2) Load ALL unit rows from product_unit_price_master
    $unit_q = mysqli_query(
        $conn,
        "SELECT unit_id, new_purchas_price, sale_price 
         FROM product_unit_price_master 
         WHERE product_id = '$product_id'
         ORDER BY unit_id"
    );

    while ($urow = mysqli_fetch_assoc($unit_q)) {
        $unit_price_rows[] = [
            'unit_id'    => $urow['unit_id'],
            'new_purchas_price'  => $urow['new_purchas_price'],
            'sale_price' => $urow['sale_price'],
        ];
    }
}

// If no unit rows (new product or no data), create one empty row for form
if (empty($unit_price_rows)) {
    $unit_price_rows[] = [
        'unit_id'    => '',
        'new_purchas_price'  => '',
        'sale_price' => '',
    ];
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
                    <li>
                        <a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a>
                    </li>
                    <li class="header-name">
                        <h5><b>Product Master</b></h5>
                    </li>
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
                    <div class="col-md-12 pl-1 pr-1">
                        <div class="ibox">
                            <div class="ibox-body">
                                <div id="alert-message"></div>
                                <form id="product-form" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="product_id" id="product_id" value="<?php if(isset($product_id)) echo htmlspecialchars($product_id); ?>">
                                    <input type="hidden" id="original_short_name" value="<?php if(isset($original_short_name)) echo htmlspecialchars($original_short_name); ?>">
                                   
                                    <!-- =========================================================================================================== -->
                                    <div class="row">
                                         <div  style="width: 65%;"> 
                                            <div class="row">
                                                <div class="form-group" style="width: 30%; padding-left: 15px;">
                                                    <label><strong>Product Name</strong> <span class="text-danger">*</span></label>
                                                    <input class="form-control" type="text" name="product_name" id="product_name" placeholder="Enter Product Name" 
                                                        value="<?php if(isset($product_name)) echo htmlspecialchars($product_name); ?>" onkeyup="convert_data_to_upper(this);" required>
                                                </div>
                                                <div class="p-0 form-group" style="width: 15%;">
                                                    <label><strong>Short Name</strong> <span class="text-danger">*</span></label>
                                                    <input class="form-control" type="text" name="product_shot_name" id="product_shot_name" placeholder="Enter Name" 
                                                        value="<?php if(isset($product_shot_name)) echo htmlspecialchars($product_shot_name); ?>" onkeyup="convert_data_to_upper(this);" required>
                                                    <div id="short-name-message" class="short-name-message text-center"></div>
                                                </div>
                                                <div class="pl-0 form-group" style="width: 23%;">
                                                    <label><strong>Category</strong></label>
                                                    <select class="form-control" name="product_category_id" id="product_category_id">
                                                        <option value="">Select Category</option>
                                                        <?php
                                                        $category_query = "SELECT * FROM product_category ORDER BY product_category_name";
                                                        $category_result = mysqli_query($conn, $category_query);
                                                        while ($category_fetch = mysqli_fetch_assoc($category_result)) {
                                                            $selected = (isset($product_category_id) && $product_category_id == $category_fetch['product_category_id']) ? "selected" : "";
                                                            echo "<option value='{$category_fetch['product_category_id']}' $selected>{$category_fetch['product_category_name']}</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="p-0 form-group" style="width: 15%;">
                                                    <label><strong>MRP</strong></label>
                                                    <input class="form-control" type="text" name="product_mrp" id="product_mrp" onkeyup="check_decimal(this);" placeholder="0.00" 
                                                        value="<?php if(isset($product_mrp)) echo htmlspecialchars($product_mrp); ?>">
                                                </div>
                                                <div class="pr-0 form-group" style="width: 15%; padding-right: 15px;">
                                                    <label><strong>Whole Sale</strong></label>
                                                    <input class="form-control" type="text" name="whole_sale_price" id="whole_sale_price" onkeyup="check_decimal(this);" placeholder="0.00" 
                                                        value="<?php if(isset($whole_sale_price)) echo htmlspecialchars($whole_sale_price); ?>">
                                                </div>                                               
                                                <div class="pr-0 pl-3  form-group" style="width: 15%;">
                                                    <?php
                                                        // Determine current value (0 = No, 1 = Yes). Safe fallbacks if variable not set.
                                                        $hot_item_val = 'NO';
                                                        if (isset($product_id)) {
                                                            if (isset($fetch) && isset($fetch['hot_item'])) {
                                                                $hot_item_val = $fetch['hot_item'];
                                                            } elseif (isset($hot_item)) {
                                                                $hot_item_val = $hot_item;
                                                            }
                                                        }
                                                    ?>
                                                    <label><strong>Hot Item</strong></label>
                                                    <div class="radio-group">
                                                        <div class="mr-3">
                                                            <input type="radio" name="hot_item" value="YES" <?php echo $hot_item_val === 'YES' ? 'checked' : ''; ?>> Yes
                                                        </div>
                                                        <div class="mt-4" >
                                                            <input type="radio" name="hot_item" value="NO" <?php echo $hot_item_val === 'NO' ? 'checked' : ''; ?>> No
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pr-0 form-group" style="width: 30%;">
                                                    <label><strong>Barcode Entry Type</strong></label>
                                                    <div class="radio-group">
                                                        <input type="radio" name="barcode_entry_type" id="manual_entry" value="manual" checked>
                                                        <label for="manual_entry">Manual Barcode Entry</label>
                                                    </div>
                                                    <div class="radio-group">
                                                        <input type="radio" name="barcode_entry_type" id="generate_barcode" value="generate">
                                                        <label for="generate_barcode">Generate Barcode</label>
                                                    </div>
                                                </div>
                                                
                                                <div class="pr-0 form-group" style="width: 23%;">
                                                    <div id="barcode-container">
                                                        <div class="barcode-container">
                                                            <input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" >
                                                            <div class="barcode-message"></div>
                                                            <img style="display: none;" alt="Barcode Image">
                                                        </div>
                                                    </div>
                                                    <div id="generate-button" style="display: none;">
                                                        <button class="btn btn-info w-100" type="button" id="generate_barcode_btn">Generate</button>
                                                    </div>
                                                
                                                </div>
                                            </div>
                                         </div>
                                         <div style="width: 35%;"> 
                                            <div class="row">                                                            
                                                <div class="" style="width: 40%; padding-left: 15px;">
                                                    <label><strong>Unit</strong> <span class="text-danger">*</span></label>
                                                </div>
                                                <div class="col-sm-3 p-0">
                                                    <label><strong>New Price</strong> <span class="text-danger">*</span></label>
                                                </div>
                                                <div class="col-sm-3 p-0">
                                                    <label><strong>Sales Price</strong> <span class="text-danger">*</span></label>
                                                </div>
                                                <div class="" style="width: 10%;">
                                                    <label>&nbsp;</label>
                                                </div>
                                            </div>
                                            <?php
                                            // Fetch unit_master options once
                                            $unit_options = [];
                                            $unit_query = "SELECT * FROM unit_master ORDER BY unit_name";
                                            $unit_result = mysqli_query($conn, $unit_query);
                                            while ($unit = mysqli_fetch_assoc($unit_result)) {
                                                $unit_options[] = $unit; // store for reuse
                                            }
                                            ?>

                                            <?php foreach ($unit_price_rows as $index => $urow): ?>
                                                <div class="row unit-row">                                                            
                                                    <div class="form-group" style="width: 40%; padding-left: 15px; ">
                                                        <select class="form-control" name="unit_id[]" required>
                                                            <option value="">Select Unit</option>
                                                            <?php foreach ($unit_options as $unit): 
                                                                $selected = ($urow['unit_id'] !== '' && $urow['unit_id'] == $unit['unit_id']) ? 'selected' : '';
                                                            ?>
                                                                <option value="<?php echo $unit['unit_id']; ?>" <?php echo $selected; ?>>
                                                                    <?php echo htmlspecialchars($unit['unit_name']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-sm-3 p-0 form-group">
                                                        <input class="form-control" type="text" name="new_purchas_price[]" 
                                                            onkeyup="check_decimal(this);" placeholder="0.00"
                                                            value="<?php echo htmlspecialchars($urow['new_purchas_price']); ?>">
                                                    </div>
                                                    <div class="col-sm-3 p-0 form-group">
                                                        <input class="form-control" type="text" name="sales_price[]" 
                                                            onkeyup="check_decimal(this);" placeholder="0.00"
                                                            value="<?php echo htmlspecialchars($urow['sale_price']); ?>" required>
                                                    </div>
                                                    <div class="form-group" style="width: 10%;">
                                                        <button type="button" class="btn btn-primary add-row-btn">
                                                            <i class="fa fa-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>


                                            <div class="row">
                                                 <div class="form-group text-right" style="width: 100%; padding-right: 5px;">
                                                    <?php 
                                                    if (isset($_GET['xedit'])) {?> 
                                                    <button class="btn btn-danger" type="button" id="cancel-btn">Cancel</button><?php } else{?>
                                                    <button class="btn btn-secondary" type="button" id="reset-btn">Reset</button>
                                                    <?php } ?>
                                                    <button class="mr-2 btn <?php echo isset($_GET['xedit']) ? 'btn-warning' : 'btn-success'; ?>" id="submit-btn" type="submit" <?php echo isset($product_shot_name) ? '' : 'disabled'; ?>> <?php echo isset($_GET['xedit']) ? 'Update' : 'Submit'; ?></button>
                                                </div>
                                            </div>
                                         </div>
                                    </div>
                                    <!-- =========================================================================================================== -->

                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="page-content fade-in-up">
                    <div class="row">
                        <div class="col-lg-12 pl-1 pr-1">
                            <div class="ibox">
                                <div class="ibox-head">
                                    <div class="ibox-title d-flex pt-3">
                                        <div>Product Details</div>
                                    </div>
                                    <div class="ibox-title d-flex pt-3">
                                        <input class="form-control" style="width: 100%;" type="text" id="barcode_search" placeholder="Scan or Enter Barcode" autofocus>
                                    </div>
                                </div>
                                <div class="ibox-body">
                                    <table class="table">
                                        <thead>
                                            <tr class="bg-primary">
                                                <th class="text-white text-center">Barcode</th>
                                                <th class="text-white">Product Name</th>
                                                <th class="text-left text-white">Category</th>
                                                <!-- <th class="text-left text-white">Hot Item</th> -->
                                                <th class="text-right text-white">MRP</th>
                                                <th class="text-right text-white">Whole Sale</th>
                                                <th class="text-center text-white">Unit</th>
                                                <th class="text-right text-white">New Price</th>
                                                <th class="text-right text-white">Sales Price</th>
                                                <th class="text-right text-white">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="productTable"></tbody>
                                    </table>
                                    <div id="loading" style="display: none; text-align: center;">Loading...</div>
                                </div>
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
    <script>
    $(document).ready(function () {

        // Take a clean copy of the first .unit-row as template
        var $templateRow = $('.unit-row').first().clone(false);

        // Remove any selected values from template
        $templateRow.find('input[type="text"]').val('');
        $templateRow.find('select').val('');

        function refreshUnitOptions() {
            var selectedUnits = [];

            // Collect all selected unit values
            $('select[name="unit_id[]"]').each(function () {
                var val = $(this).val();
                if (val !== '') {
                    selectedUnits.push(val);
                }
            });

            // For each select, disable options used in other rows
            $('select[name="unit_id[]"]').each(function () {
                var $select = $(this);
                var currentVal = $select.val();

                $select.find('option').each(function () {
                    var $option = $(this);
                    var opVal = $option.val();

                    if (opVal === '') {
                        // "Select Unit" always enabled
                        $option.prop('disabled', false);
                        return;
                    }

                    if (selectedUnits.includes(opVal) && opVal !== currentVal) {
                        $option.prop('disabled', true);   // used in another row
                    } else {
                        $option.prop('disabled', false);  // free to use
                    }
                });
            });
        }

        function refreshButtons() {
            var $rows = $('.unit-row');

            $rows.each(function (index) {
                var $btn = $(this).find('button[type="button"]');

                if ($rows.length === 1) {
                    // Only 1 row → PLUS only
                    $btn
                        .removeClass('btn-danger remove-row-btn')
                        .addClass('btn-primary add-row-btn')
                        .html('<i class="fa fa-plus"></i>');
                } else {
                    if (index === 0) {
                        // First row → Always PLUS
                        $btn
                            .removeClass('btn-danger remove-row-btn')
                            .addClass('btn-primary add-row-btn')
                            .html('<i class="fa fa-plus"></i>');
                    } else {
                        // All other rows → MINUS
                        $btn
                            .removeClass('btn-primary add-row-btn')
                            .addClass('btn-danger remove-row-btn')
                            .html('<i class="fa fa-minus"></i>');
                    }
                }
            });
        }


        // --- Add new row on + click ---
        $(document).on('click', '.add-row-btn', function () {
            var $newRow = $templateRow.clone(false);

            // Clean values (safety)
            $newRow.find('input[type="text"]').val('');
            $newRow.find('select').val('');

            // Append new row after last one
            $('.unit-row').last().after($newRow);

            refreshButtons();
            refreshUnitOptions();
        });

        // --- Remove row on - click ---
        $(document).on('click', '.remove-row-btn', function () {
            $(this).closest('.unit-row').remove();

            refreshButtons();
            refreshUnitOptions();
        });

        // --- When unit changes, recalc disabled options ---
        $(document).on('change', 'select[name="unit_id[]"]', function () {
            refreshUnitOptions();
        });

        // Initial setup (for first load / edit mode)
        refreshButtons();
        refreshUnitOptions();

    });
    </script>







    <script>
        $(document).ready(function () {
            let offset = 0;
            let isLoading = false;
            let hasMore = true;
            let isShortNameValid = <?php echo isset($product_shot_name) ? 'true' : 'false'; ?>;
            let isBarcodeValid = true;
            let tempBarcode = '';
            let isBarcodeGenerated = false;
            let isSubmitting = false;

            // Initialize Select2
            $('#product_category_id, #unit_id').select2({
                width: '100%',
                minimumResultsForSearch: 1 // Enable search for Select2
            });

            // Function to reset the form
           // keepCategory = true  → do NOT clear category
            // keepCategory = false → clear everything (current behaviour)
            function resetForm(keepCategory) {

                // 🔹 Remember category if we want to keep it
                let currentCategory = '';
                if (keepCategory === true) {
                    currentCategory = $('#product_category_id').val();
                }

                $('#product_id').val('');
                $('#product_name').val('');
                $('#product_shot_name').val('');

                // Category: either clear or restore
                if (keepCategory === true) {
                    $('#product_category_id').val(currentCategory).trigger('change');
                } else {
                    $('#product_category_id').val('').trigger('change');
                }

                // These old single-unit fields (safe to clear)
                $('#unit_id').val('').trigger('change');
                $('#product_mrp').val('');
                $('#whole_sale_price').val('');
                $('#old_purchas_price').val('');
                $('#new_purchas_price').val('');
                $('#sales_price').val('');

                $('#short-name-message').text('').removeClass('error success');

                // ---------- Barcode section ----------
                $('#barcode-container').html(
                    '<div class="barcode-container">' +
                        '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" autofocus>' +
                        '<div class="barcode-message"></div>' +
                        '<img style="display: none;" alt="Barcode Image">' +
                    '</div>'
                );
                $('#manual_entry').prop('checked', true).prop('disabled', false);
                $('#generate_barcode').prop('disabled', false);
                $('#generate-button').hide();

                $('#submit-btn')
                    .text('Submit')
                    .removeClass('btn-warning')
                    .addClass('btn-success')
                    .prop('disabled', true);

                $('#original_short_name').val('');

                isBarcodeGenerated = false;
                $('#generate_barcode_btn').prop('disabled', false);
                isBarcodeValid = true;
                isShortNameValid = false;
                tempBarcode = '';
                $('.barcode-input').prop('disabled', false);
                $('#barcode_search').prop('disabled', false).focus();

                // ---------- 🔹 RESET UNIT ROWS ----------
                var $rows = $('.unit-row');

                // Remove all rows except the first
                $rows.not(':first').remove();

                // Clear the first row fields
                var $firstRow = $('.unit-row').first();
                $firstRow.find('select[name="unit_id[]"]').val('');
                $firstRow.find('input[name="new_purchas_price[]"]').val('');
                $firstRow.find('input[name="sales_price[]"]').val('');

                // Make sure first row button is a PLUS (add-row)
                var $btn = $firstRow.find('button[type="button"]');
                $btn
                    .removeClass('btn-danger remove-row-btn')
                    .addClass('btn-primary add-row-btn')
                    .html('<i class="fa fa-plus"></i>');

                // ---------- URL + table + paging ----------
                window.history.replaceState({}, document.title, 'product_master.php');
                offset = 0;
                hasMore = true;
                $('#productTable').html('');
                loadProducts(false);
            }



            // Show message in edit mode
            if ($('#product_id').val()) {
                $('.barcode-message').text('Barcodes can only be added for new products.').addClass('error').removeClass('success');
                $('.barcode-input').prop('disabled', true);
                $('#manual_entry, #generate_barcode').prop('disabled', true);
                $('#generate_barcode_btn').prop('disabled', true);
            }

            function showAlert(message, type = 'success') {
                $('#alert-message').html(
                    `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        <strong>${message}</strong>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">×</span>
                        </button>
                    </div>`
                );
            }

            function checkShortName() {
                let shortName = $('#product_shot_name').val().trim();
                let productId = $('#product_id').val();
                let originalShortName = $('#original_short_name').val().trim();

                if (shortName.length < 1) {
                    $('#short-name-message').text('Name is required').addClass('error').removeClass('success');
                    $('#submit-btn').prop('disabled', true);
                    isShortNameValid = false;
                    updateBarcodeSearchState();
                    return;
                }

                if (productId && shortName === originalShortName) {
                    $('#short-name-message').text('Name unchanged').addClass('success').removeClass('error');
                    $('#submit-btn').prop('disabled', !isBarcodeValid || isSubmitting);
                    isShortNameValid = true;
                    updateBarcodeSearchState();
                    return;
                }

                $.ajax({
                    url: 'product_actions.php',
                    type: 'POST',
                    data: {
                        action: 'check_short_name',
                        product_shot_name: shortName,
                        product_id: productId
                    },
                    dataType: 'json',
                    success: function (response) {
                        console.log('check_short_name response:', response);
                        if (response.exists) {
                            $('#short-name-message').text('Name already exists').addClass('error').removeClass('success');
                            $('#submit-btn').prop('disabled', true);
                            isShortNameValid = false;
                        } else {
                            $('#short-name-message').text('Name available').addClass('success').removeClass('error');
                            $('#submit-btn').prop('disabled', !isBarcodeValid || isSubmitting);
                            isShortNameValid = true;
                        }
                        updateBarcodeSearchState();
                    },
                    error: function (xhr, status, error) {
                        console.log('check_short_name error:', { status, error, response: xhr.responseText });
                        $('#short-name-message').text('Error checking name: ' + error).addClass('error').removeClass('success');
                        $('#submit-btn').prop('disabled', true);
                        isShortNameValid = false;
                        updateBarcodeSearchState();
                    }
                });
            }

            function checkBarcode(barcodeInput) {
                return new Promise((resolve) => {
                    let barcode = barcodeInput.val().trim().replace(/[\r\n]+/g, '');
                    let productId = $('#product_id').val();
                    let isGenerated = isBarcodeGenerated && barcode === tempBarcode;

                    if (barcode.length < 1) {
                        barcodeInput.next('.barcode-message').text('').removeClass('error success');
                        barcodeInput.next('.barcode-message').next('img').hide();
                        resolve(true);
                        return;
                    }

                    if ($('#manual_entry').is(':checked') && !/^\d{1,16}$/.test(barcode)) {
                        barcodeInput.next('.barcode-message').text('Invalid barcode: Must be 1 to 16 digits').addClass('error').removeClass('success');
                        barcodeInput.next('.barcode-message').next('img').hide();
                        resolve(false);
                        return;
                    } else if ($('#generate_barcode').is(':checked') && !/^\d{13}$/.test(barcode)) {
                        barcodeInput.next('.barcode-message').text('Invalid barcode: Must be 13 digits').addClass('error').removeClass('success');
                        barcodeInput.next('.barcode-message').next('img').hide();
                        resolve(false);
                        return;
                    }

                    $.ajax({
                        url: 'product_barcode_actions.php',
                        type: 'POST',
                        data: {
                            action: 'check_barcode',
                            product_barcode_no: barcode,
                            product_id: productId,
                            is_generated: isGenerated ? 1 : 0
                        },
                        dataType: 'json',
                        success: function (response) {
                            console.log('check_barcode response:', response);
                            if (response.exists) {
                                barcodeInput.next('.barcode-message').text('Barcode already exists').addClass('error').removeClass('success');
                                if (response.barcode_image) {
                                    barcodeInput.next('.barcode-message').next('img').attr('src', response.barcode_image).show();
                                } else {
                                    barcodeInput.next('.barcode-message').next('img').hide();
                                }
                                resolve(false);
                            } else if (response.error) {
                                barcodeInput.next('.barcode-message').text(response.error).addClass('error').removeClass('success');
                                barcodeInput.next('.barcode-message').next('img').hide();
                                resolve(false);
                            } else {
                                barcodeInput.next('.barcode-message').text('Barcode available').addClass('success').removeClass('error');
                                if (isGenerated && response.temp_barcode_image) {
                                    barcodeInput.next('.barcode-message').next('img').attr('src', response.temp_barcode_image).show();
                                } else {
                                    barcodeInput.next('.barcode-message').next('img').hide();
                                }
                                resolve(true);
                            }
                        },
                        error: function (xhr, status, error) {
                            console.log('check_barcode error:', { status, error, response: xhr.responseText });
                            barcodeInput.next('.barcode-message').text('Error checking barcode: ' + error).addClass('error').removeClass('success');
                            barcodeInput.next('.barcode-message').next('img').hide();
                            resolve(false);
                        }
                    });
                });
            }

            async function validateAllBarcodes() {
                let allValid = true;
                const barcodeInputs = $('.barcode-input');
                console.log('Validating barcodes:', barcodeInputs.length);
                let barcodes = [];
                for (let input of barcodeInputs) {
                    let barcode = $(input).val().trim();
                    if (barcode) {
                        if (barcodes.includes(barcode)) {
                            $(input).next('.barcode-message').text('Duplicate barcode in form').addClass('error').removeClass('success');
                            allValid = false;
                        } else {
                            barcodes.push(barcode);
                            if (!(await checkBarcode($(input)))) {
                                allValid = false;
                            }
                        }
                    }
                }
                isBarcodeValid = allValid;
                $('#submit-btn').prop('disabled', !isShortNameValid || !isBarcodeValid || isSubmitting);
                updateBarcodeSearchState();
                console.log('All barcodes valid:', isBarcodeValid);
            }

            function generateBarcode() {
                if (tempBarcode !== '') {
                    $.ajax({
                        url: 'product_barcode_actions.php',
                        type: 'POST',
                        data: { action: 'cleanup_temp_barcode', barcode: tempBarcode },
                        dataType: 'json',
                        async: false,
                        success: function(response) {
                            console.log('cleanup_temp_barcode response:', response);
                        }
                    });
                    tempBarcode = '';
                }

                $.ajax({
                    url: 'product_barcode_actions.php',
                    type: 'POST',
                    data: { action: 'generate_barcode' },
                    dataType: 'json',
                    success: function (response) {
                        console.log('generate_barcode response:', response);
                        if (response.status === 'success' && /^\d{13}$/.test(response.barcode)) {
                            tempBarcode = response.barcode;
                            $('.barcode-input').val(response.barcode);
                            $('.barcode-input').next('.barcode-message').text('Barcode generated').addClass('success').removeClass('error');
                            $('.barcode-input').next('.barcode-message').next('img').attr('src', response.temp_barcode_image).show();
                            isBarcodeGenerated = true;
                            $('#generate_barcode_btn').prop('disabled', true);
                            validateAllBarcodes();
                        } else {
                            showAlert('Failed to generate valid 13-digit barcode.', 'danger');
                            isBarcodeValid = false;
                            $('#submit-btn').prop('disabled', true);
                            updateBarcodeSearchState();
                        }
                    },
                    error: function (xhr, status, error) {
                        console.log('generate_barcode error:', { status, error, response: xhr.responseText });
                        showAlert('Error generating barcode: ' + error, 'danger');
                        isBarcodeValid = false;
                        $('#submit-btn').prop('disabled', true);
                        updateBarcodeSearchState();
                    }
                });
            }

            function loadProducts(append = true) {
                if (isLoading || !hasMore) return;
                isLoading = true;
                $('#loading').show();

                $.ajax({
                    url: 'product_actions.php',
                    type: 'POST',
                    data: { 
                        action: 'fetch_products', 
                        offset: offset,
                        product_name: $('#product_name').val(),
                        product_shot_name: $('#product_shot_name').val(),
                        product_category_id: $('#product_category_id').val(),
                        barcode_search: $('#barcode_search').val().trim().replace(/[\r\n]+/g, '')
                    },
                    success: function (data) {
                        console.log('fetch_products response:', data);
                        if (data.trim() === '<tr><td colspan="9" class="text-center">No records found</td></tr>' || data.trim() === '') {
                            hasMore = false;
                            if (!append || offset === 0) {
                                $('#productTable').html('<tr><td colspan="9" class="text-center">No records found for barcode: ' + $('#barcode_search').val() + '</td></tr>');
                            }
                        } else {
                            if (append) {
                                $('#productTable').append(data);
                            } else {
                                $('#productTable').html(data);
                            }
                            let rowCount = $(data).filter('tr').length;
                            if (rowCount < 20) {
                                hasMore = false;
                            } else {
                                offset += 20;
                            }
                        }
                    },
                    error: function (xhr, status, error) {
                        console.log('fetch_products error:', { status, error, response: xhr.responseText });
                        showAlert('Failed to load products: ' + error, 'danger');
                    },
                    complete: function () {
                        isLoading = false;
                        $('#loading').hide();
                    }
                });
            }

            // Initial load
            loadProducts();

            // Check short name on edit load
            if ($('#product_shot_name').val()) {
                checkShortName();
            }

            // Toggle input fields based on radio selection
            $('input[name="barcode_entry_type"]').on('change', function() {
                $('#barcode-container').empty();
                $('#generate-button').hide();
                isBarcodeGenerated = false;
                $('#generate_barcode_btn').prop('disabled', false);
                tempBarcode = '';
                if ($(this).val() === 'manual') {
                    $('#barcode-container').html(
                        '<div class="barcode-container">' +
                        '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" autofocus>' +
                        '<div class="barcode-message"></div>' +
                        '<img style="display: none;" alt="Barcode Image">' +
                        '</div>'
                    );
                    $('#barcode-container .barcode-input').focus();
                    updateBarcodeSearchState();
                } else {
                    $('#barcode-container').html(
                        '<div class="barcode-container">' +
                        '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Generated Barcode" readonly>' +
                        '<div class="barcode-message"></div>' +
                        '<img style="display: none;" alt="Barcode Image">' +
                        '</div>'
                    );
                    $('#generate-button').show();
                    updateBarcodeSearchState();
                }
                validateAllBarcodes();
            });

            // Handle barcode input for manual entry with debounce
            let barcodeInputTimeout;
            $(document).on('input', '.barcode-input', function() {
                if ($('#manual_entry').is(':checked')) {
                    clearTimeout(barcodeInputTimeout);
                    let barcode = $(this).val().trim().replace(/[\r\n]+/g, '');
                    $(this).val(barcode);
                    barcodeInputTimeout = setTimeout(() => {
                        validateAllBarcodes();
                    }, 300);
                }
            });

            // Prevent form submission on Enter and add new barcode input
            $(document).on('keydown', '.barcode-input', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if ($('#manual_entry').is(':checked') && $(this).val().trim() !== '') {
                        checkBarcode($(this)).then(isValid => {
                            console.log('Barcode valid:', isValid, 'Value:', $(this).val());
                            if (isValid) {
                                let barcode = $(this).val().trim();
                                let existingBarcodes = $('.barcode-input').map(function() { return $(this).val().trim(); }).get();
                                let duplicateCount = existingBarcodes.filter(b => b === barcode).length;
                                if (duplicateCount > 1) {
                                    $(this).next('.barcode-message').text('Duplicate barcode in form').addClass('error').removeClass('success');
                                    isBarcodeValid = false;
                                    $('#submit-btn').prop('disabled', true);
                                    updateBarcodeSearchState();
                                    return;
                                }
                                let newInput = $('<div class="barcode-container">' +
                                    '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" autofocus>' +
                                    '<div class="barcode-message"></div>' +
                                    '<img style="display: none;" alt="Barcode Image">' +
                                    '</div>');
                                $('#barcode-container').append(newInput);
                                newInput.find('.barcode-input').focus();
                                validateAllBarcodes();
                            }
                        });
                    }
                }
            });

            // Generate barcode
            $('#generate_barcode_btn').on('click', generateBarcode);

            // Reset button → full reset (clear category)
            $('#reset-btn').on('click', function () {
                resetForm(false);
            });

            // Cancel button for edit mode → full reset too
            $('#cancel-btn').on('click', function() {
                resetForm(false);
            });

            // Infinite scroll
            $(window).scroll(function () {
                if ($(window).scrollTop() + $(window).height() > $(document).height() - 100 && hasMore && !isLoading) {
                    loadProducts();
                }
            });

            // Search on input
            $('#product_name, #product_shot_name').on('input', function () {
                offset = 0;
                hasMore = true;
                $('#productTable').html('');
                loadProducts(false);
            });

            // Search on category select
            $('#product_category_id').on('change', function () {
                offset = 0;
                hasMore = true;
                $('#productTable').html('');
                loadProducts(false);
                updateBarcodeSearchState();
            });

            // Barcode scanner and manual input handling with debounce
            let barcodeSearchTimeout;
            $('#barcode_search').on('input', function () {
                clearTimeout(barcodeSearchTimeout);
                let barcode = $(this).val().trim().replace(/[\r\n]+/g, '');
                console.log('Input barcode:', barcode);
                $(this).val(barcode);
                barcodeSearchTimeout = setTimeout(() => {
                    if (barcode.length >= 5) {
                        offset = 0;
                        hasMore = true;
                        $('#productTable').html('');
                        loadProducts(false);
                    } else {
                        $('#productTable').html('');
                    }
                }, 300);
            });

            // Clear barcode search input after search completes
            $('#barcode_search').on('change', function () {
                setTimeout(() => {
                    $(this).val('');
                    if (!$('#barcode_search').prop('disabled')) {
                        $('#barcode_search').focus();
                    }
                }, 500);
            });

            // Live checks
            $('#product_shot_name').on('keyup', checkShortName);

            // Toggle barcode_search based on form focus
            function updateBarcodeSearchState() {
                let isFormFocused = $(':focus').closest('#product-form').length > 0 || 
                                   $('.select2-container--open').length > 0 || 
                                   $(':focus').hasClass('select2-search__field');
                $('#barcode_search').prop('disabled', isFormFocused || isSubmitting);
                if (!$('#barcode_search').prop('disabled')) {
                    $('#barcode_search').focus();
                }
            }

            // Handle focus events on form inputs
            $('#product-form input:not([type="radio"]), #product-form select').on('focus', function() {
                updateBarcodeSearchState();
            });

            // Handle blur to re-enable barcode_search if no other form input is focused
            $('#product-form input:not([type="radio"]), #product-form select').on('blur', function() {
                setTimeout(() => {
                    updateBarcodeSearchState();
                }, 100);
            });

            // Handle barcode input focus
            $(document).on('focus', '.barcode-input', function() {
                updateBarcodeSearchState();
            });

            $(document).on('blur', '.barcode-input', function() {
                setTimeout(() => {
                    updateBarcodeSearchState();
                }, 100);
            });

            // Handle Select2 focus for category and unit individually
            $('#product_category_id').on('select2:open', function() {
                updateBarcodeSearchState();
                // Handle Select2 search input focus
                setTimeout(() => {
                    $('.select2-search__field').on('focus.select2search', function() {
                        updateBarcodeSearchState();
                    });
                }, 100);
            });

            $('#product_category_id').on('select2:close', function() {
                setTimeout(() => {
                    updateBarcodeSearchState();
                    $('.select2-search__field').off('focus.select2search');
                }, 100);
            });

            $('#unit_id').on('select2:open', function() {
                updateBarcodeSearchState();
                // Handle Select2 search input focus
                setTimeout(() => {
                    $('.select2-search__field').on('focus.select2search', function() {
                        updateBarcodeSearchState();
                    });
                }, 100);
            });

            $('#unit_id').on('select2:close', function() {
                setTimeout(() => {
                    updateBarcodeSearchState();
                    $('.select2-search__field').off('focus.select2search');
                }, 100);
            });

            // Form submission with submission lock
            $('#product-form').on('submit', function (e) {
                e.preventDefault();
                if (isSubmitting) {
                    showAlert('Form is already being submitted.', 'warning');
                    return;
                }
                if (!isShortNameValid) {
                    showAlert('Short name already exists or is invalid.', 'danger');
                    return;
                }
                if (!isBarcodeValid) {
                    showAlert('One or more barcodes are invalid or already exist.', 'danger');
                    return;
                }

                isSubmitting = true;
                $('#submit-btn').prop('disabled', true);
                let action = $('#product_id').val() ? 'update' : 'insert';
                let formData = new FormData(this);
                formData.append('action', action);
                let uniqueBarcodes = new Set();
                let barcodes = [];
                $('.barcode-input').each(function() {
                    let barcode = $(this).val().trim();
                    if (barcode && ($('#manual_entry').is(':checked') ? /^\d{1,16}$/.test(barcode) : /^\d{13}$/.test(barcode))) {
                        if (!uniqueBarcodes.has(barcode)) {
                            uniqueBarcodes.add(barcode);
                            barcodes.push({
                                barcode: barcode,
                                is_generated: (barcode === tempBarcode && isBarcodeGenerated) ? 1 : 0
                            });
                        }
                    }
                });
                console.log('Collected barcodes:', barcodes);
                formData.delete('product_barcodes[]');
                barcodes.forEach(item => {
                    formData.append('product_barcodes[]', item.barcode);
                    formData.append('is_generated[]', item.is_generated);
                });

                console.log('Submitting form with action:', action);
                $.ajax({
                    url: 'product_actions.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function (response) {
                        console.log('product_actions response:', response);
                        showAlert(response.message, response.status);
                        if (response.status === 'success') {
                             resetForm(true);
                            // ✅ Reset dynamic Unit rows to default (only 1 empty row)
                            var $rows = $('.unit-row');

                            // Remove all rows except the first
                            $rows.not(':first').remove();

                            // Clear the first row fields
                            var $firstRow = $('.unit-row').first();
                            $firstRow.find('select[name="unit_id[]"]').val('');
                            $firstRow.find('input[name="new_purchas_price[]"]').val('');
                            $firstRow.find('input[name="sales_price[]"]').val('');

                            // Make sure first row button is a PLUS (add-row)
                            var $btn = $firstRow.find('button[type="button"]');
                            $btn
                                .removeClass('btn-danger remove-row-btn')
                                .addClass('btn-primary add-row-btn')
                                .html('<i class="fa fa-plus"></i>');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.log('product_actions error:', { status, error, response: xhr.responseText });
                        let errorMessage = 'Failed to process request.';
                        try {
                            const response = JSON.parse(xhr.responseText);
                            errorMessage += ' Server response: ' + (response.message || 'Unknown error');
                        } catch (e) {
                            errorMessage += ' HTTP Status: ' + xhr.status + ' - ' + error;
                        }
                        showAlert(errorMessage, 'danger');
                        if (tempBarcode !== '') {
                            $.ajax({
                                url: 'product_barcode_actions.php',
                                type: 'POST',
                                data: { action: 'cleanup_temp_barcode', barcode: tempBarcode },
                                dataType: 'json',
                                async: false,
                                success: function(response) {
                                    console.log('cleanup_temp_barcode response:', response);
                                }
                            });
                            tempBarcode = '';
                        }
                    },
                    complete: function() {
                        isSubmitting = false;
                        validateAllBarcodes();
                    }
                });
            });

            // Delete product
            $(document).on('submit', '.delete-form', function (e) {
                var $submitBtn = $(this).find('button[name="delete"]');
                if ($submitBtn.is(':disabled')) {
                    e.preventDefault();
                    return false;
                }

                e.preventDefault();
                let formData = new FormData(this);
                formData.append('action', 'delete');
 
                $.ajax({
                    url: 'product_actions.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function (response) {
                        console.log('delete response:', response);
                        showAlert(response.message, response.status);
                        if (response.status === 'success') {
                            offset = 0;
                            hasMore = true;
                            $('#productTable').html('');
                            loadProducts(false);
                            updateBarcodeSearchState();
                        }
                    },
                    error: function (xhr, status, error) {
                        console.log('delete error:', { status, error, response: xhr.responseText });
                        showAlert('Failed to delete product: ' + error, 'danger');
                    }
                });
            });

            // Initial check on page load
            updateBarcodeSearchState();
        });
    </script>
</body>
</html>