<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Store selected barcodes from form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selectedProducts'])) {
    $_SESSION['selected_barcodes'] = json_decode($_POST['selectedProducts'], true);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width initial-scale=1.0">
    <title>Select and Print Barcodes</title>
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

    <style>
        .barcode-message { font-size: 12px; margin-top: 5px; }
        .barcode-message.error { color: red; }
        tr { background-color: #fff; }
        tr:nth-child(even) { background-color: #237ABD1E; }
        th, td { font-size: 13px; padding: 5px; }
        .barcode-container img { max-width: 100px; height: auto; }
        .print-area .barcode-item {
            display: inline-block;
            width: 40mm;
            height: 35mm;
            margin: 0.5mm;
            text-align: center;
            vertical-align: top;
        }
        .print-area .barcode-item img {
            width: 50mm;
            height: auto;
            max-height: 15mm;
        }
        .print-area .barcode-item p {
            margin: 2mm 0 0 0;
            font-size: 10px;
            line-height: 1.2;
        }
        @media print {
            @page { size: 210mm 148.5mm; margin: 5mm; }
            .no-print, .ibox-head, .header, #print-btn, #print-another-btn { display: none !important; }
            .print-area {
                display: block !important;
                width: 200mm;
                height: 138.5mm;
                overflow: hidden;
            }
            body, .page-wrapper, .content-wrapper {
                margin: 0;
                padding: 0;
                width: 210mm;
                height: 148.5mm;
            }
            .row { display: block; }
            .col-md-6 { display: none; }
            .col-md-6.print-area { display: block !important; width: 100%; }
        }
        .table td, .table th { padding: 0; padding-left: 5px; }
        #print-btn { position: fixed; top: 10px; right: 10px; z-index: 1000; }
    </style>
</head>
<body class="fixed-navbar">
    <div class="page-wrapper">
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html"><span class="brand">Mondal Bhander</span><span class="brand-mini">M</span></a>
            </div>
            <div class="flexbox flex-1">
                <ul class="nav navbar-toolbar">
                    <li><a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="fa fa-bars"></i></a></li>
                    <li class="header-name"><h5><b>Select and Print Barcodes</b></h5></li>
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
                    <div class="col-md-6 pl-1 pr-1">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title d-flex pt-3">Search Products</div>
                                <div class="ibox-title d-flex pt-3">
                                    <input class="form-control" style="width: 100%;" type="text" id="barcode_search" placeholder="Scan or Enter Barcode/Product Name" autofocus>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <div id="alert-message"></div>
                                <table class="table">
                                    <thead>
                                        <tr class="bg-primary">
                                            <th><input type="checkbox" id="select_all"></th>
                                            <th class="text-white">Product Name</th>
                                            <th class="text-center text-white">Short Name</th>
                                            <th class="text-center text-white">Barcode Image</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $barcodeImages = glob("./uploads/barcodes/*.png");
                                        if (empty($barcodeImages)) {
                                            echo '<tr><td colspan="4" class="text-center">No barcodes found in the folder</td></tr>';
                                        } else {
                                            foreach ($barcodeImages as $barcodeImagePath) {
                                                $barcodeNumber = basename($barcodeImagePath, '.png');
                                                $queryBarcode = "SELECT product_id FROM product_barcode_master WHERE product_barcode_no = '" . mysqli_real_escape_string($conn, $barcodeNumber) . "'";
                                                $resultBarcode = mysqli_query($conn, $queryBarcode);
                                                if ($resultBarcode && mysqli_num_rows($resultBarcode) > 0) {
                                                    $barcodeRow = mysqli_fetch_assoc($resultBarcode);
                                                    $productId = $barcodeRow['product_id'];
                                                    $queryProduct = "SELECT product_name, product_shot_name FROM product_master WHERE product_id = '" . mysqli_real_escape_string($conn, $productId) . "'";
                                                    $resultProduct = mysqli_query($conn, $queryProduct);
                                                    if ($resultProduct && mysqli_num_rows($resultProduct) > 0) {
                                                        $productRow = mysqli_fetch_assoc($resultProduct);
                                                        $productName = $productRow['product_name'];
                                                        $productShortName = $productRow['product_shot_name'];
                                                    } else {
                                                        $productName = "Product Not Found";
                                                        $productShortName = "N/A";
                                                    }
                                                } else {
                                                    $productName = "Barcode Not Found";
                                                    $productShortName = "N/A";
                                                }
                                                ?>
                                                <tr>
                                                    <td><input type="checkbox" class="product-checkbox" data-barcode="<?php echo htmlspecialchars($barcodeNumber ?? ''); ?>" data-product-name="<?php echo htmlspecialchars($productName ?? 'Product Not Found'); ?>" data-product-short-name="<?php echo htmlspecialchars($productShortName ?? 'N/A'); ?>" data-barcode-image="<?php echo htmlspecialchars($barcodeImagePath ?? ''); ?>"></td>
                                                    <td><b><?php echo htmlspecialchars($productName ?? 'Product Not Found'); ?></b></td>
                                                    <td class="text-center"><b><?php echo htmlspecialchars($productShortName ?? 'N/A'); ?></b></td>
                                                    <td class="text-center"><img src="<?php echo htmlspecialchars($barcodeImagePath ?? ''); ?>" width="100px" alt="Barcode"></td>
                                                </tr>
                                                <?php
                                            }
                                        }
                                        mysqli_close($conn);
                                        ?>
                                    </tbody>
                                </table>
                                <div id="loading" style="display: none; text-align: center;">Loading...</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 print-area">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title d-flex">Selected Product Barcodes</div>
                                <div class="ibox-title d-flex">
                                    <form id="print-another-form" action="barcode_print.php" method="post" target="_blank">
                                        <input type="hidden" name="selectedProducts" id="selected-products-input">
                                        <button type="submit" class="btn btn-primary no-print" id="print-another-btn">Print</button>
                                    </form>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <h5 id="selected-product-name"></h5>
                                <div id="barcode-print-area"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include 'dashboard_footer.php'; ?>
        </div>
    </div>

    <button class="btn btn-success no-print" id="print-btn">Print Barcodes</button>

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
            // Select all functionality
            $('#select_all').on('change', function() {
                var isChecked = $(this).is(':checked');
                $('.product-checkbox').prop('checked', isChecked).trigger('change');
            });

            // Search functionality
            $('#barcode_search').on('input', function() {
                var searchTerm = $(this).val().toLowerCase();
                $('table tbody tr').each(function() {
                    var barcode = $(this).find('.product-checkbox').data('barcode').toString().toLowerCase();
                    var productName = $(this).find('.product-checkbox').data('product-name').toLowerCase();
                    var shortName = $(this).find('.product-checkbox').data('product-short-name').toLowerCase();
                    $(this).toggle(barcode.includes(searchTerm) || productName.includes(searchTerm) || shortName.includes(searchTerm));
                });
                // Update select_all state based on visible checkboxes
                var visibleCheckboxes = $('.product-checkbox:visible');
                $('#select_all').prop('checked', visibleCheckboxes.length > 0 && visibleCheckboxes.filter(':checked').length === visibleCheckboxes.length);
            });

            // Handle checkbox changes
            $('.product-checkbox').on('change', function() {
                var selectedProducts = [];
                $('.product-checkbox:checked').each(function() {
                    selectedProducts.push({
                        name: $(this).data('product-name'),
                        shortName: $(this).data('product-short-name'),
                        image: $(this).data('barcode-image')
                    });
                });

                // Update select_all state
                var allCheckboxes = $('.product-checkbox:visible');
                $('#select_all').prop('checked', allCheckboxes.length > 0 && allCheckboxes.filter(':checked').length === allCheckboxes.length);

                // Update hidden input
                $('#selected-products-input').val(JSON.stringify(selectedProducts));

                // Update print area
                var printArea = $('#barcode-print-area').empty();
                if (selectedProducts.length > 0) {
                    $('.print-area').show();
                    $('#selected-product-name').text('Selected Products: ' + selectedProducts.length);
                    $.each(selectedProducts, function(index, product) {
                        printArea.append(
                            '<div class="barcode-item">' +
                            '<img src="' + product.image + '" alt="Barcode">' +
                            '<p>' + product.name + ' (' + product.shortName + ')</p>' +
                            '</div>'
                        );
                    });
                    // if (selectedProducts.length > 15) {
                    //     $('#alert-message').html('<div class="barcode-message error">Warning: Only the first 15 barcodes will print on one A5 page in the new tab.</div>');
                    //     setTimeout(function() { $('#alert-message').empty(); }, 3000);
                    // } else if (selectedProducts.length > 4) {
                    //     $('#alert-message').html('<div class="barcode-message error">Warning: Only the first 4 barcodes will print on one A5 page from this view.</div>');
                    //     setTimeout(function() { $('#alert-message').empty(); }, 3000);
                    // }
                } else {
                    $('.print-area').hide();
                    $('#selected-product-name').text('');
                }
            });

            // Print button functionality
            $('#print-btn').on('click', function() {
                if ($('.product-checkbox:checked').length > 0) {
                    window.print();
                } else {
                    $('#alert-message').html('<div class="barcode-message error">Please select at least one product to print.</div>');
                    setTimeout(function() { $('#alert-message').empty(); }, 3000);
                }
            });
        });
    </script>
</body>
</html>