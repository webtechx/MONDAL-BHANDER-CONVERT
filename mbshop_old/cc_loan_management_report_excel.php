<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
require 'vendor/autoload.php'; // Assuming PhpSpreadsheet is installed via Composer

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers
$sheet->setCellValue('A1', 'Mondal Bhander');
$sheet->setCellValue('A2', 'CC Loan Management Report');
$sheet->mergeCells('A1:F1');
$sheet->mergeCells('A2:F2');
$sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1:F2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

if (isset($_GET['from_date']) && isset($_GET['to_date']) && !empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $from_date = $_GET['from_date'];
    $to_date = $_GET['to_date'];
    $sheet->setCellValue('A3', "From: " . (new DateTime($from_date))->format('d/m/Y') . " To: " . (new DateTime($to_date))->format('d/m/Y'));
    $sheet->mergeCells('A3:F3');
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
} else {
    $from_date = null;
    $to_date = null;
    $sheet->setCellValue('A3', 'No Date Range Specified');
    $sheet->mergeCells('A3:F3');
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// Table headers
$headers = ['Tnx Date', 'Description', 'Mode', 'Debit', 'Credit', 'Status'];
$col = 'A';
$row = 5;
foreach ($headers as $header) {
    $sheet->setCellValue($col . $row, $header);
    $col++;
}
$sheet->getStyle('A5:F5')->getFont()->setBold(true);
$sheet->getStyle('A5:F5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF007BFF');
$sheet->getStyle('A5:F5')->getFont()->getColor()->setARGB('FFFFFFFF');

$total_debit_amount = $total_credit_amount = 0;
$row = 6;

// Query for cc_loan_limit (latest record within date range)
$sql_loan = "SELECT transaction_date, 
                    CONCAT(description, ' - ', FORMAT(loan_amount_issue, 2)) AS description, 
                    '' AS mode_name, 
                    CASE WHEN transaction_type = 'Debit' THEN loan_amount_issue ELSE 0 END AS debit_amount, 
                    CASE WHEN transaction_type = 'Credit' THEN loan_amount_issue ELSE 0 END AS credit_amount, 
                    NULL AS status 
             FROM cc_loan_limit";
$params_loan = [];
if ($from_date && $to_date) {
    $sql_loan .= " WHERE transaction_date >= ? AND transaction_date <= ?";
    $params_loan[] = $from_date;
    $params_loan[] = $to_date;
} else {
    $sql_loan .= " WHERE 1=0"; // No cc_loan_limit rows if no date range
}
$sql_loan .= " ORDER BY id DESC LIMIT 1";
error_log("Excel Loan Query: $sql_loan");
error_log("Excel Loan Params: " . json_encode($params_loan));

$stmt_loan = $conn->prepare($sql_loan);
if (!$stmt_loan) {
    error_log("Excel Loan Prepare failed: " . $conn->error);
    die("Excel Loan Prepare failed: " . $conn->error);
}
if ($params_loan) {
    $stmt_loan->bind_param(str_repeat('s', count($params_loan)), ...$params_loan);
}
if (!$stmt_loan->execute()) {
    error_log("Excel Loan Execute failed: " . $stmt_loan->error);
    die("Excel Loan Execute failed: " . $stmt_loan->error);
}
$query_loan = $stmt_loan->get_result();

// Display cc_loan_limit row (exclude from totals)
if ($loan_row = $query_loan->fetch_assoc()) {
    $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($loan_row['transaction_date'])));
    $sheet->setCellValue('B' . $row, $loan_row['description']);
    $sheet->setCellValue('C' . $row, $loan_row['mode_name']);
    $sheet->setCellValue('D' . $row, number_format($loan_row['debit_amount'], 2, '.', ''));
    $sheet->setCellValue('E' . $row, number_format($loan_row['credit_amount'], 2, '.', ''));
    $sheet->setCellValue('F' . $row, 'N/A');
    $sheet->getStyle('A' . $row . ':F' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE0F7FA'); // Light blue for loan issue
    $row++;
}

