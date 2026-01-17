<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

$report_id = (int)($_GET['id'] ?? 0);
if ($report_id <= 0) die("Invalid report ID");

// ---------------- HEADER ----------------
$header_sql = "SELECT from_date, to_date, total_quantity, total_amount 
               FROM stock_report 
               WHERE report_id = ?";
$hs = mysqli_prepare($conn, $header_sql);
mysqli_stmt_bind_param($hs, "i", $report_id);
mysqli_stmt_execute($hs);
$header_res = mysqli_stmt_get_result($hs);
$header = mysqli_fetch_assoc($header_res);
mysqli_stmt_close($hs);

if (!$header) die("Report not found!");

// ---------------- DETAILS ----------------
// stock_report_details: detail_id, report_id, product_id, product_name, unit_id, rate, quantity, amount
$details = [];
$q = "SELECT 
        d.detail_id,
        d.product_id,
        p.product_name,
        d.unit_id,
        d.rate,
        d.quantity,
        d.amount
      FROM stock_report_details d
      LEFT JOIN product_master p ON d.product_id = p.product_id
      WHERE d.report_id = ?
      ORDER BY d.detail_id";

$ds = mysqli_prepare($conn, $q);
mysqli_stmt_bind_param($ds, "i", $report_id);
mysqli_stmt_execute($ds);
$r_res = mysqli_stmt_get_result($ds);
while ($row = mysqli_fetch_assoc($r_res)) {
    $details[] = $row;
}
mysqli_stmt_close($ds);

