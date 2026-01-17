<?php
include_once("./db/conn.php");

$report_id = $_GET['report_id'] ?? null;

// ------------------ CASE 1: REAL SAVED REPORT ------------------
if ($report_id && is_numeric($report_id) && $report_id > 0) {
    $report_id = (int)$report_id;

    // Main report info
    $sql = "SELECT from_date, to_date, total_quantity, total_amount 
            FROM stock_report 
            WHERE report_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $report_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 0) {
        die("<p style='color: red; text-align: center;'>Report not found.</p>");
    }
    $main = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    $from_date     = $main['from_date'];
    $to_date       = $main['to_date'];
    $total_qty     = $main['total_quantity'];
    $total_amount  = $main['total_amount'];

    // Details – now using product_id + JOIN to get product name
    $details_sql = "SELECT p.product_name AS product, d.rate, d.quantity, d.unit_id, um.unit_name, d.amount 
                    FROM stock_report_details d
                    JOIN product_master p ON d.product_id = p.product_id
                    LEFT JOIN unit_master um ON um.unit_id = d.unit_id
                    WHERE d.report_id = ? 
                    ORDER BY d.detail_id";
    $details_stmt = mysqli_prepare($conn, $details_sql);
    mysqli_stmt_bind_param($details_stmt, "i", $report_id);
    mysqli_stmt_execute($details_stmt);
    $details_result = mysqli_stmt_get_result($details_stmt);
}

// ------------------ CASE 2: PREVIEW MODE (before saving) ------------------
else {
    if (!isset($_SESSION['preview_report'])) {
        die("<p style='color: red; text-align: center;'>No preview data. Please generate the report first.</p>");
    }

    $data = $_SESSION['preview_report'];

    $from_date    = date('Y-m-01', strtotime($data['month']));
    $to_date      = date('Y-m-t', strtotime($data['month']));
    $total_qty    = $data['total_qty'];
    $total_amount = $data['total_amount'];

    // Session already contains product name, so just use it directly
    $details_result = $data['details']; // already has 'product', 'rate', 'quantity', 'unit_name', 'amount'
}

// ------------------ Number to Words Functions (unchanged) ------------------
function numberToWords($number) {
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    
    $number = round((float)$number, 2);
    $integerPart = floor($number);
    $fractionalPart = round(($number - $integerPart) * 100);

    if ($integerPart == 0) {
        $words = 'Zero Rupees';
    } else {
        $words = convertToWords($integerPart, $ones, $tens) . ' Rupees';
    }

    if ($fractionalPart > 0) {
        $words .= ' and ' . convertToWords($fractionalPart, $ones, $tens) . ' Paisa';
    }
    return trim($words);
}

function convertToWords($num, $ones, $tens) {
    if ($num < 20) return $ones[$num];
    if ($num < 100) return $tens[(int)($num/10)] . ($num%10 ? ' ' . $ones[$num%10] : '');
    if ($num < 1000) return $ones[(int)($num/100)] . ' Hundred' . ($num%100 ? ' ' . convertToWords($num%100, $ones, $tens) : '');
    if ($num < 100000) return convertToWords((int)($num/1000), $ones, $tens) . ' Thousand' . ($num%1000 ? ' ' . convertToWords($num%1000, $ones, $tens) : '');
    if ($num < 10000000) return convertToWords((int)($num/100000), $ones, $tens) . ' Lakh' . ($num%100000 ? ' ' . convertToWords($num%100000, $ones, $tens) : '');
    return convertToWords((int)($num/10000000), $ones, $tens) . ' Crore' . ($num%10000000 ? ' ' . convertToWords($num%10000000, $ones, $tens) : '');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Stock Management Report - Mondal Bhander</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <style>
        @media print {
            body { margin: 0; }
            #button-container { display: none !important; }
        }
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
        .a4-page { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 10mm; box-sizing: border-box; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 21px; }
        .header p { margin: 2px 0; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 6px; }
        th { background-color: #f2f2f2; }
        .right-align { text-align: right; }
        .center-align { text-align: center; }
        .footer { margin-top: 30px; font-size: 14px; }
        .signature { margin-top: 50px; text-align: right; }
    </style>
</head>
<body>
    <div class="a4-page">
        <div class="header">
            <h1>M/S MONDAL BHANDER</h1>
            <p>B/H/15/1 Brounfield Raw, Kolkata, West Bengal 700027</p>
            <p>Grocery and Stationery Store</p>
            <h3>Stock Statement from <?= date('d F, Y', strtotime($from_date)) ?> to <?= date('d F, Y', strtotime($to_date)) ?></h3>
        </div>

        <div id="button-container" style="text-align:center; margin:15px 0;">
            <button onclick="window.print()" style="padding:8px 20px; font-size:16px;">Print Report</button>
        </div>

        <table>
            <thead>
                <tr>
                    <th width="5%">SL.NO</th>
                    <th width="45%">PRODUCT NAME</th>
                    <th class="right-align" width="15%">RATE (Rs.)</th>
                    <th class="center-align" width="10%">QUANTITY</th>
                    <th class="center-align" width="10%">Unit</th>
                    <th class="right-align" width="15%">AMOUNT (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $sl_no = 0;
                // Works for both DB result and preview array (both have same keys now)
                $rows = is_object($details_result) ? mysqli_fetch_all($details_result, MYSQLI_ASSOC) : $details_result;
                foreach ($rows as $row): 
                    $sl_no++;
                ?>
                    <tr>
                        <td class="center-align"><?= $sl_no ?></td>
                        <td><?= htmlspecialchars($row['product']) ?></td>
                        <td class="right-align"><?= number_format($row['rate'], 2) ?></td>
                        <td class="center-align"><?= $row['quantity'] ?></td>
                        <td class="center-align"><?= htmlspecialchars($row['unit_name']) ?></td>
                        <td class="right-align"><?= number_format($row['amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>

                <tr style="font-weight:bold; background:#f0f0f0;">
                    <td colspan="3" class="right-align">TOTAL</td>
                    <td class="center-align"><?= $total_qty ?></td>
                    <td></td>
                    <td class="right-align">₹<?= number_format($total_amount, 2) ?></td>
                </tr>
                <tr>
                    <td colspan="6" class="right-align" style="padding:10px; font-size:14px;">
                        <strong>In Words: <?= $total_amount > 0 ? ucwords(strtolower(numberToWords($total_amount))) : 'Zero Rupees Only' ?></strong>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="signature">
            <p>_________________________</p>
            <p><strong>Subhendu Mondal</strong></p>
            <p><b>Authorised Signatory</b></p>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>