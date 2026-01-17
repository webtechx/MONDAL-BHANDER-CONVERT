<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
// Get selected month from POST or GET (for persistence)
$selected_month = $_POST['month'] ?? ($_GET['month'] ?? '');  // Empty = show all
$filter_month = $selected_month;

// For filtering: we use this format for comparison
$filter_month = $selected_month;  // already in YYYY-MM format

$success_message = $error_message = '';
if (isset($_GET['msg'])) {
    $success_message = urldecode($_GET['msg']);
}
// DELETE REPORT
if (isset($_POST['delete_report'])) {
    $report_id = (int)$_POST['report_id'];
    
    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "DELETE FROM stock_report_details WHERE report_id = $report_id");
        mysqli_query($conn, "DELETE FROM stock_report WHERE report_id = $report_id");
        mysqli_commit($conn);
        $success_message = "Report deleted successfully!";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_message = "Delete failed!";
    }
}

// EXCEL DOWNLOAD - ALL REPORTS (filtered or all)
if (isset($_POST['download_all_excel'])) {
    require_once 'vendor/autoload.php';

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle("Stock Report History");

    // Header
    $sheet->setCellValue('A1', 'MONDAL BHANDER');
    $sheet->mergeCells('A1:E1');
    $sheet->getStyle('A1')->getFont()->setSize(20)->setBold(true)->getColor()->setARGB('FF27AE60');
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $sheet->setCellValue('A2', 'STOCK REPORT HISTORY');
    $sheet->mergeCells('A2:E2');
    $sheet->getStyle('A2')->getFont()->setSize(16)->setBold(true);
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $title = $filter_month ? "Month: " . date('F Y', strtotime($filter_month . '-01')) : "All Time Reports";
    $sheet->setCellValue('A3', $title);
    $sheet->mergeCells('A3:E3');
    $sheet->getStyle('A3')->getFont()->setSize(12)->setItalic(true);
    $sheet->getStyle('A3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    // Headers
    $headers = ['Generate Date', 'Period', 'Stock Month', 'Total Quantity', 'Total Amount (₹)'];
    $sheet->fromArray($headers, null, 'A5');
    $sheet->getStyle('A5:E5')->getFont()->setBold(true)->setSize(11);
    $sheet->getStyle('A5:E5')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFE8F5E8');
    $sheet->getStyle('A5:E5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    // Query
    $sql = "SELECT report_date, from_date, to_date, total_quantity, total_amount FROM stock_report";
    if ($filter_month !== '') {
        $safe = mysqli_real_escape_string($conn, $filter_month);
        $sql .= " WHERE DATE_FORMAT(from_date, '%Y-%m') = '$safe'";
    }
    $sql .= " ORDER BY from_date DESC, report_date DESC";

    $result = mysqli_query($conn, $sql);
    $row = 6;
    $grand_qty = 0;
    $grand_amt = 0.0;

    while ($r = mysqli_fetch_assoc($result)) {
        $sheet->setCellValue("A$row", date('d-m-Y', strtotime($r['report_date'])));
        $sheet->setCellValue("B$row", date('d/m/Y', strtotime($r['from_date'])) . ' – ' . date('d/m/Y', strtotime($r['to_date'])));
        $sheet->setCellValue("C$row", date('F Y', strtotime($r['from_date'])));
        $sheet->setCellValue("D$row", $r['total_quantity']);
        $sheet->setCellValue("E$row", number_format($r['total_amount'], 2));

        if ($row % 2 == 0) {
            $sheet->getStyle("A$row:E$row")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFFBF8');
        }
        $sheet->getStyle("D$row:E$row")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        $grand_qty += $r['total_quantity'];
        $grand_amt += $r['total_amount'];
        $row++;
    }

    // Grand Total
    if ($grand_qty > 0 || $grand_amt > 0) {
        $sheet->setCellValue("A$row", "GRAND TOTAL");
        $sheet->mergeCells("A$row:C$row");
        $sheet->setCellValue("D$row", $grand_qty);
        $sheet->setCellValue("E$row", number_format($grand_amt, 2));
        $sheet->getStyle("A$row:E$row")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("A$row:E$row")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF27AE60');
        $sheet->getStyle("A$row:E$row")->getFont()->getColor()->setARGB('FFFFFFFF');
        $row++;
    }

    $sheet->setCellValue("A$row", "Generated on: " . date('d M Y, h:i A'));
    $sheet->mergeCells("A$row:E$row");

    foreach (range('A', 'E') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $filename = $filter_month 
        ? "Stock_Report_History_" . date('M_Y', strtotime($filter_month . '-01')) . ".xlsx"
        : "Stock_Report_History_All_Time.xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Report History</title>
    <link rel="icon" type="image/png" href="dashboard-source/assets/img/favicon.png"/>
    <link href="dashboard-source/assets/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/vendors/themify-icons/css/themify-icons.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/main.min.css" rel="stylesheet" />
    <link href="dashboard-source/assets/css/dashboard.css" rel="stylesheet" />
    <style>
        .table-responsive { overflow-x: auto; margin-top: 20px; }
        .btn { margin: 2px; }
    </style>
</head>
<body class="fixed-navbar">
    <div class="page-wrapper">
        <header class="header">
            <div class="page-brand">
                <a class="link" href="index.html"><span class="brand">Mondal Bhander</span><span class="brand-mini">M</span></a>
            </div>
            <div class="flexbox flex-1">
                <ul class="nav navbar-toolbar">
                    <li><a class="nav-link sidebar-toggler js-sidebar-toggler"><i class="ti-menu"></i></a></li>
                    <li class="header-name"><h5><b>Stock Report History</b></h5></li>
                </ul>
                <ul class="nav navbar-toolbar">
                    <li class="dropdown dropdown-user">
                        <a class="nav-link dropdown-toggle link" data-toggle="dropdown">
                            <img src="dashboard-source/assets/img/admin-avatar.png" /><span>Admin</span><i class="fa fa-angle-down m-l-5"></i>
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
                    <div class="col-md-12">
                        <div class="ibox">
                            <div class="ibox-body">

                                <!-- Messages -->
                                <?php if (!empty($success_message)): ?>
                                    <div class="alert alert-success alert-dismissible fade show">
                                        <strong><?=htmlspecialchars($success_message)?></strong>
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($error_message)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show">
                                        <strong><?=htmlspecialchars($error_message)?></strong>
                                        <button type="button" class="close" data-dismiss="alert">×</button>
                                    </div>
                                <?php endif; ?>

                                <!-- Search Form -->
                                <form method="post" class="row mb-4 align-items-end">
                                    <div class="col-sm-3">
                                        <label><strong>Filter by Stock Month:</strong></label>
                                        <input type="month" name="month" value="<?php if(isset($_POST['month'])) echo htmlspecialchars($_POST['month']); ?>" class="form-control"  >
                                    </div>
                                    <div class="col-sm-3">
                                        <button type="submit" class="btn btn-primary btn-block">Search Reports</button>
                                    </div>
                                    <div class="col-sm-6 text-right">
                                        <button type="submit" name="download_all_excel" class="btn btn-success">
                                            <i class="fa fa-file-excel-o"></i> Download Filtered List as Excel
                                        </button>
                                    </div>
                                </form>

                                <!-- Reports Table -->
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Generate Date</th>
                                                <th>Period</th>
                                                <th>Stock Month</th>
                                                <th class="text-center">Total Qty</th>
                                                <th class="text-right">Total Amount</th>
                                                <th width="180">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Main query - filter by from_date month
                                            $sql = "SELECT report_id, report_date, from_date, to_date, total_quantity, total_amount FROM stock_report";
                                        if ($filter_month !== '') {
                                            $safe = mysqli_real_escape_string($conn, $filter_month);
                                            $sql .= " WHERE DATE_FORMAT(from_date, '%Y-%m') = '$safe'";
                                        }
                                        $sql .= " ORDER BY from_date DESC, report_date DESC";

                                        $result = mysqli_query($conn, $sql);

                                            $result = mysqli_query($conn, $sql);

                                            if (mysqli_num_rows($result) == 0): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-4">No stock reports found for <strong><?=date('F Y', strtotime($filter_month . '-01'))?></strong></td></tr>
                                            <?php else: while ($row = mysqli_fetch_assoc($result)): ?>
                                                <tr>
                                                    <td><?=date('d-m-Y', strtotime($row['report_date']))?></td>
                                                    <td><?=date('d/m/Y', strtotime($row['from_date']))?> - <?=date('d/m/Y', strtotime($row['to_date']))?></td>
                                                    <td><strong><?=date('F Y', strtotime($row['from_date']))?></strong></td>
                                                    <td class="text-center"><?=number_format($row['total_quantity'])?></td>
                                                    <td class="text-right">₹<?=number_format($row['total_amount'], 2)?></td>
                                                    <td>
                                                        <a href="print_stock_management_report.php?report_id=<?=$row['report_id']?>" 
                                                           class="btn btn-warning btn-sm" target="_blank" title="Print">
                                                            <i class="fa fa-print"></i>
                                                        </a>
                                                        <a href="export_stock_report_excel.php?report_id=<?=$row['report_id']?>" 
                                                           class="btn btn-success btn-sm" title="Download Excel">
                                                            <i class="fa fa-file-excel-o"></i>
                                                        </a>
                                                        <a href="edit_stock_report.php?id=<?=$row['report_id']?>" class="btn btn-primary btn-sm" title="Edit">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete this report permanently?');">
                                                            <input type="hidden" name="report_id" value="<?=$row['report_id']?>">
                                                            <button type="submit" name="delete_report" class="btn btn-danger btn-sm" title="Delete">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endwhile; endif; ?>
                                        </tbody>
                                    </table>
                                </div>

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
</body>
</html>
<?php mysqli_close($conn); ?>