// Query for cc_loan_management
$sql_mgmt = "SELECT clm.transaction_date, 
                    CONCAT(COALESCE(vm.vendor_name, 'N/A'), 
                           IF(clm.cheque_no != '', CONCAT(' / Cheque No. : ', clm.cheque_no), ''), 
                           ' / ', clm.description) AS description, 
                    COALESCE(tm.mode_name, 'N/A') AS mode_name, 
                    CASE WHEN clm.transaction_type = 'Debit' THEN clm.amount ELSE 0 END AS debit_amount, 
                    CASE WHEN clm.transaction_type = 'Credit' THEN clm.amount ELSE 0 END AS credit_amount, 
                    clm.status 
             FROM cc_loan_management clm 
             LEFT JOIN vendor_master vm ON clm.vendor_id = vm.vendor_id  
             LEFT JOIN transaction_modes tm ON tm.trans_mode_id = clm.trans_mode_id";
$params_mgmt = [];
if ($from_date && $to_date) {
    $sql_mgmt .= " WHERE clm.transaction_date >= ? AND clm.transaction_date <= ?";
    $params_mgmt[] = $from_date;
    $params_mgmt[] = $to_date;
} else {
    $sql_mgmt .= " WHERE 1=0"; // No results if no date range
}
$sql_mgmt .= " ORDER BY clm.transaction_date, clm.transaction_id";
error_log("Excel Management Query: $sql_mgmt");
error_log("Excel Management Params: " . json_encode($params_mgmt));

$stmt_mgmt = $conn->prepare($sql_mgmt);
if (!$stmt_mgmt) {
    error_log("Excel Management Prepare failed: " . $conn->error);
    die("Excel Management Prepare failed: " . $conn->error);
}
if ($params_mgmt) {
    $stmt_mgmt->bind_param(str_repeat('s', count($params_mgmt)), ...$params_mgmt);
}
if (!$stmt_mgmt->execute()) {
    error_log("Excel Management Execute failed: " . $stmt_mgmt->error);
    die("Excel Management Execute failed: " . $stmt_mgmt->error);
}
$query_mgmt = $stmt_mgmt->get_result();

// Display cc_loan_management rows
if ($query_mgmt->num_rows === 0 && !$query_loan->num_rows) {
    $sheet->setCellValue('A' . $row, 'No transactions found for the selected date range.');
    $sheet->mergeCells('A' . $row . ':F' . $row);
    $row++;
} else {
    while ($prd = $query_mgmt->fetch_assoc()) {
        // Include debits in total
        if ($prd['debit_amount'] > 0 && $prd['status'] != 2) {
            $total_debit_amount += $prd['debit_amount'];
        }
        // Include credits in total
        if ($prd['credit_amount'] > 0) {
            $total_credit_amount += $prd['credit_amount'];
        }

        $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($prd['transaction_date'])));
        $sheet->setCellValue('B' . $row, $prd['description']);
        $sheet->setCellValue('C' . $row, $prd['mode_name']);
        $sheet->setCellValue('D' . $row, number_format($prd['debit_amount'], 2, '.', ''));
        $sheet->setCellValue('E' . $row, number_format($prd['credit_amount'], 2, '.', ''));
        $sheet->setCellValue('F' . $row, $prd['status'] == 1 ? 'Approved' : ($prd['status'] == 2 ? 'Returned' : 'Processing'));
        $row++;
    }
}

// Totals
$sheet->setCellValue('C' . $row, 'Total:');
$sheet->setCellValue('D' . $row, number_format($total_debit_amount, 2, '.', ''));
$sheet->setCellValue('E' . $row, number_format($total_credit_amount, 2, '.', ''));
$sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
$sheet->getStyle('A' . $row . ':F' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF007BFF');
$sheet->getStyle('A' . $row . ':F' . $row)->getFont()->getColor()->setARGB('FFFFFFFF');

// Auto-size columns
foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Output Excel file
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="CC_Loan_Management_Report.xlsx"');
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit;