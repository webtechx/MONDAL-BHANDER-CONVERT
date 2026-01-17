<?php
include_once("./db/conn.php");
 $report_id = $_GET['report_id'] ?? null;

//SELECT `report_id`, `report_date`, `from_date`, `to_date`, `total_quantity`, `total_amount` FROM `stock_report` WHERE 1
if (!$report_id) {
    die("<p style='color: red; text-align: center;'>No report ID provided.</p>");
}
// Fetch report details
$sql = "SELECT report_date, from_date, to_date, total_quantity, total_amount
FROM stock_report
WHERE report_id =  $report_id";
//fetch associative array
if($result = mysqli_query($conn, $sql))
{
    if ($row = mysqli_fetch_assoc($result)) {
        $from_date = $row['from_date'];
        $to_date = $row['to_date'];
    } else {
        die("<p style='color: red; text-align: center;'>Report not found.</p>");
    }
}


function numberToWords($number) {
    $ones = array(
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'
    );
    $tens = array(
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'
    );
    $scales = array('', 'Thousand', 'Lakh', 'Crore');

    if (!is_numeric($number)) {
        return '';
    }

    $number = round($number, 2);
    $integerPart = floor($number);
    $fractionalPart = round(($number - $integerPart) * 100);

    if ($integerPart == 0) {
        $words = 'Zero Rupees';
    } else {
        $words = '';
        $digits = str_pad($integerPart, 9, '0', STR_PAD_LEFT);
        $crores = (int)substr($digits, 0, 2);
        $lakhs = (int)substr($digits, 2, 2);
        $thousands = (int)substr($digits, 4, 2);
        $hundreds = (int)substr($digits, 6, 1);
        $tensUnits = (int)substr($digits, 7, 2);

        if ($crores) {
            $words .= numberToWords_hundred($crores, $ones, $tens) . ' Crore ';
        }
        if ($lakhs) {
            $words .= numberToWords_hundred($lakhs, $ones, $tens) . ' Lakh ';
        }
        if ($thousands) {
            $words .= numberToWords_hundred($thousands, $ones, $tens) . ' Thousand ';
        }
        if ($hundreds) {
            $words .= $ones[$hundreds] . ' Hundred ';
        }
        if ($tensUnits) {
            if ($words != '') $words .= 'and ';
            $words .= numberToWords_hundred($tensUnits, $ones, $tens);
        }
        $words = trim($words) . ' Rupees';
    }

    if ($fractionalPart > 0) {
        $words .= ' and ' . numberToWords_hundred($fractionalPart, $ones, $tens) . ' Paisa';
    }

    return strtoupper(trim($words));
}

function numberToWords_hundred($num, $ones, $tens) {
    $word = '';
    if ($num > 19) {
        $word .= $tens[(int)($num / 10)];
        if ($num % 10) {
            $word .= ' ' . $ones[$num % 10];
        }
    } else {
        $word .= $ones[$num];
    }
    return $word;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Stock Management Report - Mondal Bhander</title>
    <style>
        @media print {
            body {
                margin: 0;
            }
            #button-container {
                display: none !important;
            }
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .a4-page {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 10mm;
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 21px;
        }
        .header p {
            margin: 2px 0;
            font-size: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .right-align {
            text-align: right;
        }
        .center-align {
            text-align: center;
        }
        .footer {
            margin-top: 20px;
            font-size: 14px;
        }
        .signature {
            margin-top: 40px;
            text-align: right;
            font-size: 14px;
        }
        .error {
            color: red;
            text-align: center;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="a4-page">
         <div class="header">
            <h1>M/S MONDAL BHANDER</h1>
            <p>B/H/15/1 Brounfield Raw, Kolkata, West Bengal 700027</p>
            <p>Grocery and Stationery Store</p>
            <h2>Stock Statement from <?php echo date('d M, Y', strtotime($from_date)); ?> to <?php echo date('d M, Y', strtotime($to_date)); ?></h2>
        </div>
        <div id="button-container" style="margin-bottom: 10px; display: flex; justify-content: center; gap: 20px;">
            <button onclick="window.print()">Print Report</button>
        </div>

        <table>
            <thead>
                <tr>
                    <th>SL.NO</th>
                    <th>PRODUCT NAME</th>
                    <th class="right-align">RATE (Rs.)</th>
                    <th class="center-align">QUANTITY</th>
                    <th class="center-align">Unit</th>
                    <th class="right-align">AMOUNT (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                
                    // Fetch report details
                    $sql = "SELECT product_name AS product, rate, quantity, unit_name, amount 
                            FROM stock_report_details 
                            WHERE report_id = ? 
                            ";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $report_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);

                    if (!$result) {
                        echo "<tr><td colspan='6' class='error'>Error executing query: " . mysqli_error($conn) . "</td></tr>";
                    } else if (mysqli_num_rows($result) == 0) {
                        echo "<tr><td colspan='6' class='error'>No sales report data found for the selected month.</td></tr>";
                    } else {
                        $sl_no = 0;

                        while ($row = mysqli_fetch_assoc($result)) {
                            $sl_no++;
                            $total_qty += $row['quantity'];
                            $total_amount += $row['amount'];
                            


                ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sl_no); ?></td>
                                <td><?php echo htmlspecialchars($row['product']); ?></td>
                                <td class='right-align'><?php echo htmlspecialchars(number_format($row['rate'], 2, '.', '')); ?></td>
                                <td class='center-align'><?php echo htmlspecialchars($row['quantity']); ?></td>
                                <td class="center-align"><?php echo htmlspecialchars($row['unit_name']); ?></td>
                                <td class='right-align'><?php echo htmlspecialchars(number_format($row['amount'], 2, '.', '')); ?></td>
                            </tr>
                <?php
                        }
                    }
                    mysqli_stmt_close($stmt);
                
                ?>
                <tr>
                    <td colspan="3" class="right-align"><strong>TOTAL</strong></td>
                    <td class="center-align"><strong><?php echo htmlspecialchars($total_qty); ?></strong></td>
                    <td></td>
                    <td class="right-align"><strong><?php echo htmlspecialchars(number_format($total_amount, 2, '.', '')); ?></strong></td>
                </tr>
                <tr>
                    <td colspan="6" class="right-align">
                        <strong>Amount in Words: 
                        <?php
                        // Convert total amount to words
                        if ($total_amount > 0) {
                            echo ucwords(strtolower(htmlspecialchars(numberToWords($total_amount))));
                        } else {
                            echo "Zero Rupees";
                        }
                        ?>
                        </strong>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="signature">
            <p>Subhendu Mondal</p>
            <p><b>Authorised Signatory</b></p>
        </div>
          <div id="button-container" style="margin-top: 20px; margin-bottom: 150px;  display: flex; justify-content: center; gap: 20px;">
            <button onclick="window.print()">Print Report</button>
        </div>

    </div>
</body>
</html>
<?php
// Close database connection
mysqli_close($conn);
?>