<?php
$title = 'Current Stock';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Current Stock Inventory</h5>
                    <form method="GET" class="d-flex align-items-center">
                        <div class="input-group input-group-sm" style="min-width: 250px;">
                            <input type="text" name="search" class="form-control" placeholder="Search Item, Brand, SKU..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                            <button class="btn btn-primary" type="submit"><i class="ti ti-search"></i></button>
                            <?php if(isset($_GET['search']) && !empty($_GET['search'])): ?>
                                <a href="<?= $basePath ?>/current_stock" class="btn btn-outline-danger" title="Clear Search"><i class="ti ti-x"></i></a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase fs-xxs">
                                <tr>
                                    <th>Item Name</th>
                                    <th>Brand</th>
                                    <th>SKU</th>
                                    <th class="text-center">Current Stock</th>
                                    <th class="text-center">Unit</th>
                                    <th>Last Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                                
                                $sql = "SELECT i.item_name, i.brand, i.stock_keeping_unit, i.current_stock, i.update_at, u.unit_name 
                                        FROM items_listing i 
                                        LEFT JOIN units_listing u ON i.unit_id = u.unit_id 
                                        WHERE 1=1";
                                
                                if(!empty($search)) {
                                    $s = $conn->real_escape_string($search);
                                    $sql .= " AND (i.item_name LIKE '%$s%' OR i.brand LIKE '%$s%' OR i.stock_keeping_unit LIKE '%$s%')";
                                }
                                
                                $sql .= " ORDER BY i.item_name ASC";
                                
                                $result = $conn->query($sql);
                                
                                if ($result && $result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        $stock = floatval($row['current_stock']);
                                        $badgeClass = $stock > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($row['item_name']) ?></div>
                                            </td>
                                            <td><?= htmlspecialchars($row['brand'] ?: '-') ?></td>
                                            <td><code class="text-dark"><?= htmlspecialchars($row['stock_keeping_unit'] ?: '-') ?></code></td>
                                            <td class="text-center">
                                                <span class="badge <?= $badgeClass ?> fs-6 border min-w-50">
                                                    <?= $stock + 0 ?>
                                                </span>
                                            </td>
                                            <td class="text-center text-dark small"><?= htmlspecialchars($row['unit_name']) ?></td>
                                            <td class="small text-dark"><?= $row['update_at'] ? date('d M Y', strtotime($row['update_at'])) : '-' ?></td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    echo '<tr><td colspan="6" class="text-center py-4 text-muted">No stock records found.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
