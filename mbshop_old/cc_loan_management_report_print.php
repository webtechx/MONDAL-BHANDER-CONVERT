<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");

// Enable error logging for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Processing cc_loan_management_report_print.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CC Loan Management Report - View & Print</title>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        /* Base styles for both screen and print */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .page-container {
            position: relative;
        }

        /* Header */
        .report-header {
            text-align: center;
            border-bottom: 2px solid #007bff;
        }
        .report-header .logo {
            background-color: #f0f0f0;
            display: inline-block;
            line-height: normal;
            text-align: center;
            font-style: italic;
            color: #777;
        }
        .report-header h1 {
            margin: 0;
            color: #007bff;
        }
        .report-header h2 {
            margin: 2mm 0;
            font-weight: normal;
        }
        .report-header p {
            margin: 0;
            color: #555;
        }

        /* Table */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            border: 0.5pt solid #999;
            padding: 1mm 2mm;
        }
        .table th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            text-align: left;
        }
        .table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .table .loan-issue-row {
            background-color: #e0f7fa;
            font-weight: bold;
        }
        .table .total-row {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }

        /* Footer */
        .report-footer {
            border-top: 1px solid #ccc;
            padding-top: 1mm;
            font-size: 6pt;
            color: #777;
            text-align: center;
        }
        .report-footer .page-number::after {
            content: counter(page);
        }

        /* Screen-specific styles */
        @media screen {
            body {
                font-size: 10px;
            }
            .page-container {
                width: 90%;
                max-width: 1000px;
                margin: 20px auto;
                min-height: 500px;
            }
            .report-header {
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            .report-header .logo {
                width: 100px;
                height: 40px;
                margin-bottom: 5px;
                line-height: 40px;
            }
            .report-header h1 {
                font-size: 16px;
            }
            .report-header h2 {
                font-size: 14px;
            }
            .report-header p {
                font-size: 12px;
            }
            .table {
                margin-bottom: 20px;
            }
            .table th, .table td {
                padding: 4px 6px;
            }
            .report-footer {
                margin-top: 10px;
            }
        }

        /* Print-specific styles */
        @media print {
            @page {
                size: A4;
                margin: 15mm; /* Smaller margins */
            }
            body {
                font-size: 8pt;
            }
            .page-container {
                width: 180mm; /* A4 width (210mm) - margins (15mm + 15mm) */
                min-height: 267mm; /* A4 height (297mm) - margins (15mm + 15mm) */
                margin: 0 auto;
            }
            .report-header {
                padding-bottom: 8mm;
                margin-bottom: 8mm;
            }
            .report-header .logo {
                width: 40mm;
                height: 15mm;
                margin-bottom: 3mm;
                line-height: 15mm;
            }
            .report-header h1 {
                font-size: 12pt;
            }
            .report-header h2 {
                font-size: 10pt;
            }
            .report-header p {
                font-size: 8pt;
            }
            .table {
                margin-bottom: 8mm;
            }
            .table th, .table td {
                padding: 1mm 2mm;
            }
            .table thead {
                display: table-header-group;
            }
            .table tbody tr {
                page-break-inside: avoid;
            }
            .report-footer {
                position: fixed;
                bottom: 15mm;
                width: 180mm;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="page-container">
        <div class="report-header">
            <div class="logo">
                <img src="admin-source/images/logo.png" alt="Logo" style="width: 100%; height: auto;">
            </div>
            <h1>Mondal Bhander</h1>
            <h2>CC Loan Management Report</h2>
            <?php
            if (isset($_GET['from_date']) && isset($_GET['to_date']) && !empty($_GET['from_date']) && !empty($_GET['to_date'])) {
                $from_date = trim($_GET['from_date']);
                $to_date = trim($_GET['to_date']);
                $from_text = (new DateTime($from_date))->format('d/m/Y');
                $to_text = (new DateTime($to_date))->format('d/m/Y');
                echo "<p>From: $from_text | To: $to_text</p>";
            } else {
                echo "<p>No Date Range Specified</p>";
                $from_date = null;
                $to_date = null;
            }
            ?>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th width="15%"><b>Tnx Date</b></th>
                    <th width="35%"><b>Description</b></th>
                    <th width="15%"><b>Mode</b></th>
                    <th width="15%" class="text-right"><b>Debit</b></th>
                    <th width="15%" class="text-right"><b>Credit</b></th>
                    <th width="10%" class="text-center"><b>Status</b></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total_debit_amount = $total_credit_amount = 0;

                // Query for cc_loan_limit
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
                    $sql_loan .= " WHERE 1=0";
                }
                $sql_loan .= " ORDER BY id DESC LIMIT 1";
                error_log("Print Loan Query: $sql_loan");
                error_log("Print Loan Params: " . json_encode($params_loan));

                $stmt_loan = $conn->prepare($sql_loan);
                if (!$stmt_loan) {
                    error_log("Print Loan Prepare failed: " . $conn->error);
                    die("Print Loan Prepare failed: " . $conn->error);
                }
                if ($params_loan) {
                    $stmt_loan->bind_param(str_repeat('s', count($params_loan)), ...$params_loan);
                }
                if (!$stmt_loan->execute()) {
                    error_log("Print Loan Execute failed: " . $stmt_loan->error);
                    die("Print Loan Execute failed: " . $stmt_loan->error);
                }
                $query_loan = $stmt_loan->get_result();
                error_log("Print Loan Rows: " . $query_loan->num_rows);

                if ($loan_row = $query_loan->fetch_assoc()) {
                    error_log("Print Loan Row: " . json_encode($loan_row));
                ?>
                    <tr class="loan-issue-row">
                        <td><?= date('d/m/Y', strtotime($loan_row['transaction_date'])); ?></td>
                        <td><?= htmlspecialchars($loan_row['description']); ?></td>
                        <td class="text-center"><?= htmlspecialchars($loan_row['mode_name']); ?></td>
                        <td class="text-right"><?= number_format($loan_row['debit_amount'], 2, '.', ''); ?></td>
                        <td class="text-right"><?= number_format($loan_row['credit_amount'], 2, '.', ''); ?></td>
                        <td class="text-center">N/A</td>
                    </tr>
                <?php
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
                    $sql_mgmt .= " WHERE 1=0";
                }
                $sql_mgmt .= " ORDER BY clm.transaction_date, clm.transaction_id";
                error_log("Print Management Query: $sql_mgmt");
                error_log("Print Management Params: " . json_encode($params_mgmt));

                $stmt_mgmt = $conn->prepare($sql_mgmt);
                if (!$stmt_mgmt) {
                    error_log("Print Management Prepare failed: " . $conn->error);
                    die("Print Management Prepare failed: " . $conn->error);
                }
                if ($params_mgmt) {
                    $stmt_mgmt->bind_param(str_repeat('s', count($params_mgmt)), ...$params_mgmt);
                }
                if (!$stmt_mgmt->execute()) {
                    error_log("Print Management Execute failed: " . $stmt_mgmt->error);
                    die("Print Management Execute failed: " . $stmt_mgmt->error);
                }
                $query_mgmt = $stmt_mgmt->get_result();
                error_log("Print Management Rows: " . $query_mgmt->num_rows);

                if ($query_mgmt->num_rows === 0 && !$query_loan->num_rows) {
                    echo '<tr><td colspan="6" class="text-center">No transactions found for the selected date range.</td></tr>';
                } else {
                    $row_count = 0;
                    while ($prd = $query_mgmt->fetch_assoc()) {
                        $row_count++;
                        error_log("Print Management Row $row_count: " . json_encode($prd));
                        if ($prd['debit_amount'] > 0 && $prd['status'] != 2) {
                            $total_debit_amount += $prd['debit_amount'];
                        }
                        if ($prd['credit_amount'] > 0) {
                            $total_credit_amount += $prd['credit_amount'];
                        }
                ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($prd['transaction_date'])); ?></td>
                            <td><?= htmlspecialchars($prd['description']); ?></td>
                            <td class="text-center"><?= htmlspecialchars($prd['mode_name']); ?></td>
                            <td class="text-right"><?= number_format($prd['debit_amount'], 2, '.', ''); ?></td>
                            <td class="text-right"><?= number_format($prd['credit_amount'], 2, '.', ''); ?></td>
                            <td class="text-center">
                                <?php
                                if ($prd['status'] == 1) {
                                    echo 'Approved';
                                } elseif ($prd['status'] == 2) {
                                    echo 'Returned';
                                } else {
                                    echo 'Processing';
                                }
                                ?>
                            </td>
                        </tr>
                <?php
                    }
                }
                error_log("Final Total Debit: $total_debit_amount");
                error_log("Final Total Credit: $total_credit_amount");
                ?>
                <tr>
                    <td colspan="3"><b> Total:</b></td>
                    <td class="text-right"><b> <?= number_format($total_debit_amount, 2, '.', ''); ?></b></td>
                    <td class="text-right"><b> <?= number_format($total_credit_amount, 2, '.', ''); ?></b></td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <div class="report-footer">
            <p>Printed on: <?= date('d/m/Y H:i:s'); ?> | Page <span class="page-number"></span></p>
        </div>
    </div>
</body>
</html>