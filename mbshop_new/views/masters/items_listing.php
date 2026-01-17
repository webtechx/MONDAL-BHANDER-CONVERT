<?php
$title = 'Items';
?>

<!-- ============================================================== -->
<!-- Start Main Content -->
<!-- ============================================================== -->

<div class="container-fluid">
    <div class="row">
        <div class="col-xl-12">
            
            <div class="card d-none" id="add_item_form">
                <div class="card-header">
                    <h5 class="card-title">Add Item</h5>
                </div>

                <div class="card-body">
                    <form id="item_form" action="<?= $basePath ?>/controller/masters/items/add_item.php" method="post">
                        <input type="hidden" name="item_id" id="edit_item_id">
                        <div class="row g-3">

                            <!-- Item Name -->
                            <div class="col-lg-3">
                                <label class="form-label">Item Name</label>
                                <input type="text" name="item_name" class="form-control" placeholder="Enter item name" required>
                            </div>

                            <!-- Brand -->
                            <div class="col-lg-3">
                                <label class="form-label">Brand</label>
                                <input type="text" name="brand" class="form-control" placeholder="Enter brand">
                            </div>

                            <!-- Opening Stock -->
                            <div class="col-lg-3">
                                <label class="form-label">Opening Stock</label>
                                <input type="number" step="0.01" name="opening_stock" class="form-control" placeholder="0.00">
                            </div>

                            <!-- SKU -->
                            <div class="col-lg-3">
                                <label class="form-label">SKU</label>
                                <input type="text" name="stock_keeping_unit" class="form-control" placeholder="Enter SKU">
                            </div>

                            <!-- Unit -->
                            <div class="col-lg-3">
                                <label class="form-label">Unit</label>
                                <select name="unit_id" class="form-select" required>
                                    <option value="">Select Unit</option>
                                    <?php
                                    $unitSql = "SELECT unit_id, unit_name FROM units_listing ORDER BY unit_name ASC";
                                    $unitResult = $conn->query($unitSql);
                                    if ($unitResult->num_rows > 0) {
                                        while ($unit = $unitResult->fetch_assoc()) {
                                            echo '<option value="' . $unit['unit_id'] . '">' . htmlspecialchars($unit['unit_name']) . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- MRP -->
                            <div class="col-lg-3">
                                <label class="form-label">MRP</label>
                                <input type="number" step="0.01" name="mrp" class="form-control" placeholder="0.00">
                            </div>

                            <!-- Selling Price -->
                            <div class="col-lg-3">
                                <label class="form-label">Selling Price</label>
                                <input type="number" step="0.01" name="selling_price" class="form-control" placeholder="0.00" required>
                            </div>

                            <!-- Description -->
                            <div class="col-lg-6">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="1" placeholder="Enter item description"></textarea>
                            </div>

                            <div class="col-lg-12 text-end">
                                <button type="button" id="cancel_btn" class="btn btn-secondary ms-2"> Cancel </button>
                                <button type="submit" name="add_item" id="submit_btn" class="btn btn-primary"> Add Item </button>
                                <button type="submit" name="update_item" id="update_btn" class="btn btn-success d-none"> Update Item </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ============================================================== -->

            <div class="card" id="add_item_list">
                
                <div class="card-header justify-content-end">
                    <?php if(can_access('items', 'add')): ?>
                    <button type="submit" id="add_item_btn" class="btn btn-primary"> Add Item </button>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <table data-tables="basic" class="table table-striped dt-responsive align-middle mb-0" style="width: 100%;">
                        <thead class="thead-sm text-uppercase fs-xxs">
                            <tr>
                                <th>Item Name</th>
                                <th>Brand</th>
                                <th>Op. Stock</th>
                                <th>SKU</th>
                                <th>Unit</th>
                                <th>Price (MRP / SP)</th>
                                <th style="width: 1%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT i.*, u.unit_name, 
                                    (SELECT COUNT(poi.id) FROM purchase_order_items poi WHERE poi.item_id = i.item_id) as usage_count
                                    FROM items_listing i 
                                    LEFT JOIN units_listing u ON i.unit_id = u.unit_id 
                                    ORDER BY i.item_id DESC";
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $isUsed = $row['usage_count'] > 0;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['item_name']) ?></td>
                                        <td><?= htmlspecialchars($row['brand']) ?></td>
                                        <td><?= $row['opening_stock'] + 0 ?></td>
                                        <td><?= htmlspecialchars($row['stock_keeping_unit']) ?></td>
                                        <td><?= htmlspecialchars($row['unit_name']) ?></td>
                                        <td>
                                            <span class="text-muted text-decoration-line-through me-1">₹<?= $row['mrp'] ?></span>
                                            <span class="fw-bold">₹<?= $row['selling_price'] ?></span>
                                        </td>
                                        <td class="d-flex gap-1">
                                            <button class="btn btn-sm btn-info me-2" 
                                                    data-id="<?= $row['item_id'] ?>" 
                                                    data-name="<?= htmlspecialchars($row['item_name']) ?>" 
                                                    data-brand="<?= htmlspecialchars($row['brand']) ?>" 
                                                    data-opening="<?= $row['opening_stock'] ?>"
                                                    data-sku="<?= htmlspecialchars($row['stock_keeping_unit']) ?>" 
                                                    data-unit="<?= $row['unit_id'] ?>" 
                                                    data-mrp="<?= $row['mrp'] ?>" 
                                                    data-sp="<?= $row['selling_price'] ?>" 
                                                    data-desc="<?= htmlspecialchars($row['description']) ?>" 
                                                    <?= can_access('items', 'edit') ? 'onclick="editItem(this)"' : 'disabled title="Access Denied"' ?>>
                                                <i class="ti ti-edit me-1"></i> Edit
                                            </button>

                                            <?php if ($isUsed): ?>
                                                <button class="btn btn-sm btn-danger disabled" title="Cannot delete: Item is used in Purchase Orders" disabled>
                                                    <i class="ti ti-trash me-1"></i> Delete
                                                </button>
                                            <?php else: ?>
                                                <a href="<?= can_access('items', 'delete') ? $basePath . '/controller/masters/items/delete_item.php?id=' . $row['item_id'] : 'javascript:void(0);' ?>" 
                                                   class="btn btn-sm btn-danger <?= can_access('items', 'delete') ? '' : 'disabled' ?>" 
                                                   <?= can_access('items', 'delete') ? 'onclick="return confirm(\'Are you sure you want to delete this item?\');"' : 'title="Access Denied"' ?>>
                                                    <i class="ti ti-trash me-1"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>
                        </tbody>
                        <tfoot></tfoot>
                    </table>
                </div> <!-- end card-body-->
            </div>

        </div>
    </div>
</div>

<script>
    // Cancel Button
    document.getElementById('cancel_btn').addEventListener('click', function() {
        resetForm();
        document.getElementById('add_item_form').classList.add('d-none');
        document.getElementById('add_item_list').classList.remove('d-none');
    });

    // Toggle Add Item Form
    document.getElementById('add_item_btn').addEventListener('click', function() {
        const formCard = document.getElementById('add_item_form');
        const add_item_list = document.getElementById('add_item_list');
        if (formCard.classList.contains('d-none')) {
            resetForm();
            formCard.classList.remove('d-none');
            add_item_list.classList.add('d-none');
        } else {
            formCard.classList.add('d-none');
            add_item_list.classList.remove('d-none');
        }
    }); 

    function editItem(btn) {
        const id = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name');
        const brand = btn.getAttribute('data-brand');
        const opening = btn.getAttribute('data-opening');
        const sku = btn.getAttribute('data-sku');
        const unit = btn.getAttribute('data-unit');
        const mrp = btn.getAttribute('data-mrp');
        const sp = btn.getAttribute('data-sp');
        const desc = btn.getAttribute('data-desc');

        // Show form
        const formCard = document.getElementById('add_item_form');
        const add_item_list = document.getElementById('add_item_list');

        formCard.classList.remove('d-none');
        add_item_list.classList.add('d-none');

        // Populate fields
        document.getElementById('edit_item_id').value = id;
        document.querySelector('input[name="item_name"]').value = name;
        document.querySelector('input[name="brand"]').value = brand;
        document.querySelector('input[name="opening_stock"]').value = opening;
        document.querySelector('input[name="stock_keeping_unit"]').value = sku;
        document.querySelector('select[name="unit_id"]').value = unit;
        document.querySelector('input[name="mrp"]').value = mrp;
        document.querySelector('input[name="selling_price"]').value = sp;
        document.querySelector('textarea[name="description"]').value = desc;

        // Change Form Action & Button
        const form = document.getElementById('item_form');
        form.action = '<?= $basePath ?>/controller/masters/items/update_item.php';

        document.querySelector('.card-title').innerText = 'Edit Item';
        document.getElementById('submit_btn').classList.add('d-none');
        document.getElementById('update_btn').classList.remove('d-none');
        
        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetForm() {
        document.getElementById('item_form').reset();
        document.getElementById('item_form').action = '<?= $basePath ?>/controller/masters/items/add_item.php';
        document.getElementById('edit_item_id').value = '';
        document.querySelector('.card-title').innerText = 'Add Item';
        document.getElementById('submit_btn').classList.remove('d-none');
        document.getElementById('update_btn').classList.add('d-none');
    }
</script>


