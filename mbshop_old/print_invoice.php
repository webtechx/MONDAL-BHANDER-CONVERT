<?php
include_once("./db/conn.php");

$invoice_no = $_GET['invoice_no'] ?? null;

if (!$invoice_no) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing invoice number']);
    exit;
}

// Fetch the invoice data from the database based on $invoice_no
$query = "SELECT `invoice_id`, `invoice_no`, `customer_name`, `customer_mobile`, `invoice_date`, `total_amount`, `discount_amount`, `net_amount`, `payment_mode` FROM `invoice_master` WHERE `invoice_no` = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $invoice_no);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

$query = "SELECT `item_id`, `invoice_id`, `product_id`, `product_name`, `qty`, `unit_price`, `total_price` FROM `invoice_items` WHERE `invoice_id` = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $data['invoice_id']);
$stmt->execute();
$result = $stmt->get_result();
$data['items'] = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?php echo htmlspecialchars($data['invoice_no']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 10mm;
            width: 210mm; /* A5 landscape width */
            /* height: 148mm;  */
            /* border: 1px solid #000; */
            padding: 1px;
        }
        .invoice-container {
            width: 100%;
        }
         
        .invoice-details p {
            margin: 5px 0;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .invoice-table th, .invoice-table td {
            border: 1px solid #000;
            padding: 5px;
        }
        .invoice-table th {
            background-color: #f2f2f2;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        @media print {
            body {
                margin: 0;
                width: 210mm;
                /* height: 148mm; */
            }
            @page {
                size: A5 landscape;
                margin: 10mm;
            }
        }
    </style>
</head>
<body onload="window.print();">
    <div class="invoice-container">
        <div style="display: flex;">
            <div style="width: 33.33%;">
                <img src="./dashboard-source/assets/img/logo_2.png" width="200px" alt="Mondal Bhander Logo">
                    <p style="padding: 0; margin: 0; ">B/15/H/1 Braunfield Raw, Kol - 700027</p>
            </div>
             <div style="width: 33.33%;">
                <div style="text-align: center;"> 
                    <h1>Invoice</h1>
                </div>
            </div>
             <div style="width: 33.33%;">
                <div class="company-details">
                    <p style="text-align: right; padding-right: 5px;"><strong>Date:</strong> <?php echo htmlspecialchars($data['invoice_date'] ?? 'N/A'); ?></p>
                    <p style="text-align: right; padding-right: 5px;"><strong>Invoice No:</strong> <?php echo htmlspecialchars($data['invoice_no'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>
        <div class="invoice-details" style="margin-top: 10px; margin-bottom: 10px; display: flex;">

            <div style="width: 33.33%;"><strong>Customer Name:</strong> <?php echo htmlspecialchars($data['customer_name'] ?? 'N/A'); ?></div>
            <div style="width: 33.33%;"><strong>Mobile No:</strong> <?php echo htmlspecialchars($data['customer_mobile'] ?? 'N/A'); ?></div>
            <div style="width: 33.33%;"><strong>Payment Mode:</strong> <?php echo htmlspecialchars($data['payment_mode'] ?? 'N/A'); ?></div>
        </div>
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['items'])): ?>
                    <tr><td colspan="4">No items found</td></tr>
                <?php else: ?>
                    <?php foreach ($data['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name'] ?? 'N/A'); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($item['qty'] ?? 0); ?></td>
                            <td class="text-right"><?php echo htmlspecialchars(number_format($item['unit_price'] ?? 0, 2)); ?></td>
                            <td class="text-right"><?php echo htmlspecialchars(number_format($item['total_price'] ?? 0, 2)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-right">Subtotal:</th>
                    <th class="text-right"><?php echo htmlspecialchars(number_format($data['total_amount'] ?? 0, 2)); ?></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-right">Discount:</th>
                    <th class="text-right"><?php echo htmlspecialchars(number_format($data['discount_amount'] ?? 0, 2)); ?></th>
                </tr>
                <tr>
                    <th colspan="3" class="text-right">Net Amount:</th>
                    <th class="text-right"><?php echo htmlspecialchars(number_format($data['net_amount'] ?? 0, 2)); ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <script>
        // Close window after printing or canceling
        window.onafterprint = function() {
            window.close();
        };
    </script>
</body>
</html>
 