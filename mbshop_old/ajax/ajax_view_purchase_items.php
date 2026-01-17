<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once("../db/conn.php");

if (!isset($_GET['vendor_purchase_id'])) {
    exit('Invalid request');
}

$vendor_purchase_id = (int) $_GET['vendor_purchase_id'];

/* =====================================================
   FETCH BILL TYPE (GST / NON-GST)
   🔴 FIXED TABLE NAME: bill_type_master
===================================================== */
$purchaseInfo = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT btm.bill_type_name
     FROM vendor_purchase vp
     LEFT JOIN bill_type_master btm 
        ON btm.bill_type_id = vp.bill_type_id
     WHERE vp.vendor_purchase_id = '$vendor_purchase_id'"
));

$is_gst = false;
if (!empty($purchaseInfo['bill_type_name'])) {
    $type = strtoupper($purchaseInfo['bill_type_name']);
    if (strpos($type, 'GST') !== false && strpos($type, 'NON') === false) {
        $is_gst = true;
    }
}

/* =====================================================
   FETCH PURCHASE ITEMS
===================================================== */
$sql = "
    SELECT 
        vpi.*,
        pm.product_name,
        um.unit_name
    FROM vendor_purchase_items vpi
    LEFT JOIN product_master pm 
        ON pm.product_id = vpi.product_id
    LEFT JOIN unit_master um 
        ON um.unit_id = vpi.unit_id
    WHERE vpi.vendor_purchase_id = '$vendor_purchase_id'
";

$q = mysqli_query($conn, $sql);

if (!$q || mysqli_num_rows($q) == 0) {
    echo "<p class='text-danger text-center'>No purchase items found</p>";
    exit;
}
?>
<?php if (!$is_gst) { ?>
    <div class="alert alert-info mt-2 mb-0 text-center">
        <strong>NON-GST BILL</strong>
    </div>
<?php 
}
else
{
?>
    <div class="alert alert-success mt-2 mb-0 text-center">
        <strong>GST BILL</strong>
    </div>
<?php
}
?>
<table class="table table-bordered table-sm">
    <thead class="table-light">
        <tr>
            <th>Product</th>
            <th>Unit</th>
            <th>MRP</th>
            <th>Qty</th>
            <th>Free</th>
            <th>Rate</th>
            <th>Discount</th>

            <?php if ($is_gst) { ?>
                <th>Taxable</th>
                <th>CGST</th>
                <th>SGST</th>
                <th>IGST</th>
            <?php } ?>

            <th>Total</th>
        </tr>
    </thead>

    <tbody>
        <?php while ($row = mysqli_fetch_assoc($q)) { ?>
        <tr>
            <td><?= htmlspecialchars($row['product_name']) ?></td>
            <td><?= htmlspecialchars($row['unit_name']) ?></td>
            <td><?= number_format($row['mrp'], 2) ?></td>
            <td><?= $row['qty'] ?></td>
            <td><?= $row['free_qty'] ?></td>
            <td><?= number_format($row['purchase_rate'], 2) ?></td>
            <td><?= number_format($row['discount'], 2) ?></td>

            <?php if ($is_gst) { ?>
                <td><?= number_format($row['taxable_value'], 2) ?></td>
                <td><?= number_format($row['cgst_amount'], 2) ?></td>
                <td><?= number_format($row['sgst_amount'], 2) ?></td>
                <td><?= number_format($row['igst_amount'], 2) ?></td>
            <?php } ?>

            <td><strong><?= number_format($row['total_amount'], 2) ?></strong></td>
        </tr>
        <?php } ?>
    </tbody>
</table>


