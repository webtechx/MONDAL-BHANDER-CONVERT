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
    <title>View All Invoices</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <!-- GLOBAL MAINLY STYLES-->
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <!-- PLUGINS STYLES-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <!-- THEME STYLES-->
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .search-input { margin-bottom: 15px; }
    </style>
</head>

<body class="fixed-navbar">
    <div class="page-wrapper">
        <!-- START HEADER-->
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html">
                    <span class="brand">Mondal Bhander</span>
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
                        <h5><b>View All Invoices</b></h5>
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
        <!-- Nav header side =========================================-->
        <?php include 'dashboard_header.php'; ?>
        <!-- Nav header side =========================================-->

        <!--=====================================-->
        <div class="content-wrapper">
        <!--=====================================-->

        <!--=========== Start Invoice Details===============================-->
            <div class="page-content fade-in-up">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ibox">
                            <div class="ibox-head">
                                <div class="ibox-title">Invoice Details</div>
                                <div class="ibox-tools">
                                    <a class="ibox-collapse"><i class="fa fa-minus"></i></a>
                                </div>
                            </div>
                            <div class="ibox-body">
                                <div class="row">
                                    <div class="col-sm-4 form-group">
                                        <input type="text" id="searchInput" class="form-control search-input" placeholder="Search by Invoice No, Name, or Mobile No...">
                                    </div>
                                </div>
                                <table style="width: 100%;" class="table">
                                    <thead class="bg-primary text-white">
                                        <tr>
                                            <th>Date</th>
                                            <th>Invoice No</th>
                                            <th>Customer Name</th>
                                            <th>Mobile No</th>
                                            <th class="text-right">Total</th>
                                            <th class="text-right">Discount</th>
                                            <th class="text-right">Grand Total</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12px;" id="invoiceTable">
                                        <?php
                                        $sql = "SELECT `invoice_id`, `invoice_no`, `customer_name`, `customer_mobile`, `invoice_date`, `total_amount`, `discount_amount`, `net_amount`, `payment_mode` 
                                                FROM `invoice_master` 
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
                                                echo "<td>" . htmlspecialchars($invoice['customer_mobile']) . "</td>";
                                                echo "<td class='text-right'>" . number_format($invoice['total_amount'], 2) . "</td>";
                                                echo "<td class='text-right'>" . number_format($invoice['discount_amount'], 2) . "</td>";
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
        <!--=========== End Invoice Details===============================-->

        <!-- Invoice Details Modal -->
        <div class="modal fade" id="invoiceModal" tabindex="-1" role="dialog" aria-labelledby="invoiceModalLabel" aria-hidden="true">
            <div class="modal-dialog  " role="document" style="max-width: 1000px;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="invoiceModalLabel">Invoice Details : <span id="modalInvoiceNo"></span></h5>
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
                                        <th style="width:300px">Product</th>
                                        <th style="width:60px" class="text-center">Qty</th>
                                        <th style="width:80px" class="text-right">Unit</th>
                                        <th style="width:80px" class="text-right">Unit Price</th>
                                        <th style="width:100px" class="text-right">Total</th>
                                        <th style="width:80px" class="text-right">Action</th>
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
                                            <input type="text" id="modalDiscount" class="discount-input" min="0" step="0.01" size="10" style="text-align: right;"  onkeyup="check_decimal(this)">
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
    <script src="dashboard-source/assets/vendors/jquery/dist/jquery.min.js"></script>
    <script src="dashboard-source/assets/vendors/popper.js/dist/umd/popper.min.js"></script>
    <script src="dashboard-source/assets/vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="dashboard-source/assets/vendors/metisMenu/dist/metisMenu.min.js"></script>
    <script src="dashboard-source/assets/vendors/jquery-slimscroll/jquery.slimscroll.min.js"></script>
    <script src="dashboard-source/assets/js/app.min.js"></script>
    <script src="dashboard-source/assets/js/scrollbar_reset.js"></script>

    <script>
        $(document).ready(function() {
            const invoiceDetailsUrl = 'api/get_invoice_details.php';
            const updateInvoiceUrl = 'update_invoice.php';
            let modalItems = [];

            // Search filter
            $("#searchInput").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#invoiceTable tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Check decimal input
            window.check_decimal = function(x) {
                var str = "0123456789.";
                var i = 0;
                var number_of_decimal_point = 0;
                while (i < x.value.length) {
                    if (str.indexOf(x.value.charAt(i)) === -1) {
                        x.value = x.value.substring(0, i);
                        return false;
                    }
                    if (".".indexOf(x.value.charAt(i)) !== -1) {
                        number_of_decimal_point++;
                        if (number_of_decimal_point > 1) {
                            x.value = x.value.substring(0, i);
                            return false;
                        }
                    }
                    i++;
                }
            };

            // delegated handler for invoice links (handles dynamic rows too)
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
                            modalItems = (response.items || []).map(item => ({
                                product_id: String(item.product_id),
                                name: item.product_name,
                                quantity: parseInt($ (item.qty) || item.qty) || parseInt(item.qty) || 1,
                                // ensure numeric price
                                price: parseFloat(item.unit_price) || 0,
                                unit_id: item.unit_id !== null && item.unit_id !== '' && typeof item.unit_id !== 'undefined' ? String(item.unit_id) : null,
                                unit_name: item.unit_name || ''
                            }));

                            // fallback normalization (in case above parsing failed)
                            modalItems = modalItems.map(mi => ({
                                product_id: mi.product_id,
                                name: mi.name || '',
                                quantity: Number.isInteger(mi.quantity) && mi.quantity > 0 ? mi.quantity : 1,
                                price: isNaN(mi.price) ? 0 : mi.price,
                                unit_id: mi.unit_id,
                                unit_name: mi.unit_name || ''
                            }));

                            console.log('modalItems:', modalItems);
                            $('#modalInvoiceId').val(invoice.invoice_id);
                            $('#modalInvoiceNo').text(invoice.invoice_no);
                            $('#modalCustomerName').val(invoice.customer_name);
                            $('#modalCustomerMobile').val(invoice.customer_mobile);
                            $('#modalInvoiceDate').text(new Date(invoice.invoice_date).toLocaleString());
                            $('#modalPaymentMode').val(invoice.payment_mode);
                            $('#modalSubtotal').text(parseFloat(invoice.total_amount).toFixed(2));
                            $('#modalDiscount').val(parseFloat(invoice.discount_amount).toFixed(2));
                            $('#modalNetAmount').text(parseFloat(invoice.net_amount).toFixed(2));

                            $('#modalInvoiceItems').empty();
                            if (modalItems.length === 0) {
                                $('#modalInvoiceItems').append('<tr><td colspan="6">No items found</td></tr>');
                            } else {
                                // append rows first
                                modalItems.forEach(item => {
                                    appendModalRow(item);
                                });
                                // then load units for each row (this will auto-select saved unit & price)
                                modalItems.forEach(item => {
                                    loadUnitsForProduct(item.product_id, true);
                                });
                            }
                            calculateModalTotals();

                            // open modal (in case anchor behavior doesn't)
                            $('#invoiceModal').modal('show');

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

                if (!customerMobile || !customerName) {
                    alert('Please enter customer name and mobile number.');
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
                        unit_id: item.unit_id || '',
                        unit_name: item.unit_name || '',
                        qty: item.quantity,
                        unit_price: item.price,
                        total_price: (parseFloat(item.price) || 0) * (parseInt(item.quantity) || 0)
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

            // Barcode input handling (modal)
            $('#modalBarcodeInput').on('input', debounce(function() {
                const barcode = $(this).val();
                if (processBarcode(barcode, true)) {
                    $(this).val('');
                }
            }, 50)).on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    const barcode = $(this).val();
                    if (processBarcode(barcode, true)) {
                        $(this).val('');
                    }
                }
            });

            // Quantity and price input handling (modal)
            $('#modalInvoiceItems').on('input', '.qty-input', function() {
                const product_id = $(this).closest('tr').attr('id').replace('modal_row_', '');
                updateQuantity(product_id, $(this).val(), true);
            }).on('input', '.price-input', function() {
                const product_id = $(this).closest('tr').attr('id').replace('modal_row_', '');
                updatePrice(product_id, $(this).val(), true);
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

            function processBarcode(barcode, isModal) {
                barcode = barcode.trim();
                console.log(isModal ? 'Modal Barcode input:' : 'Barcode input:', barcode);
                if (barcode.length >= 5 && barcode.length <= 15 && /^\d+$/.test(barcode)) {
                    fetchProduct(barcode, isModal);
                    return true;
                }
                return false;
            }

            function fetchProduct(barcode, isModal) {
                console.log('Fetching product for barcode:', barcode);
                $.ajax({
                    url: 'api/get_product_details.php',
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
                const existingItem = modalItems.find(item => item.product_id === product_id);

                if (existingItem) {
                    existingItem.quantity++;
                    updateRow(product_id, true);
                } else {
                    const item = {
                        product_id: product_id,
                        name: product.product_name,
                        price: 0.00, // default 0 until unit selected
                        quantity: 1,
                        unit_id: null,
                        unit_name: ''
                    };
                    modalItems.push(item);
                    appendModalRow(item);
                    loadUnitsForProduct(product_id, true); // load units for new row
                }

                calculateModalTotals();
            }

            function appendModalRow(item) {
                const row = `
                    <tr id="modal_row_${item.product_id}">
                        <td><b>${escapeHtml(item.name)}</b></td>
                        <td class="text-center">
                            <input type="text" class="qty-input" value="${item.quantity}" min="1" step="1" size="10" style="text-align: center;" onkeyup="check_decimal(this)">
                        </td>
                        <td class="text-right">
                            <select class="form-control unit-select">
                                <option value="">Unit</option>
                            </select>
                        </td>
                        <td class="text-right">
                            <input type="text" class="price-input" value="${parseFloat(item.price).toFixed(2)}" min="0" step="0.01" size="10" style="text-align: right;" onkeyup="check_decimal(this)">
                        </td>
                        <td class="text-right total">${(parseFloat(item.price) * parseInt(item.quantity)).toFixed(2)}</td>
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

            function escapeHtml(text) {
                if (!text) return '';
                return String(text)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function updateRow(product_id, isModal) {
                // only modal list exists on this page
                const targetItems = modalItems;
                const rowPrefix = 'modal_row_';
                const item = targetItems.find(i => i.product_id === String(product_id));
                if (!item) return;
                $(`#${rowPrefix}${product_id} .qty-input`).val(item.quantity);
                $(`#${rowPrefix}${product_id} .price-input`).val(parseFloat(item.price).toFixed(2));
                $(`#${rowPrefix}${product_id} .total`).text((parseFloat(item.price) * parseInt(item.quantity)).toFixed(2));
            }

            window.updateQuantity = function(product_id, qty, isModal) {
                const targetItems = modalItems;
                const rowPrefix = 'modal_row_';
                const item = targetItems.find(i => i.product_id === String(product_id));
                if (!item) return;
                const newQty = qty === '' ? 1 : parseInt(qty);
                item.quantity = (isNaN(newQty) || newQty < 1) ? 1 : newQty;
                $(`#${rowPrefix}${product_id} .total`).text((parseFloat(item.price) * item.quantity).toFixed(2));
                calculateModalTotals();
            };

            window.updatePrice = function(product_id, price, isModal) {
                const targetItems = modalItems;
                const rowPrefix = 'modal_row_';
                const item = targetItems.find(i => i.product_id === String(product_id));
                if (!item) return;
                const newPrice = price === '' ? 0 : parseFloat(price);
                item.price = (isNaN(newPrice) || newPrice < 0) ? 0 : newPrice;
                $(`#${rowPrefix}${product_id} .total`).text((item.price * item.quantity).toFixed(2));
                calculateModalTotals();
            };

            window.removeItem = function(product_id, isModal) {
                if (confirm("Are you sure to delete?")) {
                    modalItems = modalItems.filter(i => i.product_id !== String(product_id));
                    $(`#modal_row_${product_id}`).remove();
                    calculateModalTotals();
                }
            };

            function calculateModalTotals() {
                const subtotal = modalItems.reduce((sum, item) => sum + (parseFloat(item.price || 0) * parseInt(item.quantity || 0)), 0);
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

            // load units for product_id (isModal true here)
            function loadUnitsForProduct(product_id, isModal) {
                // only modal usage on this page; keep param for compatibility
                const $row = $('#modal_row_' + product_id);
                if ($row.length === 0) return;

                const $unitSelect = $row.find('.unit-select');
                const $priceInput = $row.find('.price-input');

                // default while loading
                $unitSelect.empty().append('<option value="">Loading...</option>').prop('disabled', true);
                $priceInput.val('0.00');

                // find the modal item
                const item = modalItems.find(i => i.product_id === String(product_id));
                if (item) {
                    item.price = item.price ? parseFloat(item.price) : 0;
                    // we'll reset unit info below if needed
                }

                $.getJSON('ajax_get_unit_rate.php', { product_id: product_id })
                    .done(function(res) {
                        $unitSelect.empty();
                        if (!res.success || !Array.isArray(res.units) || res.units.length === 0) {
                            $unitSelect.append('<option value="">No Unit</option>').prop('disabled', true);
                            // keep price as-is (if you prefer force 0, uncomment below)
                            // $priceInput.val('0.00');
                            return;
                        }

                        // append options (normalize to strings)
                        res.units.forEach(function(u) {
                            $unitSelect.append($('<option>', { value: String(u.unit_id), text: u.unit_name }));
                        });

                        // if item has saved unit_id, try to select it
                        if (item && item.unit_id) {
                            const findOpt = $unitSelect.find('option[value="' + String(item.unit_id) + '"]');
                            if (findOpt.length) {
                                $unitSelect.val(String(item.unit_id)).prop('disabled', false);
                                // fetch unit rate (this sets price + unit_name)
                                fetchUnitRate(product_id, String(item.unit_id), true);
                                return;
                            } else {
                                // saved unit_id not present in returned list -> leave unselected
                                $unitSelect.prepend('<option value="">Select Unit</option>').val('').prop('disabled', false);
                                // ensure price is zero until a valid unit is selected
                                if (item) { item.unit_id = null; item.unit_name = ''; item.price = 0; }
                                $priceInput.val('0.00');
                                calculateModalTotals();
                                return;
                            }
                        }

                        // no saved unit -> auto-select if only 1 unit, else show Select Unit and set price 0
                        if (res.units.length === 1) {
                            const onlyUnitId = String(res.units[0].unit_id);
                            $unitSelect.val(onlyUnitId).prop('disabled', false);
                            fetchUnitRate(product_id, onlyUnitId, true);
                        } else {
                            $unitSelect.prepend('<option value="">Select Unit</option>').val('').prop('disabled', false);
                            if (item) { item.unit_id = null; item.unit_name = ''; item.price = 0; }
                            $priceInput.val('0.00');
                            calculateModalTotals();
                        }
                    })
                    .fail(function(jqxhr, textStatus, error) {
                        console.error('Units load failed:', textStatus, error);
                        $unitSelect.empty().append('<option value="">Error</option>').prop('disabled', true);
                    });
            }

            // fetch unit rate and update modal item
            function fetchUnitRate(product_id, unit_id, isModal) {
                if (!unit_id) return;
                $.getJSON('ajax_get_unit_rate.php', { product_id: product_id, unit_id: unit_id })
                    .done(function(res) {
                        if (!res.success) {
                            console.warn('fetchUnitRate: no success', res);
                            return;
                        }

                        const $row = $('#modal_row_' + product_id);
                        const $priceInput = $row.find('.price-input');
                        const $unitSelect = $row.find('.unit-select');

                        const rate = parseFloat(res.sale_rate || res.purchase_rate || 0) || 0;
                        $priceInput.val(rate.toFixed(2));

                        const item = modalItems.find(i => i.product_id === String(product_id));
                        if (item) {
                            item.price = rate;
                            item.unit_id = String(unit_id);
                            // set unit_name from response or option text
                            item.unit_name = res.unit_name && res.unit_name !== '' ? res.unit_name : ($unitSelect.find('option:selected').text() || '');
                            $row.find('.total').text((item.price * item.quantity).toFixed(2));
                        }

                        calculateModalTotals();
                    })
                    .fail(function(jqxhr, textStatus, error) {
                        console.error('fetchUnitRate failed:', textStatus, error);
                    });
            }

            // When unit changes in modal, update rate or reset to 0
            $('#modalInvoiceItems').on('change', '.unit-select', function () {
                const $row = $(this).closest('tr');
                const product_id = $row.attr('id').replace('modal_row_', '');
                const unit_id = $(this).val();

                if (!unit_id) {
                    // reset price to 0 if user deselects
                    $row.find('.price-input').val('0.00');
                    const item = modalItems.find(i => i.product_id === String(product_id));
                    if (item) { item.price = 0; item.unit_id = null; item.unit_name = ''; }
                    $row.find('.total').text('0.00');
                    calculateModalTotals();
                    return;
                }

                fetchUnitRate(product_id, unit_id, true);
            });

        });
    </script>
</body>
</html>
