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
    <title>Create Invoice</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <style>
        .scanner-input { margin-bottom: 15px; }
        .qty-input { width: 60px; text-align: center; }
        .price-input { width: 80px; text-align: right; }
        .discount-input { width: 80px; text-align: right; }
        #invoiceTable tbody tr:nth-child(odd) { background-color: #f2f2f2; }
        #invoiceTable tbody tr:nth-child(even) { background-color: #ffffff; }
        #invoiceTable tfoot tr { background-color: #e9ecef; }
        .submit-btn { position: relative; }
        .submit-btn:disabled { opacity: 0.65; }
        .submit-btn .spinner-border { 
            display: none; 
            position: absolute; 
            width: 1rem; 
            height: 1rem; 
            top: 50%; 
            left: 10px; 
            transform: translateY(-50%); 
        }
        .submit-btn.loading .spinner-border { display: inline-block; }
        .submit-btn.loading span { visibility: hidden; }
        #invoiceModal .modal-dialog { max-width: 600px; }
        #invoiceModal .modal-body { font-size: 14px; }
        #invoiceModal .table { margin-bottom: 0; }
        #invoiceModal .table th, #invoiceModal .table td { padding: 8px; }
        #modalCustomerName, #modalCustomerMobile, #modalDiscount { width: 100%; }
        @media print {
            body * { visibility: hidden; }
            #invoiceModal, #invoiceModal * { visibility: visible; }
            #invoiceModal { position: absolute; left: 0; top: 0; width: 100%; }
            #invoiceModal .modal-footer { display: none; }
        }
    </style>
    <script>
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
        function check_decimal(x)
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

    </script>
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
                    <li><a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a></li>
                    <li class="header-name"><h5><b>Create Invoice</b></h5></li>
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
                    <div class="col-lg-7">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Create Invoice</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <form id="invoiceForm">
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <input type="text" id="barcodeInput" class="form-control scanner-input" placeholder="Scan barcode here..." autofocus>
                                        </div>
                                        <div class="col-lg-6">
                                            <input type="text" class="form-control" name="customer_name" id="customerName" placeholder="Enter Customer Name">
                                        </div>
                                        <div class="col-lg-6">
                                            <select id="manualProductSelect" class="form-control">
                                                <option value="">-- Select Product Manually --</option>
                                            </select>
                                        </div>

                                        
                                        <div class="col-lg-4">
                                            <input type="text" class="form-control" name="customer_mobile" id="customerMobile" placeholder="Enter Mobile No." onkeyup="check_decimal(this)">
                                        </div>
                                        <div class="col-lg-2  ">
                                            <select class="form-control" name="payment_mode" id="paymentMode">
                                                <option value="Cash">Cash</option>
                                                <option value="UPI">UPI</option>
                                            </select>
                                        </div>
                                    
                                         
                                    
                                        
                                   </div>
                                    <table style="width: 100%;" id="invoiceTable" class="mt-3">
                                        <thead class="bg-primary text-white">
                                            <tr>
                                                <th>Product</th>
                                                <th width="50px" class="text-center">Qty</th>
                                                <th class="text-right">Unit</th>
                                                <th class="text-right">Price</th>
                                                <th class="text-right">Total</th>
                                                <th class="text-right">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="invoiceItems"></tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="2"></th>
                                                <th class="text-right">Subtotal:</th>
                                                <th class="text-right" id="subtotal">0.00</th>
                                                <th colspan="2"></th>
                                            </tr>
                                            <tr>
                                                <th colspan="2"></th>
                                                <th class="text-right">Discount:</th>
                                                <th class="text-right">
                                                    <input type="text" id="discountInput" class="discount-input" value="0.00" min="0" step="0.01" onkeyup="check_decimal(this)">
                                                </th>
                                                <th  colspan="2"></th>
                                            </tr>
                                            <tr>
                                                <th colspan="2"></th>
                                                <th class="text-right">Net Amount:</th>
                                                <th class="text-right" id="netAmount">0.00</th>
                                                <th colspan="2"></th>
                                            </tr>
                                            <tr>
                                                <th colspan="3"></th>
                                                <th class="text-right">
                                                    <button type="submit" class="btn btn-success submit-btn" id="submitBtn">
                                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                        <span>Submit</span>
                                                    </button>
                                                </th>
                                                <th colspan="2"></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 pl-0">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Invoice History</div>
                                <div class="ibox-tools">
                                    <a href="view_all_invoice.php" class="btn btn-sm btn-primary text-white">View All</a>
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <table style="width: 100%;" class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Date</th>
                                            <th>Invoice No</th>
                                            <th>Name</th>
                                            <!-- <th>Mobile No</th> -->
                                            <th class="text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12px;">
                                        <?php
                                        $current_date = date('Y-m-d');
                                        $sql = "SELECT `invoice_id`, `invoice_no`, `customer_name`, `customer_mobile`, `invoice_date`, `total_amount`, `discount_amount`, `net_amount`, `payment_mode` 
                                            FROM `invoice_master` 
                                            WHERE DATE(`invoice_date`) = '$current_date'
                                            ORDER BY `invoice_date` DESC";
                                        $result = mysqli_query($conn, $sql);

                                        if (!$result) {
                                            echo "<tr><td colspan='4'>Error fetching invoices: " . mysqli_error($conn) . "</td></tr>";
                                        } elseif (mysqli_num_rows($result) == 0) {
                                            echo "<tr><td colspan='4'>No invoices found</td></tr>";
                                        } else {
                                            while ($invoice = mysqli_fetch_assoc($result)) {
                                                echo "<tr>";
                                                echo "<td>" . date("d-m-Y h:i A", strtotime($invoice['invoice_date'])) . "</td>";
                                                echo "<td><a href='#' class='invoice-link' data-invoice-id='{$invoice['invoice_id']}' data-toggle='modal' data-target='#invoiceModal'>" . htmlspecialchars($invoice['invoice_no']) . "</a></td>";
                                                echo "<td>" . htmlspecialchars($invoice['customer_name']) . "</td>";
                                                // echo "<td>" . htmlspecialchars($invoice['customer_mobile']) . "</td>";
                                                echo "<td class='text-right'>" . number_format($invoice['net_amount'], 2) . "</td>";
                                                echo "</tr>";
                                            }
                                        }
                                        mysqli_free_result($result);
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Details Modal -->
        <div class="modal fade" id="invoiceModal" tabindex="-1" role="dialog" aria-labelledby="invoiceModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document" style="max-width: 800px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="invoiceModalLabel">Invoice Details : </strong> <span id="modalInvoiceNo"></span></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="invoiceDetails">
                            <input type="hidden" id="modalInvoiceId">

                            <div class="row">
                               <div class="col-md-6">
                                    <p><strong>Date:</strong> <span id="modalInvoiceDate"></span></p>

                               </div>
                                <div class="col-md-6">
                                    <p><strong>Mobile No:</strong> <input type="text" id="modalCustomerMobile" class="form-control" onkeyup="check_decimal(this)"></p>

                                </div>
                                <div class="col-md-6">
                                    <p><strong>Customer Name:</strong> <input type="text" id="modalCustomerName" class="form-control"></p>
                                </div>
                                
                                 <div class="col-md-6">
                                 <p><strong>Payment Mode:</strong> 
                                    <select id="modalPaymentMode" class="form-control">
                                        <option value="Cash">Cash</option>
                                        <option value="Card">Card</option>
                                        <option value="UPI">UPI</option>
                                    </select>
                                </p>
                               </div>
                            </div>
 
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th width="300px">Product</th>
                                        <th width="60px" class="text-center">Qty</th>
                                        <th width="80px" class="text-right">Unit</th>
                                        <th width="80px" class="text-right">Price</th>
                                        <th width="100px" class="text-right">Total</th>
                                        <th width="80px" class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="modalInvoiceItems"></tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-right">Subtotal:</th>
                                        <th class="text-right" id="modalSubtotal"></th>
                                        <th></th>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-right">Discount:</th>
                                        <th class="text-right">
                                            <input type="text" id="modalDiscount" class="discount-input" min="0" step="0.01" onkeyup="check_decimal(this)">
                                        </th>
                                        <th></th>
                                    </tr>
                                    <tr>
                                        <th colspan="3" class="text-right">Net Amount:</th>
                                        <th class="text-right" id="modalNetAmount"></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                            <div class="mt-3">
                                <input type="text" id="modalBarcodeInput" class="form-control scanner-input" placeholder="Scan barcode to add item...">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" onclick="printInvoice()">Print</button>
                        <button type="button" class="btn btn-success submit-btn" id="updateInvoiceBtn">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            <span>Update</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php include 'dashboard_footer.php'; ?>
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
    <script src="dashboard-source/assets/js/app.min.js"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    const apiUrl = 'api/get_product_details.php';
    const saveInvoiceUrl = 'save_invoice.php';
    const invoiceDetailsUrl = 'api/get_invoice_details.php';
    const updateInvoiceUrl = 'update_invoice.php';
    let items = [];
    let modalItems = [];

    // Debounce function
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Function to process barcode input
    function processBarcode(barcode, isModal) {
        barcode = barcode.trim();
        console.log(isModal ? 'Modal Barcode input:' : 'Barcode input:', barcode);
        if (barcode.length >= 5 && barcode.length <= 15 && /^\d+$/.test(barcode)) {
            fetchProduct(barcode, isModal);
            return true;
        }
        return false;
    }

    // Barcode input handling (create invoice)
    $('#barcodeInput').on('input', debounce(function() {
        const barcode = $(this).val();
        if (processBarcode(barcode, false)) {
            $(this).val('');
        }
    }, 50)).on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            const barcode = $(this).val();
            if (processBarcode(barcode, false)) {
                $(this).val('');
            }
        }
    });

    // Modal barcode input handling
    $('#modalBarcodeInput').on('input', debounce(function() {
        const barcode = $(this).val();
        if (processBarcode(barcode, true)) {
            $(this).val('');
        }
    }, 50)).on('keypress', function(e) {
        if (e.which === 1 || e.which === 13) {
            e.preventDefault();
            const barcode = $(this).val();
            if (processBarcode(barcode, true)) {
                $(this).val('');
            }
        }
    });

    // Quantity and price input handling (create invoice)
    $('#invoiceItems').on('input', '.qty-input', function() {
        const product_id = $(this).closest('tr').attr('id').replace('row_', '');
        updateQuantity(product_id, $(this).val(), false);
    }).on('input', '.price-input', function() {
        const product_id = $(this).closest('tr').attr('id').replace('row_', '');
        updatePrice(product_id, $(this).val(), false);
    });

    // Quantity and price input handling (modal)
    $('#modalInvoiceItems').on('input', '.qty-input', function() {
        const product_id = $(this).closest('tr').attr('id').replace('modal_row_', '');
        updateQuantity(product_id, $(this).val(), true);
    }).on('input', '.price-input', function() {
        const product_id = $(this).closest('tr').attr('id').replace('modal_row_', '');
        updatePrice(product_id, $(this).val(), true);
    });

    // Clear input on focus (create invoice)
    $('#invoiceItems').on('focus', '.qty-input, .price-input', function() {
        if (!$(this).data('cleared')) {
            $(this).val('');
            $(this).data('cleared', true);
        }
    }).on('blur', '.qty-input, .price-input', function() {
        $(this).data('cleared', false);
        const product_id = $(this).closest('tr').attr('id').replace('row_', '');
        const item = items.find(i => i.product_id === String(product_id));
        if (item) {
            $(this).val($(this).hasClass('qty-input') ? item.quantity : item.price.toFixed(2));
        }
    });

    // Clear input on focus (modal)
    $('#modalInvoiceItems').on('focus', '.qty-input, .price-input', function() {
        if (!$(this).data('cleared')) {
            $(this).val('');
            $(this).data('cleared', true);
        }
    }).on('blur', '.qty-input, .price-input', function() {
        $(this).data('cleared', false);
        const product_id = $(this).closest('tr').attr('id').replace('modal_row_', '');
        const item = modalItems.find(i => i.product_id === String(product_id));
        if (item) {
            $(this).val($(this).hasClass('qty-input') ? item.quantity : item.price.toFixed(2));
        }
    });

    // Discount handling (create invoice)
    $('#discountInput').on('input', calculateTotals).on('focus', function() {
        if (!$(this).data('cleared')) {
            $(this).val('');
            $(this).data('cleared', true);
        }
    }).on('blur', function() {
        $(this).data('cleared', false);
        const discount = parseFloat($(this).val()) || 0;
        $(this).val(discount.toFixed(2));
        calculateTotals();
    });

    // Discount handling (modal)
    $('#modalDiscount').on('input', calculateModalTotals).on('focus', function() {
        if (!$(this).data('cleared')) {
            $(this).val('');
            $(this).data('cleared', true);
        }
    }).on('blur', function() {
        $(this).data('cleared', false);
        const discount = parseFloat($(this).val()) || 0;
        $(this).val(discount.toFixed(2));
        calculateModalTotals();
    });

    // Form submission (create invoice)
    $('#invoiceForm').on('submit', function(e) {
        e.preventDefault();
        let customerName = $('#customerName').val().trim();
        if (customerName === '') {
            customerName = 'Unknown User';
        }
        const customerMobile = $('#customerMobile').val().trim();
        const paymentMode = $('#paymentMode').val();

        if (!customerMobile) {
            alert('Please enter mobile number.');
            return;
        }
        if (items.length === 0) {
            alert('Please add at least one product.');
            return;
        }

        const $submitBtn = $('#submitBtn');
        $submitBtn.prop('disabled', true).addClass('loading');

        const invoiceData = {
            customer_name: customerName,
            customer_mobile: customerMobile,
            invoice_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
            total_amount: parseFloat($('#subtotal').text()),
            discount_amount: parseFloat($('#discountInput').val()) || 0,
            net_amount: parseFloat($('#netAmount').text()),
            payment_mode: paymentMode,
            items: items.map(item => ({
                product_id: item.product_id,
                product_name: item.name,
                qty: item.quantity,
                unit_id: item.unit_id || '',
                unit_name: item.unit_name || '',
                unit_price: item.price,
                total_price: item.price * item.quantity
            }))
        };

        $.ajax({
            url: saveInvoiceUrl,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(invoiceData),
            success: function(response) {
                if (response.status === 'success') {
                    alert('Invoice saved! Invoice ID: ' + response.invoice_no);
                    items = [];
                    $('#invoiceItems').empty();
                    $('#subtotal').text('0.00');
                    $('#discountInput').val('0.00');
                    $('#netAmount').text('0.00');
                    if ($('#customerName').val().trim() === '') {
                        $('#customerName').val('Unknown User');
                    } else {
                        $('#customerName').val('');
                    }
                    $('#customerMobile').val('');
                    $('#barcodeInput').focus();
                    var printWindow = window.open('print_invoice.php?invoice_no=' + response.invoice_no, '_blank');
                    var pollTimer = setInterval(function() {
                        if (printWindow.closed) {
                            clearInterval(pollTimer);
                            location.reload();
                        }
                    }, 500);
                } else {
                    console.error('Save Error:', response);
                    alert('Error: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error, xhr.responseText);
                alert('Error submitting invoice: ' + xhr.status + ' ' + xhr.statusText + '. Check console for details.');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).removeClass('loading');
            }
        });
    });

    // Fetch invoice details on invoice number click
   // delegated click handler for invoice links (fetch invoice details then show modal)
        $(document).on('click', '.invoice-link', function(e) {
            e.preventDefault();
            const invoiceId = $(this).data('invoice-id');
            console.log('Fetching details for invoice_id:', invoiceId);
            $.ajax({
                url: invoiceDetailsUrl,
                method: 'GET',
                data: { invoice_id: invoiceId },
                dataType: 'json',
                success: function(response) {
                    console.log('Response:', response);
                    if (response.status === 'success') {
                        const invoice = response.invoice;
                        // map items, ensure unit_id & unit_name are normalized to strings (or null)
                        modalItems = (response.items || []).map(item => ({
                            product_id: String(item.product_id),
                            name: item.product_name || '',
                            quantity: parseInt(item.qty) || 1,
                            price: parseFloat(item.unit_price) || 0,
                            unit_id: item.unit_id !== null && item.unit_id !== undefined && item.unit_id !== '' ? String(item.unit_id) : null,
                            unit_name: item.unit_name || ''
                        }));

                        $('#modalInvoiceId').val(invoice.invoice_id);
                        $('#modalInvoiceNo').text(invoice.invoice_no);
                        $('#modalCustomerName').val(invoice.customer_name);
                        $('#modalCustomerMobile').val(invoice.customer_mobile);
                        $('#modalInvoiceDate').text(new Date(invoice.invoice_date).toLocaleString());
                        $('#modalPaymentMode').val(invoice.payment_mode);
                        $('#modalSubtotal').text(parseFloat(invoice.total_amount).toFixed(2));
                        $('#modalDiscount').val(parseFloat(invoice.discount_amount).toFixed(2));
                        $('#modalNetAmount').text(parseFloat(invoice.net_amount).toFixed(2));

                        // render rows
                        $('#modalInvoiceItems').empty();
                        if (modalItems.length === 0) {
                            $('#modalInvoiceItems').append('<tr><td colspan="6">No items found</td></tr>');
                            calculateModalTotals();
                        } else {
                            // append rows first, then load units for each row
                            modalItems.forEach(item => {
                                appendModalRow(item);          // existing function - creates select.price, qty etc.
                            });

                            // after DOM rows exist, load unit options for each item.
                            // loadUnitsForProduct now will populate the select and try to select saved unit & fetch price.
                            modalItems.forEach(item => {
                                loadUnitsForProduct(item.product_id, true);
                            });
                        }

                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Invoice Details Error:', status, error, xhr.responseText);
                    alert('Error fetching invoice details.');
                }
            });
        });

    // Update invoice
    $('#updateInvoiceBtn').on('click', function() {
        const customerName = $('#modalCustomerName').val().trim();
        const customerMobile = $('#modalCustomerMobile').val().trim();
        const paymentMode = $('#modalPaymentMode').val();

        if (!customerMobile) {
            alert('Please enter mobile number.');
            return;
        }
        if (modalItems.length === 0) {
            alert('Please add at least one product.');
            return;
        }

        const $updateBtn = $(this);
        $updateBtn.prop('disabled', true).addClass('loading');

        const invoiceData = {
            invoice_id: $('#modalInvoiceId').val(),
            invoice_no: $('#modalInvoiceNo').text(),
            customer_name: customerName,
            customer_mobile: customerMobile,
            invoice_date: new Date().toISOString().slice(0, 19).replace('T', ' '),
            total_amount: parseFloat($('#modalSubtotal').text()),
            discount_amount: parseFloat($('#modalDiscount').val()) || 0,
            net_amount: parseFloat($('#modalNetAmount').text()),
            payment_mode: paymentMode,
            items: modalItems.map(item => ({
                product_id: item.product_id,
                product_name: item.name,
                qty: item.quantity,
                unit_id: item.unit_id || '',
                unit_name: item.unit_name || '',
                unit_price: item.price,
                total_price: item.price * item.quantity
            }))
        };

        $.ajax({
            url: updateInvoiceUrl,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(invoiceData),
            success: function(response) {
                if (response.status === 'success') {
                    alert('Invoice updated! Invoice ID: ' + response.invoice_no);
                    $('#invoiceModal').modal('hide');
                    location.reload();
                } else {
                    console.error('Update Error:', response);
                    alert('Error: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Update AJAX Error:', status, error, xhr.responseText);
                alert('Error updating invoice: ' + xhr.status + ' ' + xhr.statusText + '. Check console for details.');
            },
            complete: function() {
                $updateBtn.prop('disabled', false).removeClass('loading');
            }
        });
    });

    function fetchProduct(barcode, isModal) {
        console.log('Fetching product for barcode:', barcode);
        $.ajax({
            url: apiUrl,
            method: 'GET',
            data: { barcode_search: barcode },
            dataType: 'json',
            success: function(response) {
                console.log('API Response:', response);
                if (response.status === 'success' && response.data && response.data.length > 0) {
                    addProductToInvoice(response.data[0], isModal);
                } else {
                    alert(response.message || 'Product not found for barcode: ' + barcode);
                }
            },
            error: function(xhr, status, error) {
                console.error('API Error:', status, error, xhr.responseText);
                alert('Error fetching product. Check console for details.');
            }
        });
    }

    function addProductToInvoice(product, isModal) {
        const product_id = String(product.product_id);
        const targetItems = isModal ? modalItems : items;
        const existingItem = targetItems.find(item => item.product_id === product_id);

        if (existingItem) {
            existingItem.quantity++;
            // update UI values (quantity and total). use updateQuantity to keep behavior consistent
            updateQuantity(product_id, existingItem.quantity, isModal);
        } else {
            const item = {
                product_id: product_id,
                name: product.product_name,
                price: 0.00,           // set 0 until unit selected or rate fetched
                quantity: 1,
                unit_id: null,
                unit_name: ''
            };
            targetItems.push(item);
            appendRow(item, isModal);
        }

        // Load units (this will set price to 0 until unit chosen, or auto-fetch if single unit)
        loadUnitsForProduct(product_id, isModal);

        if (isModal) {
            calculateModalTotals();
        } else {
            calculateTotals();
        }
    }

    function appendRow(item, isModal) {
        const rowPrefix = isModal ? 'modal_row_' : 'row_';
        const targetTable = isModal ? '#modalInvoiceItems' : '#invoiceItems';

        // Ensure column order: Product | Qty | Unit | Price | Total | Action
        const row = `
            <tr id="${rowPrefix}${item.product_id}">
                <td><b>${item.name}</b></td>
                <td class="text-center">
                    <input type="text" class="qty-input" value="${item.quantity}" min="1" step="1" onkeyup="check_decimal(this)">
                </td>
                <td class="text-right">
                    <select class="form-control unit-select">
                        <option value="">Unit</option>
                    </select>
                </td>
                <td class="text-right">
                    <input type="text" class="price-input" value="${item.price.toFixed(2)}" min="0" step="0.01" onkeyup="check_decimal(this)">
                </td>
                <td class="text-right total">${(item.price * item.quantity).toFixed(2)}</td>
                <td class="text-right">
                    <button style="border:none; color:#007bff;background:transparent;" 
                        onclick="removeItem('${item.product_id}', ${isModal})">
                        <img src="dashboard-source/assets/img/delete.png" alt="Delete" style="width:25px;">
                    </button>
                </td>
            </tr>
        `;
        $(targetTable).append(row);
    }

    function appendModalRow(item) {
        const row = `
            <tr id="modal_row_${item.product_id}">
                <td><b>${item.name}</b></td>
                <td class="text-center">
                    <input type="text" class="qty-input" value="${item.quantity}" min="1" step="1" onkeyup="check_decimal(this)">
                </td>
                <td class="text-right">
                    <select class="form-control unit-select">
                        <option value="">Unit</option>
                    </select>
                </td>
                <td class="text-right">
                    <input type="text" class="price-input" value="${item.price.toFixed(2)}" min="0" step="0.01" onkeyup="check_decimal(this)">
                </td>
                <td class="text-right total">${(item.price * item.quantity).toFixed(2)}</td>
                <td class="text-right">
                    <button style="border:none; color:#007bff;background:transparent;" 
                        onclick="removeItem('${item.product_id}', true)">
                        <img src="dashboard-source/assets/img/delete.png" alt="Delete" style="width:25px;">
                    </button>
                </td>
            </tr>
        `;
        $('#modalInvoiceItems').append(row);
    }

    window.updateQuantity = function(product_id, qty, isModal) {
        const targetItems = isModal ? modalItems : items;
        const rowPrefix = isModal ? 'modal_row_' : 'row_';
        const item = targetItems.find(i => i.product_id === String(product_id));
        if (!item) return;
        const newQty = qty === '' ? 1 : parseInt(qty);
        item.quantity = (isNaN(newQty) || newQty < 1) ? 1 : newQty;
        $(`#${rowPrefix}${product_id} .total`).text((item.price * item.quantity).toFixed(2));
        if (isModal) {
            calculateModalTotals();
        } else {
            calculateTotals();
        }
    };

    window.updatePrice = function(product_id, price, isModal) {
        const targetItems = isModal ? modalItems : items;
        const rowPrefix = isModal ? 'modal_row_' : 'row_';
        const item = targetItems.find(i => i.product_id === String(product_id));
        if (!item) return;
        const newPrice = price === '' ? 0 : parseFloat(price);
        item.price = (isNaN(newPrice) || newPrice < 0) ? 0 : newPrice;
        $(`#${rowPrefix}${product_id} .total`).text((item.price * item.quantity).toFixed(2));
        if (isModal) {
            calculateModalTotals();
        } else {
            calculateTotals();
        }
    };

    window.removeItem = function(product_id, isModal) {
        if (confirm("Are you sure to delete?")) {
            const targetItems = isModal ? modalItems : items;
            const rowPrefix = isModal ? 'modal_row_' : 'row_';
            if (isModal) {
                modalItems = targetItems.filter(i => i.product_id !== String(product_id));
                $(`#${rowPrefix}${product_id}`).remove();
                calculateModalTotals();
            } else {
                items = targetItems.filter(i => i.product_id !== String(product_id));
                $(`#${rowPrefix}${product_id}`).remove();
                calculateTotals();
            }
        }
    };

    function calculateTotals() {
        const subtotal = items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const discount = parseFloat($('#discountInput').val()) || 0;
        const netAmount = subtotal - discount;
        $('#subtotal').text(subtotal.toFixed(2));
        $('#netAmount').text(netAmount.toFixed(2));
    }

    function calculateModalTotals() {
        const subtotal = modalItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const discount = parseFloat($('#modalDiscount').val()) || 0;
        const netAmount = subtotal - discount;
        $('#modalSubtotal').text(subtotal.toFixed(2));
        $('#modalNetAmount').text(netAmount.toFixed(2));
    }

    window.printInvoice = function() {
        const invoiceNo = $('#modalInvoiceNo').text();
        if (invoiceNo) {
            window.open('print_invoice.php?invoice_no=' + encodeURIComponent(invoiceNo), '_blank');
        } else {
            alert('No invoice number found.');
        }
    };

    // When unit is changed – fetch rate or reset price
    // Main invoice: when unit changes
    $('#invoiceItems').on('change', '.unit-select', function () {
        const $row = $(this).closest('tr');
        const product_id = $row.attr('id').replace('row_', '');
        const unit_id = $(this).val();
        const $priceInput = $row.find('.price-input');

        if (!unit_id) {
            // No unit selected -> force price to 0.00
            $priceInput.val('0.00');
            const item = items.find(i => i.product_id === String(product_id));
            if (item) {
                item.price = 0;
                item.unit_id = null;
                item.unit_name = '';
            }
            $row.find('.total').text('0.00');
            calculateTotals();
            return;
        }

        if (product_id && unit_id) {
            fetchUnitRate(product_id, unit_id, false);
        }
    });

    // Modal invoice: when unit changes
    $('#modalInvoiceItems').on('change', '.unit-select', function () {
        const $row = $(this).closest('tr');
        const product_id = $row.attr('id').replace('modal_row_', '');
        const unit_id = $(this).val();
        const $priceInput = $row.find('.price-input');

        if (!unit_id) {
            // No unit selected -> force price to 0.00
            $priceInput.val('0.00');
            const item = modalItems.find(i => i.product_id === String(product_id));
            if (item) {
                item.price = 0;
                item.unit_id = null;
                item.unit_name = '';
            }
            $row.find('.total').text('0.00');
            calculateModalTotals();
            return;
        }

        if (product_id && unit_id) {
            fetchUnitRate(product_id, unit_id, true);
        }
    });

    function loadUnitsForProduct(product_id, isModal) {
        const rowPrefix = isModal ? 'modal_row_' : 'row_';
        const $row = $('#' + rowPrefix + product_id);
        if ($row.length === 0) return;

        const $unitSelect = $row.find('.unit-select');
        const $priceInput = $row.find('.price-input');

        // set defaults while loading
        $unitSelect.empty();
        $unitSelect.append('<option value="">Loading...</option>');
        $unitSelect.prop('disabled', true);
        $priceInput.val('0.00');

        const targetItems = isModal ? modalItems : items;
        const item = targetItems.find(i => i.product_id === String(product_id));
        if (item) {
            // reset price until we find a unit
            item.price = 0;
            item.unit_name = item.unit_name || '';
            if (!item.unit_id) item.unit_id = null;
            $row.find('.total').text((0 * (item.quantity || 1)).toFixed(2));
            if (isModal) calculateModalTotals(); else calculateTotals();
        }

        $.getJSON('ajax_get_unit_rate.php', { product_id: product_id })
            .done(function(res) {
                $unitSelect.empty();
                if (!res.success || !Array.isArray(res.units) || res.units.length === 0) {
                    $unitSelect.append('<option value="">No Unit</option>');
                    $unitSelect.prop('disabled', true);
                    return;
                }

                // append options
                res.units.forEach(function(u) {
                    // normalize option value to string
                    $unitSelect.append($('<option>', {
                        value: String(u.unit_id),
                        text: u.unit_name
                    }));
                });

                // If our item has a saved unit_id, try to select it (type-safe)
                if (item && item.unit_id) {
                    const found = $unitSelect.find(`option[value="${String(item.unit_id)}"]`);
                    if (found.length) {
                        $unitSelect.val(String(item.unit_id));
                        $unitSelect.prop('disabled', false);
                        // fetch rate for this unit to set price
                        fetchUnitRate(product_id, item.unit_id, isModal);
                        return;
                    } else {
                        // saved unit not present in returned units: leave blank
                        $unitSelect.prepend('<option value="">Select Unit</option>');
                        $unitSelect.val('');
                        $unitSelect.prop('disabled', false);
                        // leave price 0
                        if (isModal) calculateModalTotals(); else calculateTotals();
                        return;
                    }
                }

                // if only one unit available, auto-select it and fetch rate
                if (res.units.length === 1) {
                    const onlyUnitId = String(res.units[0].unit_id);
                    $unitSelect.val(onlyUnitId);
                    $unitSelect.prop('disabled', false);
                    fetchUnitRate(product_id, onlyUnitId, isModal);
                } else {
                    // multiple units: let user choose
                    $unitSelect.prepend('<option value="">Select Unit</option>');
                    $unitSelect.val('');
                    $unitSelect.prop('disabled', false);
                    // leave price 0 until user selects
                }
            })
            .fail(function(jqxhr, textStatus, error) {
                console.error('Units load failed:', textStatus, error);
                $unitSelect.empty().append('<option value="">Error</option>').prop('disabled', true);
            });
    }

    // fetch unit rate (sale_rate) and set price + unit_name
    function fetchUnitRate(product_id, unit_id, isModal) {
        if (!unit_id) return;
        $.getJSON('ajax_get_unit_rate.php', { product_id: product_id, unit_id: unit_id })
            .done(function(res) {
                if (!res.success) {
                    console.warn('fetchUnitRate: no success', res);
                    return;
                }

                const rowPrefix = isModal ? 'modal_row_' : 'row_';
                const $row = $('#' + rowPrefix + product_id);
                const $priceInput = $row.find('.price-input');
                const $unitSelect = $row.find('.unit-select');

                // prefer explicit sale_rate returned by endpoint; fallback to purchase_rate or 0
                const rate = parseFloat(res.sale_rate || res.purchase_rate || 0);
                $priceInput.val(rate.toFixed(2));

                const targetItems = isModal ? modalItems : items;
                const item = targetItems.find(i => i.product_id === String(product_id));
                if (item) {
                    item.price = rate;
                    item.unit_id = String(unit_id);
                    // determine unit_name: pref from response, else option text
                    item.unit_name = (res.unit_name && res.unit_name !== '') ? res.unit_name : ($unitSelect.find('option:selected').text() || '');
                    $row.find('.total').text((item.price * item.quantity).toFixed(2));
                }

                if (isModal) calculateModalTotals(); else calculateTotals();
            })
            .fail(function(jqxhr, textStatus, error) {
                console.error('fetchUnitRate failed:', textStatus, error);
            });
    }


    $.getJSON('ajax/create_invoice/get_products_list.php', function (res) {
        if (res.status === 'success') {
            res.data.forEach(p => {
                $('#manualProductSelect').append(
                    `<option value="${p.product_id}">${p.product_name}</option>`
                );
            });
        }
    });
    $('#manualProductSelect').on('change', function () {
        const productId = $(this).val();
        if (!productId) return;
        $.getJSON('ajax/create_invoice/get_product_details.php', { product_id: productId }, function (res) {
            if (res.status === 'success') {
                addProductToInvoice(res.data[0], false);
                $('#manualProductSelect').val('');
            }
        });
    });
    $('#manualProductSelect').select2({
        placeholder: "-- Select Product Manually --",
        allowClear: true,
        width: '100%'
        
         
    });


});
</script>

</body>
</html>