<?php
require_once("./db/conn.php");

// Start session for preview mode
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$report_id = $_GET['report_id'] ?? '';

// ------------------- SAVED REPORT (from database) -------------------
if (is_numeric($report_id) && $report_id > 0) {
    $report_id = (int)$report_id;

    // Get header + totals (use prepared for safety)
    $header_sql = "SELECT from_date, to_date, total_quantity, total_amount 
                   FROM stock_report 
                   WHERE report_id = ?";
    $hs = mysqli_prepare($conn, $header_sql);
    mysqli_stmt_bind_param($hs, "i", $report_id);
    mysqli_stmt_execute($hs);
    $header_res = mysqli_stmt_get_result($hs);
    $header = mysqli_fetch_assoc($header_res);
    mysqli_stmt_close($hs);

    if (!$header) {
        die("Report not found.");
    }

    $from_date = $header['from_date'];
    $to_date   = $header['to_date'];
    $total_qty = $header['total_quantity'];
    $total_amt = $header['total_amount'];

    // ✅ FIXED: Join WITH unit_master to get unit_name using unit_id
    $details_sql = "
        SELECT 
            p.product_name,
            d.rate,
            d.quantity,
            u.unit_name,
            d.amount
        FROM stock_report_details d
        JOIN product_master p ON d.product_id = p.product_id
        LEFT JOIN unit_master u ON u.unit_id = d.unit_id
        WHERE d.report_id = ?
        ORDER BY d.detail_id
    ";
    $ds = mysqli_prepare($conn, $details_sql);
    mysqli_stmt_bind_param($ds, "i", $report_id);
    mysqli_stmt_execute($ds);
    $details_result = mysqli_stmt_get_result($ds);
    // will be treated as mysqli_result (NOT array) below
    $is_preview = false;
    $report_title = "STOCK REPORT - " . date('F Y', strtotime($from_date));

// ------------------- PREVIEW MODE (from session) -------------------
} else {
    if (!isset($_SESSION['preview_report'])) {
        die("No preview data found. Please generate the report first.");
    }

    $data = $_SESSION['preview_report'];
    $month = $data['month'] ?? date('Y-m');

    $from_date = date('Y-m-01', strtotime($month));
    $to_date   = date('Y-m-t', strtotime($month));
    $total_qty = $data['total_qty'];
    $total_amt = $data['total_amount'];

    // Build array compatible with DB result loop
    $details_array = [];
    foreach ($data['details'] as $item) {
        $details_array[] = (object)[
            'product_name' => $item['product'],
            'rate'         => $item['rate'],
            'quantity'     => $item['quantity'],
            'unit_name'    => $item['unit_name'],
            'amount'       => $item['amount']
        ];
    }
    $details_result = $details_array;

    $is_preview = true;
    $report_title = "STOCK REPORT PREVIEW - " . date('F Y', strtotime($from_date));
}

// ======================= EXCEL GENERATION =======================
require_once 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Header
$sheet->setCellValue('A1', "MONDAL BHANDER");
$sheet->mergeCells('A1:F1');
$sheet->getStyle('A1')->getFont()->setSize(20)->setBold(true)->getColor()->setARGB('FF2ECC71');
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', $report_title);
$sheet->mergeCells('A2:F2');
$sheet->getStyle('A2')->getFont()->setSize(16)->setBold(true);
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A3', "Period: " . date('d M Y', strtotime($from_date)) . " to " . date('d M Y', strtotime($to_date)));
$sheet->mergeCells('A3:F3');
$sheet->getStyle('A3')->getFont()->setSize(12)->setItalic(true);
$sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Table headers
$headers = ['SL', 'Product Name', 'Rate (₹)', 'Quantity', 'Unit', 'Amount (₹)'];
$sheet->fromArray($headers, null, 'A5');
$sheet->getStyle('A5:F5')->getFont()->setBold(true);
$sheet->getStyle('A5:F5')->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setARGB('FFE3F2FD');
$sheet->getStyle('A5:F5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A5:F5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

// Data rows
$row = 6;
$sl = 1;

if (is_array($details_result)) {
    // Preview mode
    foreach ($details_result as $d) {
        $sheet->setCellValue("A$row", $sl++);
        $sheet->setCellValue("B$row", $d->product_name);
        $sheet->setCellValue("C$row", number_format((float)$d->rate, 2, '.', ''));
        $sheet->setCellValue("D$row", $d->quantity);
        $sheet->setCellValue("E$row", $d->unit_name);
        $sheet->setCellValue("F$row", number_format((float)$d->amount, 2, '.', ''));
        $sheet->getStyle("C$row:F$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;
    }
} else {
    // Database mode (mysqli_result)
    while ($d = mysqli_fetch_object($details_result)) {
        $sheet->setCellValue("A$row", $sl++);
        $sheet->setCellValue("B$row", $d->product_name);
        $sheet->setCellValue("C$row", number_format((float)$d->rate, 2, '.', ''));
        $sheet->setCellValue("D$row", $d->quantity);
        $sheet->setCellValue("E$row", $d->unit_name ?: '');
        $sheet->setCellValue("F$row", number_format((float)$d->amount, 2, '.', ''));
        $sheet->getStyle("C$row:F$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;
    }
}

// Total row
$last_row = $row;
$sheet->setCellValue("A$last_row", "TOTAL");
$sheet->mergeCells("A$last_row:C$last_row");
$sheet->setCellValue("D$last_row", $total_qty);
$sheet->setCellValue("F$last_row", number_format((float)$total_amt, 2, '.', ''));

$sheet->getStyle("A$last_row:F$last_row")->getFont()->setBold(true)->setSize(13);
$sheet->getStyle("A$last_row:F$last_row")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setARGB('FFFFCBC0'); // light orange
$sheet->getStyle("D$last_row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("F$last_row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

// Borders
$sheet->getStyle("A5:F$last_row")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
$sheet->getStyle("A5:F$last_row")->getBorders()->getInside()->setBorderStyle(Border::BORDER_THIN);

// Auto-size columns
foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Footer
$sheet->setCellValue("A" . ($last_row + 2), "Generated on: " . date('d M Y, h:i A'));
$sheet->mergeCells("A" . ($last_row + 2) . ":F" . ($last_row + 2));

// Filename
$filename = $is_preview 
    ? "Stock_Report_Preview_" . date('M_Y', strtotime($from_date)) . ".xlsx"
    : "Stock_Report_" . date('M_Y', strtotime($from_date)) . ".xlsx";

// Download
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit;