// ---------------- POST: SAVE ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = $_POST['items'] ?? [];

    mysqli_begin_transaction($conn);
    try {
        // Remove old details
        $del_sql = "DELETE FROM stock_report_details WHERE report_id = ?";
        $del_stmt = mysqli_prepare($conn, $del_sql);
        mysqli_stmt_bind_param($del_stmt, "i", $report_id);
        mysqli_stmt_execute($del_stmt);
        mysqli_stmt_close($del_stmt);

        $total_qty = 0;
        $total_amt = 0.0;

        $ins_sql = "INSERT INTO stock_report_details 
                        (report_id, product_id, rate, quantity, unit_id, amount) 
                    VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $ins_sql);

        foreach ($items as $item) {
            $pid     = (int)($item['pid'] ?? 0);
            $rate    = (float)($item['rate'] ?? 0);
            $qty     = (float)($item['qty'] ?? 0); // float in case you later allow decimal
            $unit_id = (int)($item['unit'] ?? 0);

            if ($pid < 1 || $rate <= 0 || $qty <= 0 || $unit_id <= 0) {
                continue;
            }

            $amt = round($rate * $qty, 2);

            // i = int, d = double
            mysqli_stmt_bind_param(
                $stmt,
                "iidiid",     // report_id, product_id, rate, quantity, unit_id, amount
                $report_id,   // i
                $pid,         // i
                $rate,        // d
                $qty,         // i (or d, but we use i for now)
                $unit_id,     // i
                $amt          // d
            );
            mysqli_stmt_execute($stmt);

            $total_qty += $qty;
            $total_amt += $amt;
        }

        mysqli_stmt_close($stmt);

        // Update header
        $upd_sql = "UPDATE stock_report 
                    SET total_quantity = ?, total_amount = ? 
                    WHERE report_id = ?";
        $upd_stmt = mysqli_prepare($conn, $upd_sql);
        mysqli_stmt_bind_param($upd_stmt, "ddi", $total_qty, $total_amt, $report_id);
        mysqli_stmt_execute($upd_stmt);
        mysqli_stmt_close($upd_stmt);

        mysqli_commit($conn);
        header("Location: stock_report_history.php?msg=" . urlencode("Stock Report Updated Successfully!"));
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        die("Error updating report: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Stock Report</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/jvectormap/jquery-jvectormap-2.0.3.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .table th { background:#f8f9fa; text-align:center; }
        .amount { font-weight:bold; color:#0d6efd; }
        .total-row { background:#e9f7ef !important; font-weight:bold; }
        .select2-container--default .select2-selection--single {
            height: 36px;
            padding: 4px 8px;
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
                <li><a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a></li>
                <li class="header-name"><h5><b>Edit Stock Report</b></h5></li>
            </ul>
            <ul class="nav navbar-toolbar">
                <li class="dropdown dropdown-user">
                    <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                        <img src="dashboard-source/assets/img/admin-avatar.png" />
                        <span>Admin</span><i class="fa fa-angle-down m-l-5"></i>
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
                <div class="col-lg-12">
                    <div class="ibox">
                        <div class="ibox-head">
                            <div>
                                <h3>Edit Stock Report - <?= date('F Y', strtotime($header['from_date'])) ?></h3>
                                <small>
                                    Period: <?= date('d M Y', strtotime($header['from_date'])) ?>
                                    to <?= date('d M Y', strtotime($header['to_date'])) ?>
                                </small>
                            </div>
                        </div>
                        <div class="ibox-body">
                            <form method="post">
                                <table class="table table-bordered" id="itemsTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th width="400px">Product Name</th>
                                            <th width="150px">Unit</th>
                                            <th width="100px">Rate (₹)</th>
                                            <th width="80px">Quantity</th>
                                            <th width="120px">Amount (₹)</th>
                                            <th class="text-center" width="80px">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($details as $i => $d): ?>
                                        <tr>
                                            <td><?= $i+1 ?></td>
                                            <td>
                                                <!-- Existing product: show name, hidden ID -->
                                                <input type="hidden" name="items[<?= $i ?>][pid]" value="<?= (int)$d['product_id'] ?>">
                                                <?= htmlspecialchars($d['product_name'] ?: 'Unknown Product') ?>
                                            </td>
                                            <td>
                                                <!-- Unit will be filled via AJAX per product -->
                                                <select name="items[<?= $i ?>][unit]" 
                                                        class="form-control unit-select" 
                                                        data-selected-unit="<?= (int)$d['unit_id'] ?>" 
                                                        required>
                                                    <option value="">Loading units...</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number"
                                                       step="0.01"
                                                       name="items[<?= $i ?>][rate]" 
                                                       value="<?= number_format((float)$d['rate'], 2, '.', '') ?>" 
                                                       class="form-control calc text-right rate-input"
                                                       readonly required>
                                            </td>
                                            <td>
                                                <input type="number"
                                                       name="items[<?= $i ?>][qty]"
                                                       value="<?= $d['quantity'] ?>"
                                                       class="form-control calc text-center"
                                                       required min="1">
                                            </td>
                                            <td class="amount text-right"><?= number_format($d['amount'], 2) ?></td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-danger btn-sm remove-row">Delete</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="total-row">
                                            <td colspan="4" class="text-right"><strong>TOTAL</strong></td>
                                            <td class="text-center">
                                                <strong id="total_qty"><?= (float)$header['total_quantity'] ?></strong>
                                            </td>
                                            <td class="text-right">
                                                <strong id="total_amt">₹<?= number_format($header['total_amount'], 2) ?></strong>
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>

                                <div class="mt-3 clearfix">
                                    <button type="button" id="addRow" class="btn btn-info">Add Product</button>
                                    <button type="submit" class="btn btn-success float-right">Update Report</button>
                                    <a href="stock_report_history.php" class="btn btn-secondary float-right mr-2">Back</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include 'dashboard_footer.php'; ?>
    </div>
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
// Create Select2 for product search (used in new rows)
function createProductSelect2($select) {
    $select.select2({
        placeholder: "Type product name...",
        allowClear: true,
        ajax: {
            url: 'ajax_search_products.php',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { q: params.term || '' };
            },
            processResults: function (data) {
                return { results: data };
            },
            cache: true
        }
    });

    // When product selected → Load units for that product
    $select.on('select2:select', function (e) {
        var $row = $(this).closest("tr");
        var pid = e.params.data.id;
        var $unitSel = $row.find('select[name*="[unit]"]');
        var $rateInput = $row.find('input[name*="[rate]"]');

        // Store pid in hidden input (for saving)
        var hiddenPid = $row.find('input[name*="[pid]"]');
        if (hiddenPid.length === 0) {
            $row.find('td:eq(1)').prepend(
                '<input type="hidden" name="' + $select.attr('name').replace('[pid]', '[pid]') + '" />'
            );
            hiddenPid = $row.find('input[name*="[pid]"]');
        }
        hiddenPid.val(pid);

        $.ajax({
            url: "ajax_get_unit_rate.php",
            type: "GET",
            dataType: "json",
            data: { product_id: pid, unit_id: 0 }, // 0 = get all units
            success: function(res) {
                $unitSel.empty();

                if (res.units && res.units.length === 1) {
                    // ✅ Only one unit → auto-select, no "Select Unit"
                    var u = res.units[0];
                    $unitSel.append('<option value="' + u.unit_id + '">' + u.unit_name + '</option>');
                    $unitSel.val(u.unit_id).trigger('change'); // this will fetch rate
                } else if (res.units && res.units.length > 1) {
                    // ✅ Multiple units → show "Select Unit"
                    $unitSel.append('<option value="">Select Unit</option>');
                    res.units.forEach(function(u) {
                        $unitSel.append('<option value="' + u.unit_id + '">' + u.unit_name + '</option>');
                    });
                } else {
                    // ❌ No units found
                    $unitSel.append('<option value="">No Units</option>');
                }
            }

        });

        // Reset row values
        $rateInput.val('').prop('readonly', true);
        $row.find('input[name*="[qty]"]').val('');
        $row.find('.amount').text('0.00');
        recalculate();
    });
}

// When unit changes → fetch rate for that (product, unit)
$(document).on('change', 'select[name*="[unit]"]', function () {
    var $row = $(this).closest('tr');
    var unitId = $(this).val();

    // Try to find product from select2 or hidden input
    var productId = $row.find('select.product-select').val() || 
                    $row.find('input[name*="[pid]"]').val();

    var $rateInput = $row.find('input[name*="[rate]"]');

    if (!productId || !unitId) {
        $rateInput.val('0.00');
        recalculate();
        return;
    }

    $.ajax({
        url: 'ajax_get_unit_rate.php',
        type: 'GET',
        dataType: 'json',
        data: { product_id: productId, unit_id: unitId },
        success: function (res) {
            if (res.success && res.purchase_rate > 0) {
                $rateInput.val(parseFloat(res.purchase_rate).toFixed(2));
            } else {
                $rateInput.val('0.00');
            }

            $rateInput.prop('readonly', true);
            recalculate();
        }
    });
});

// Recalculate totals
function recalculate() {
    let total_qty = 0;
    let total_amt = 0;

    $("#itemsTable tbody tr").each(function () {
        let rate = parseFloat($(this).find('input[name*="[rate]"]').val()) || 0;
        let qty = parseFloat($(this).find('input[name*="[qty]"]').val()) || 0;
        let amt = rate * qty;

        $(this).find('.amount').text(amt.toFixed(2));
        total_qty += qty;
        total_amt += amt;
    });

    $("#total_qty").text(total_qty);
    $("#total_amt").text("₹" + total_amt.toFixed(2));
}

$(document).on("input", ".calc", recalculate);

$(document).on("click", ".remove-row", function () {
    $(this).closest("tr").remove();
    recalculate();

    // Re-number rows
    $("#itemsTable tbody tr").each(function (idx) {
        $(this).find('td:first').text(idx + 1);
    });
});

// Add row with Select2 init
$("#addRow").click(function () {
    let index = $("#itemsTable tbody tr").length;
    let html = `
    <tr>
        <td>${index+1}</td>
        <td>
            <select name="items[${index}][pid]" class="form-control product-select" required style="width:100%"></select>
        </td>
        <td>
            <select name="items[${index}][unit]" class="form-control unit-select" required>
                <option value="">Select Unit</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" name="items[${index}][rate]" class="form-control calc text-right rate-input" required readonly>
        </td>
        <td>
            <input type="number" name="items[${index}][qty]" class="form-control calc text-center" required min="1">
        </td>
        <td class="amount text-right">0.00</td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm remove-row">Delete</button>
        </td>
    </tr>`;
    $("#itemsTable tbody").append(html);
    createProductSelect2($("#itemsTable tbody tr:last .product-select"));
});

// Init for page load
$(document).ready(function () {
    // For new rows added later
    $(".product-select").each(function () {
        createProductSelect2($(this));
    });

    // For existing rows: load units from DB and select stored unit
    $("#itemsTable tbody tr").each(function () {
        var $row = $(this);
        var pid = $row.find('input[name*="[pid]"]').val();
        var $unitSel = $row.find('select[name*="[unit]"]');
        var selectedUnit = $unitSel.data('selected-unit');

        if (pid > 0) {
            $.ajax({
                url: "ajax_get_unit_rate.php",
                type: "GET",
                dataType: "json",
                data: { product_id: pid, unit_id: 0 }, // get all units for this product
                success: function (res) {
                    $unitSel.empty().append('<option value="">Select Unit</option>');

                    if (res.units && res.units.length) {
                        res.units.forEach(function (u) {
                            $unitSel.append('<option value="' + u.unit_id + '">' + u.unit_name + '</option>');
                        });

                        if (selectedUnit) {
                            $unitSel.val(selectedUnit);
                        } else {
                            $unitSel.val(res.units[0].unit_id);
                        }

                        $unitSel.trigger('change'); // this will load rate also
                    } else {
                        $unitSel.append('<option value="">No Units</option>');
                    }
                }
            });
        }
    });

    recalculate();
});
</script>
</body>
</html>
