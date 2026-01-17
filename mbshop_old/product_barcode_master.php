<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

$product_id = isset($_GET['product_id']) ? mysqli_real_escape_string($conn, $_GET['product_id']) : '';
$product_name = '';
if ($product_id) {
    $query = mysqli_query($conn, "SELECT product_name FROM product_master WHERE product_id='$product_id'");
    if ($fetch = mysqli_fetch_assoc($query)) {
        $product_name = $fetch['product_name'];
    } else {
        header("Location: product_master.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Barcode Master</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .barcode-message {
            font-size: 12px;
            margin-top: 5px;
        }
        .barcode-message.error {
            color: red;
        }
        .barcode-message.success {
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
            padding-left: 5px;
        }
    </style>
</head>

<body class="fixed-navbar">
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
                        <h5><b>Product Barcode Master - <?php echo htmlspecialchars($product_name); ?></b></h5>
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
                    <div class="col-md-6 pl-1 pr-0">
                        <div class="ibox">
                            <div class="ibox-body">
                                <div id="alert-message"></div>
                                <form id="barcode-form" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="product_id" id="product_id" value="<?php echo htmlspecialchars($product_id); ?>">
                                    <div class="row p-2">
                                        <div class="pr-0 form-group" style="width: 50%;">
                                            <label>Barcode Entry Type</label>
                                            <div class="radio-group">
                                                <input type="radio" name="barcode_entry_type" id="manual_entry" value="manual" checked>
                                                <label for="manual_entry">Manual Barcode Entry</label>
                                            </div>
                                            <div class="radio-group">
                                                <input type="radio" name="barcode_entry_type" id="generate_barcode" value="generate">
                                                <label for="generate_barcode">Generate Barcode</label>
                                            </div>
                                        </div>
                                        <div class="pr-0 form-group" style="width: 50%;">
                                            <div id="barcode-container">
                                                <div class="barcode-container">
                                                    <input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" autofocus>
                                                    <div class="barcode-message"></div>
                                                    <img style="display: none;" alt="Barcode Image">
                                                </div>
                                            </div>
                                            <div id="generate-button" style="display: none;">
                                                <button class="btn btn-info w-100" type="button" id="generate_barcode_btn">Generate</button>
                                            </div>
                                        </div>
                                        <div class="pr-0 form-group" style="width: 70%;"></div>
                                        <div class="pr-0 form-group text-right" style="width: 30%;">
                                            <a href="product_master.php" class="btn btn-secondary mr-2">Back</a>
                                            <button class="btn btn-success" id="submit-btn" type="submit" disabled>Submit</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 pl-1 pr-0">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title d-flex pt-3">
                                    <div>Barcode Details</div>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table style="width: 100%;" class="table table-bordered table-hover">
                                    <thead>
                                        <tr class="bg-primary">
                                            <th width="10px" class="text-white">Barcode No</th>
                                            <th width="10px" class="text-center text-white">Barcode</th>
                                            <th width="10px" class="text-center text-white">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="barcodeTable"></tbody>
                                </table>
                                <div id="loading" style="display: none; text-align: center;">Loading...</div>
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
            let offset = 0;
            let isLoading = false;
            let hasMore = true;
            let isBarcodeValid = true;
            let tempBarcode = '';
            let isBarcodeGenerated = false;
            let isSubmitting = false; // Prevent duplicate submissions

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
                const barcodeInput = $('.barcode-input');
                console.log('Validating barcode:', barcodeInput.val());
                if (!(await checkBarcode(barcodeInput))) {
                    allValid = false;
                }
                isBarcodeValid = allValid;
                $('#submit-btn').prop('disabled', !isBarcodeValid || isSubmitting);
                updateBarcodeInputState();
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
                            validateAllBarcodes().then(() => {
                                if (isBarcodeValid) {
                                    $('#barcode-form').submit();
                                }
                            });
                        } else {
                            showAlert('Failed to generate valid 13-digit barcode.', 'danger');
                            isBarcodeValid = false;
                            $('#submit-btn').prop('disabled', true);
                            updateBarcodeInputState();
                        }
                    },
                    error: function (xhr, status, error) {
                        console.log('generate_barcode error:', { status, error, response: xhr.responseText });
                        showAlert('Error generating barcode: ' + error, 'danger');
                        isBarcodeValid = false;
                        $('#submit-btn').prop('disabled', true);
                        updateBarcodeInputState();
                    }
                });
            }

            function loadBarcodes(append = true) {
                if (isLoading || !hasMore) return;
                isLoading = true;
                $('#loading').show();

                $.ajax({
                    url: 'product_barcode_actions.php',
                    type: 'POST',
                    data: { 
                        action: 'fetch_barcodes', 
                        offset: offset,
                        product_id: $('#product_id').val()
                    },
                    success: function (data) {
                        console.log('fetch_barcodes response:', data);
                        if (data.trim() === '<tr><td colspan="3" class="text-center">No barcodes found</td></tr>' || data.trim() === '') {
                            hasMore = false;
                            if (!append || offset === 0) {
                                $('#barcodeTable').html('<tr><td colspan="3" class="text-center">No barcodes found</td></tr>');
                            }
                        } else {
                            if (append) {
                                $('#barcodeTable').append(data);
                            } else {
                                $('#barcodeTable').html(data);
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
                        console.log('fetch_barcodes error:', { status, error, response: xhr.responseText });
                        showAlert('Failed to load barcodes: ' + error, 'danger');
                    },
                    complete: function () {
                        isLoading = false;
                        $('#loading').hide();
                    }
                });
            }

            // Initial load
            loadBarcodes();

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
                } else {
                    $('#barcode-container').html(
                        '<div class="barcode-container">' +
                        '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Generated Barcode" readonly>' +
                        '<div class="barcode-message"></div>' +
                        '<img style="display: none;" alt="Barcode Image">' +
                        '</div>'
                    );
                    $('#generate-button').show();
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

            // Auto-submit on Enter key for manual entry
            $(document).on('keydown', '.barcode-input', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if ($('#manual_entry').is(':checked') && $(this).val().trim() !== '') {
                        checkBarcode($(this)).then(isValid => {
                            console.log('Barcode valid:', isValid, 'Value:', $(this).val());
                            if (isValid) {
                                $('#barcode-form').submit();
                            }
                        });
                    }
                }
            });

            // Generate barcode and auto-submit
            $('#generate_barcode_btn').on('click', generateBarcode);

            // Infinite scroll
            $(window).scroll(function () {
                if ($(window).scrollTop() + $(window).height() > $(document).height() - 100 && hasMore && !isLoading) {
                    loadBarcodes();
                }
            });

            // Form submission with debounce
            let submitTimeout;
            $('#barcode-form').on('submit', function(e) {
                e.preventDefault();
                if (isSubmitting) {
                    console.log('Submission blocked: Form is already being submitted');
                    return;
                }
                if (!isBarcodeValid) {
                    showAlert('Barcode is invalid or already exists.', 'danger');
                    return;
                }

                clearTimeout(submitTimeout);
                submitTimeout = setTimeout(() => {
                    isSubmitting = true;
                    $('#submit-btn').prop('disabled', true);

                    let formData = new FormData(this);
                    formData.append('action', 'insert_barcodes');
                    let barcode = $('.barcode-input').val().trim();
                    if (barcode && ($('#manual_entry').is(':checked') ? /^\d{1,16}$/.test(barcode) : /^\d{13}$/.test(barcode))) {
                        formData.delete('product_barcodes[]');
                        formData.delete('is_generated[]');
                        formData.append('product_barcodes[]', barcode);
                        formData.append('is_generated[]', (barcode === tempBarcode && isBarcodeGenerated) ? 1 : 0);
                    } else {
                        showAlert('Invalid barcode.', 'danger');
                        isSubmitting = false;
                        validateAllBarcodes();
                        return;
                    }

                    $.ajax({
                        url: 'product_barcode_actions.php',
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        dataType: 'json',
                        success: function(response) {
                            console.log('insert_barcodes response:', response);
                            showAlert(response.message, response.status);
                            if (response.status === 'success') {
                                $('#barcode-container').html(
                                    '<div class="barcode-container">' +
                                    '<input class="form-control barcode-input mb-2" type="text" name="product_barcodes[]" placeholder="Enter or Scan Barcode" autofocus>' +
                                    '<div class="barcode-message"></div>' +
                                    '<img style="display: none;" alt="Barcode Image">' +
                                    '</div>'
                                );
                                $('#manual_entry').prop('checked', true);
                                $('#generate-button').hide();
                                $('#submit-btn').prop('disabled', true);
                                isBarcodeGenerated = false;
                                $('#generate_barcode_btn').prop('disabled', false);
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
                                offset = 0;
                                hasMore = true;
                                $('#barcodeTable').html('');
                                loadBarcodes(false);
                                updateBarcodeInputState();
                            }
                        },
                        error: function(xhr, status, error) {
                            console.log('insert_barcodes error:', { status, error, response: xhr.responseText });
                            let errorMessage = 'Failed to add barcode.';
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
                }, 300);
            });

            // Delete barcode
            $(document).on('submit', '.delete-barcode-form', function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                formData.append('action', 'delete_barcode');

                $.ajax({
                    url: 'product_barcode_actions.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(response) {
                        console.log('delete_barcode response:', response);
                        showAlert(response.message, response.status);
                        if (response.status === 'success') {
                            offset = 0;
                            hasMore = true;
                            $('#barcodeTable').html('');
                            loadBarcodes(false);
                            updateBarcodeInputState();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('delete_barcode error:', { status, error, response: xhr.responseText });
                        showAlert('Failed to delete barcode: ' + error, 'danger');
                    }
                });
            });

            // Update barcode input state and focus
            function updateBarcodeInputState() {
                if ($('#manual_entry').is(':checked') && !isBarcodeGenerated) {
                    $('#barcode-container .barcode-input').first().focus();
                }
            }

            // Initial focus
            updateBarcodeInputState();
        });
    </script>
</body>
</html>