<?php
$title = 'Dashboard';

// --- Fetch Dashboard Data ---


// 1. Total Employees
$empCount = 0;
// Check if 'is_active' or similar column exists, otherwise count all
$empSql = "SELECT COUNT(*) as count FROM employees WHERE is_active = 1";
$empRes = $conn->query($empSql);
if ($empRes) $empCount = $empRes->fetch_assoc()['count'];

// 2. Total Vendors
$venCount = 0;
// key-value pair for status checked from vendors_listing.php
$venSql = "SELECT COUNT(*) as count FROM vendors_listing WHERE status = 'Active'"; 
$venRes = $conn->query($venSql);
if ($venRes) $venCount = $venRes->fetch_assoc()['count'];

// 3. Low Stock Items (Threshold < 10 for demo)
$lowStockItems = [];
$stockSql = "SELECT item_name, current_stock, unit_name FROM items_listing i LEFT JOIN units_listing u ON i.unit_id = u.unit_id WHERE current_stock <= 10 ORDER BY current_stock ASC LIMIT 5";
$stockRes = $conn->query($stockSql);
if ($stockRes) {
    while ($row = $stockRes->fetch_assoc()) $lowStockItems[] = $row;
}
$lowStockCount = count($lowStockItems); // Just for badge if needed

// 4. Pending Purchase Orders (Status: Sent but not fully Received)
$pendingPOCount = 0;
$poSql = "SELECT COUNT(*) as count FROM purchase_orders WHERE status IN ('sent', 'confirmed', 'partially_received')";
$poRes = $conn->query($poSql);
if ($poRes) $pendingPOCount = $poRes->fetch_assoc()['count'];

// 5. Recent Purchase Orders
$recentPOs = [];
// Use purchase_orders_id DESC for safer ordering if created_at is missing
$rPoSql = "SELECT po.po_number, po.order_date, po.total_amount, po.status, v.display_name 
           FROM purchase_orders po 
           LEFT JOIN vendors_listing v ON po.vendor_id = v.vendor_id 
           ORDER BY po.purchase_orders_id DESC LIMIT 5";
$rPoRes = $conn->query($rPoSql);
if ($rPoRes) {
    while ($row = $rPoRes->fetch_assoc()) $recentPOs[] = $row;
}


?>

<div class="container-fluid">

    <!-- Page Title -->
    <div class="row py-2">
        <div class="col-12">
            <span class="badge badge-default fw-normal shadow px-2 py-1 mb-2 fst-italic fs-xxs">
                <i data-lucide="layout-dashboard" class="fs-sm me-1"></i>Overview
            </span>
            <h4 class="fw-bold mb-0">Dashboard</h4>
            <p class="text-muted mb-0">Welcome back, get an overview of your store performance.</p>
        </div>
    </div>

    <!-- Stats Widgets -->
    <div class="row row-cols-xxl-4 row-cols-md-2 row-cols-1 mt-3">
        
        <!-- Employees -->
        <div class="col">
            <div class="card card-h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <p class="text-muted mb-0 text-uppercase fw-semibold fs-xs">Total Employees</p>
                            <h3 class="fw-bold mt-1 text-dark"><?= $empCount ?></h3>
                        </div>
                        <div class="avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center">
                            <i data-lucide="users" class="fs-xl"></i>
                        </div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">Active</span>
                </div>
            </div>
        </div>

        <!-- Vendors -->
        <div class="col">
            <div class="card card-h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <p class="text-muted mb-0 text-uppercase fw-semibold fs-xs">Total Vendors</p>
                            <h3 class="fw-bold mt-1 text-dark"><?= $venCount ?></h3>
                        </div>
                        <div class="avatar-sm bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center">
                            <i data-lucide="truck" class="fs-xl"></i>
                        </div>
                    </div>
                    <span class="badge bg-info-subtle text-info">Registered</span>
                </div>
            </div>
        </div>

        <!-- Pending POs -->
        <div class="col">
            <div class="card card-h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <p class="text-muted mb-0 text-uppercase fw-semibold fs-xs">Open Purchase Orders</p>
                            <h3 class="fw-bold mt-1 text-dark"><?= $pendingPOCount ?></h3>
                        </div>
                        <div class="avatar-sm bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center">
                            <i data-lucide="shopping-cart" class="fs-xl"></i>
                        </div>
                    </div>
                    <span class="badge bg-warning-subtle text-warning">Pending Delivery</span>
                </div>
            </div>
        </div>

        <!-- Items/Stock Alert -->
        <div class="col">
            <div class="card card-h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <p class="text-muted mb-0 text-uppercase fw-semibold fs-xs">Low Stock Items</p>
                            <h3 class="fw-bold mt-1 text-dark"><?= count($lowStockItems) ?></h3>
                        </div>
                        <div class="avatar-sm bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center">
                            <i data-lucide="alert-triangle" class="fs-xl"></i>
                        </div>
                    </div>
                    <span class="badge bg-danger-subtle text-danger">Re-order Recommended</span>
                </div>
            </div>
        </div>
    </div> 
    <!-- end row-->

    <div class="row mt-3">
        <!-- Recent POs -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header border-bottom border-light">
                    <h5 class="card-title mb-0">Recent Purchase Orders</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-nowrap align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>PO Number</th>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentPOs) > 0): ?>
                                    <?php foreach ($recentPOs as $po): 
                                        $statusClass = match($po['status']) {
                                            'draft' => 'secondary',
                                            'sent' => 'primary',
                                            'confirmed' => 'info',
                                            'cancelled' => 'danger',
                                            'received' => 'success',
                                            'partially_received' => 'warning',
                                            default => 'light'
                                        };
                                    ?>
                                    <tr>
                                        <td><a href="#!" class="fw-medium"><?= htmlspecialchars($po['po_number']) ?></a></td>
                                        <td><?= date('d M Y', strtotime($po['order_date'])) ?></td>
                                        <td><?= htmlspecialchars($po['display_name']) ?></td>
                                        <td><?= number_format($po['total_amount'], 2) ?></td>
                                        <td><span class="badge bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?> fs-xxs px-2 py-1 text-uppercase"><?= $po['status'] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No recent purchase orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer border-top-0 text-center">
                    <a href="<?= $basePath ?>/purchase_orders" class="text-primary fw-semibold fs-sm">View All Orders <i data-lucide="arrow-right" class="fs-xs ms-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert List -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header border-bottom border-light d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 text-danger">Low Stock Alert</h5>
                    <i data-lucide="trending-down" class="text-danger"></i>
                </div>
                <div class="card-body p-0">
                    <?php if (count($lowStockItems) > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($lowStockItems as $item): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <h6 class="mb-0 text-dark fw-semibold"><?= htmlspecialchars($item['item_name']) ?></h6>
                                    <small class="text-muted fs-xs">Current Stock</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-danger-subtle text-danger fs-sm"><?= floatval($item['current_stock']) ?> <?= htmlspecialchars($item['unit_name']) ?></span>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i data-lucide="check-circle" class="fs-48 text-success mb-2"></i>
                            <p>All items are well stocked!</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer border-top-0 text-center">
                    <a href="<?= $basePath ?>/current_stock" class="text-primary fw-semibold fs-sm">View Inventory <i data-lucide="arrow-right" class="fs-xs ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>

</div>




 


