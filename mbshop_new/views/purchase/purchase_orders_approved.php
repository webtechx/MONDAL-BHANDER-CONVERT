<?php
$title = 'Purchase Orders Approved';
?>
 

<div class="container-fluid">
    <style>
        .select2-results__option--highlighted .vendor-text-primary { color: white !important; }
        .select2-results__option--highlighted .vendor-text-secondary { color: #e9ecef !important; }
        .select2-results__option--highlighted .status-badge { background-color: rgba(255,255,255,0.2) !important; color: white !important; }
        
        /* Read-only specific styles */
        .form-control:disabled, .form-control[readonly] {
            background-color: #f8f9fa;
            opacity: 1;
        }
    </style>
    <div class="row">
        <div class="col-xl-12">
            
            <!-- View Purchase Order Form (Read Only) -->
            <div class="card d-none" id="add_po_form">
                <div class="card-header">
                    <h5 class="card-title">View Purchase Order</h5>
                </div>

                <div class="card-body">
                    <form id="po_form">
                        <input type="hidden" name="purchase_orders_id" id="edit_po_id">
                        
                        <!-- Header Details -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Vendor</label>
                               <select name="vendor_id" id="vendor_id" class="form-select" disabled></select>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-2">
                                <label class="form-label">PO Number</label>
                                <input type="text" name="po_number" class="form-control" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Reference #</label>
                                <input type="text" name="reference_no" class="form-control" readonly>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Order Date</label>
                                <input type="date" name="order_date" class="form-control" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Expected Delivery Date</label>
                                <input type="date" name="delivery_date" class="form-control" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Payment Terms</label>
                                <select name="payment_terms" class="form-select" disabled>
                                    <option value="Due on Receipt">Due on Receipt</option>
                                    <option value="Net 15">Net 15</option>
                                    <option value="Net 30">Net 30</option>
                                    <option value="Net 45">Net 45</option>
                                    <option value="Net 60">Net 60</option>
                                </select>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-sm align-middle" id="items_table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50%">Item Details</th>
                                        <th style="width: 10%; text-align:center;">Unit</th>
                                        <th style="width: 5%; text-align:center;">Quantity</th>
                                        <th style="width: 10%; text-align:right;">Rate</th>
                                        <th style="width: 10%; text-align:right;">Discount</th>
                                        <th style="width: 10%; text-align:right;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="items_body">
                                    <!-- Rows added via JS -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer Totals & Notes -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="3" readonly></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Terms & Conditions</label>
                                    <textarea name="terms_conditions" class="form-control" rows="3" readonly></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                    <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Sub Total</span>
                                            <span class="fw-bold" id="sub_total_display">0.00</span>
                                            <input type="hidden" name="sub_total" id="sub_total">
                                        </div>
                                        
                                        <!-- Discount Row -->
                                        <div class="row mb-2 align-items-center">
                                            <div class="col-8">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text" style="width: 80px;">Discount</span>
                                                    <input type="number" name="discount_value" id="discount_value" class="form-control" value="0" readonly>
                                                    <select name="discount_type" id="discount_type" class="form-select text-center" disabled style="max-width: 60px; background-image: none; padding-right: 0.5rem;">
                                                        <option value="amount">₹</option>
                                                        <option value="percentage">%</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-4 text-end">
                                                <span id="discount_amt_display">0.00</span>
                                            </div>
                                        </div>

                                        <!-- GST Row -->
                                        <div class="row mb-2 align-items-center">
                                            <div class="col-8">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text" style="width: 80px;">GST</span>
                                                    <select name="gst_type" id="gst_type" class="form-select" disabled>
                                                        <option value="">None</option>
                                                        <option value="IGST">IGST</option>
                                                        <option value="CGST_SGST">CGST/SGST</option>
                                                    </select>
                                                    <input type="number" name="gst_rate" id="gst_rate" class="form-control" placeholder="%" value="0" readonly style="max-width: 70px;">
                                                </div>
                                            </div>
                                            <div class="col-4 text-end">
                                                <div id="gst_display_block">
                                                    <span class="d-none" id="igst_row">IGST: <span id="igst_display">0.00</span><br></span>
                                                    <span class="d-none" id="cgst_row">CGST: <span id="cgst_display">0.00</span><br></span>
                                                    <span class="d-none" id="sgst_row">SGST: <span id="sgst_display">0.00</span></span>
                                                </div>
                                                <input type="hidden" name="igst_amount" id="igst_amount" value="0">
                                                <input type="hidden" name="cgst_amount" id="cgst_amount" value="0">
                                                <input type="hidden" name="sgst_amount" id="sgst_amount" value="0">
                                            </div>
                                        </div>

                                        <!-- Adjustment Row -->
                                        <div class="row mb-2 align-items-center">
                                            <div class="col-8">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text" style="width: 80px;">Adjustment</span>
                                                    <input type="number" name="adjustment" id="adjustment" class="form-control" value="0" readonly>
                                                </div>
                                            </div>
                                            <div class="col-4 text-end">
                                                <span id="adjustment_display">0.00</span>
                                            </div>
                                        </div>
                                        
                                        <hr>
                                        <div class="d-flex justify-content-between fs-lg text-primary">
                                            <strong>Total</strong>
                                            <strong id="total_amount_display">0.00</strong>
                                            <input type="hidden" name="total_amount" id="total_amount">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 text-end">
                            <!-- Back/Close Button Only -->
                            <button type="button" id="back_btn" class="btn btn-secondary me-2">Back</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- List View -->
            <div class="card" id="po_list_card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Approved Purchase Orders</h5>
                    <div>
                         <form method="GET" class="d-inline-block me-2">
                            <div class="input-group input-group-sm">
                                <input type="text" name="q" class="form-control" placeholder="Search PO Number" value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
                                <button class="btn btn-outline-secondary" type="submit"><i class="ti ti-search"></i></button>
                                <?php if(isset($_GET['q'])): ?>
                                    <a href="<?= $basePath ?>/purchase_orders_approved" class="btn btn-outline-danger"><i class="ti ti-x"></i></a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-hover table-striped dt-responsive align-middle mb-0" style="width: 100%;">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>PO Number</th>
                                <th>Vendor</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Expected Delivery</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $search = isset($_GET['q']) ? $conn->real_escape_string($_GET['q']) : '';
                            $sql = "SELECT po.*, v.display_name FROM purchase_orders po 
                                    LEFT JOIN vendors_listing v ON po.vendor_id = v.vendor_id 
                                    WHERE po.status = 'confirmed'";

                            if(!empty($search)){
                                $sql .= " AND po.po_number LIKE '%$search%'";
                            }
                            
                            $sql .= " ORDER BY po.purchase_orders_id DESC";
                            $result = $conn->query($sql);
                            if($result && $result->num_rows > 0){
                                while($row = $result->fetch_assoc()){
                                    $statusClr = 'success';
                                    ?>
                                    <tr>
                                        <td><?= date('d M Y', strtotime($row['order_date'])) ?></td>
                                        <td><a href="#" class="fw-bold text-dark"><?= htmlspecialchars($row['po_number']) ?></a></td>
                                        <td><?= htmlspecialchars($row['display_name']) ?></td>
                                        <td><span class="badge bg-<?= $statusClr ?> text-uppercase"><?= $row['status'] ?></span></td>
                                        <td><?= number_format($row['total_amount'], 2) ?></td>
                                        <td><?= $row['delivery_date'] ? date('d M Y', strtotime($row['delivery_date'])) : '-' ?></td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">Action</button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" 
                                                           href="javascript:void(0)" 
                                                           onclick="viewPO(<?= $row['purchase_orders_id'] ?>)">
                                                            <i class="ti ti-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo '<tr><td colspan="7" class="text-center py-4 text-muted"><i class="ti ti-folder-off fs-xxl mb-2 d-block"></i> No data found</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- DATA STORE FOR ITEMS (to use in JS) -->
<?php
// Pre-fetch items to populate JS options
$itemOptions = "";
$iSql = "SELECT item_id, item_name, selling_price, u.unit_name 
         FROM items_listing i 
         LEFT JOIN units_listing u ON i.unit_id = u.unit_id"; 
$iRes = $conn->query($iSql);
$itemsData = [];
if($iRes){
    while($item = $iRes->fetch_assoc()){
        $itemsData[] = $item;
    }
}
?>
<?php ob_start(); ?>
<script>
/* ================================
   GLOBAL DATA
================================ */
const itemsList = <?= json_encode($itemsData) ?>;

/* ================================
   VIEW TOGGLE
================================ */
function toggleView(showForm){
    if(showForm){
        document.getElementById('add_po_form').classList.remove('d-none');
        document.getElementById('po_list_card').classList.add('d-none');
    } else {
        document.getElementById('add_po_form').classList.add('d-none');
        document.getElementById('po_list_card').classList.remove('d-none');
    }
}

/* ================================
   DOCUMENT READY
================================ */
$(document).ready(function () {
    $('.item-select').select2({
        width: '100%',
        dropdownParent: $('#add_po_form'),
        disabled: true // Disable by default
    });
});

/* ================================
   BUTTON EVENTS
================================ */
document.addEventListener('DOMContentLoaded', function() {
    const backBtn = document.getElementById('back_btn');
    if(backBtn) {
        backBtn.addEventListener('click', () => {
            toggleView(false);
            resetForm();
        });
    }
});


/* ================================
   ITEMS LOGIC (Read Only Version)
================================ */
function addItemRow(data = null){
    // In read-only mode, we only add rows for existing data
    if(!data) return; 

    const tbody = document.getElementById('items_body');
    const index = tbody.children.length;
    const row = document.createElement('tr');

    let options = '<option value="">Select Item</option>';
    // Only show the selected item to avoid large DOM
    // itemsList.forEach(item => { ... }); -> Not needed for read-only if we just show text or single option
    // For consistency with edit mode structure, we'll just add the single selected option
    
    let selectedItem = itemsList.find(i => i.item_id == data.item_id);
    let itemName = selectedItem ? selectedItem.item_name : 'Unknown Item';
    let unitName = selectedItem ? (selectedItem.unit_name || '') : '';
    
    options += `<option value="${data.item_id}" selected>${itemName}</option>`;

    row.innerHTML = `
        <td>
            <select name="items[${index}][item_id]" class="form-select form-select-sm item-select" disabled>
                ${options}
            </select>
        </td>
        <td>
            <input type="text" class="form-control form-control-sm unit-display text-center" readonly value="${unitName}">
        </td>
        <td>
            <input type="number" name="items[${index}][quantity]" class="form-control form-control-sm qty-input text-center" value="${data.quantity}" readonly>
        </td>
        <td>
            <input type="number" name="items[${index}][rate]" class="form-control form-control-sm rate-input text-end" value="${data.rate}" readonly>
        </td>
        <td>
            <div class="input-group input-group-sm">
                 <input type="number" name="items[${index}][discount]" class="form-control discount-input text-end" value="${data.discount}" readonly>
                 <select name="items[${index}][discount_type]" class="form-select text-center p-0 discount-type-select" disabled style="max-width: 50px; background-image: none;">
                    <option value="amount" ${data.discount_type === 'amount' ? 'selected' : ''}>₹</option>
                    <option value="percentage" ${data.discount_type === 'percentage' ? 'selected' : ''}>%</option>
                 </select>
            </div>
        </td>
        <td>
            <input type="text" readonly class="form-control-plaintext form-control-sm amount-display text-end" value="${data.amount}">
        </td>
    `;

    tbody.appendChild(row);
    
    // Just minimal init for appearance, no events needed
    $(row.querySelector('.item-select')).select2({
        width: '100%',
        dropdownParent: $('#add_po_form'),
        disabled: true
    });
}

function calculateTotal(){
    // Read values directly since inputs are readonly/disabled
    // Note: In strict read-only mode, we can trust the database values, 
    // but calculating verifies the display.
    
    let subTotal = 0;
    // We can just rely on the existing values populated from DB
    // But re-summing ensures consistency with the row logic if we had it.
    // For now, let's just ensure the fields are populated by the viewPO function.
    
    // Actually, viewPO populates the fields, but we might want to run this to update the span texts
    // based on the hidden inputs if needed.
    
    const subTotalInput = parseFloat(document.getElementById('sub_total').value) || 0;
    document.getElementById('sub_total_display').innerText = subTotalInput.toFixed(2);
    
    const discountType = document.getElementById('discount_type').value;
    const discountVal = parseFloat(document.getElementById('discount_value').value) || 0;
    let discountAmt = discountType === 'percentage' ? subTotalInput * (discountVal / 100) : discountVal;
    document.getElementById('discount_amt_display').innerText = discountAmt.toFixed(2);
    
    let taxableAmount = subTotalInput - discountAmt;
    if(taxableAmount < 0) taxableAmount = 0;
    
    const gstType = document.getElementById('gst_type').value;
    const gstRate = parseFloat(document.getElementById('gst_rate').value) || 0;
    
    document.getElementById('igst_row').classList.add('d-none');
    document.getElementById('cgst_row').classList.add('d-none');
    document.getElementById('sgst_row').classList.add('d-none');

    let igst=0, cgst=0, sgst=0;
    if(gstType === 'IGST'){
         igst = taxableAmount * (gstRate / 100);
         document.getElementById('igst_display').innerText = igst.toFixed(2);
         document.getElementById('igst_row').classList.remove('d-none');
    } else if (gstType === 'CGST_SGST'){
         let taxAmt = taxableAmount * (gstRate / 100);
         cgst = taxAmt / 2;
         sgst = taxAmt / 2;
         document.getElementById('cgst_display').innerText = cgst.toFixed(2);
         document.getElementById('sgst_display').innerText = sgst.toFixed(2);
         document.getElementById('cgst_row').classList.remove('d-none');
         document.getElementById('sgst_row').classList.remove('d-none');
    }
    
    const adjustment = parseFloat(document.getElementById('adjustment').value) || 0;
    const total = taxableAmount + igst + cgst + sgst + adjustment;
    
    document.getElementById('total_amount_display').innerText = total.toFixed(2);
    document.getElementById('adjustment_display').innerText = adjustment.toFixed(2);
}

/* ================================
   VIEW PO Logic
================================ */
function viewPO(id) {
    resetForm();
    toggleView(true);
    
    document.querySelector('.card-title').innerText = 'View Approved Purchase Order #' + id;

    // Fetch Data
    $.ajax({
        url: '<?= $basePath ?>/controller/purchase/get_purchase_order_details.php',
        data: { id: id },
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if(response.error){
                alert(response.error);
                toggleView(false);
                return;
            }

            const po = response.po;
            const items = response.items;

            // Populate Header
            $('input[name="po_number"]').val(po.po_number);
            $('input[name="reference_no"]').val(po.reference_no);
            $('input[name="order_date"]').val(po.order_date);
            $('input[name="delivery_date"]').val(po.delivery_date);
            $('select[name="payment_terms"]').val(po.payment_terms);
            $('select[name="discount_type"]').val(po.discount_type);
            $('input[name="discount_value"]').val(po.discount_value);
            $('input[name="adjustment"]').val(po.adjustment);
            $('textarea[name="notes"]').val(po.notes);
            $('textarea[name="terms_conditions"]').val(po.terms_conditions);

            // GST Population
            $('select[name="gst_type"]').val(po.gst_type || '');
            $('input[name="gst_rate"]').val(po.gst_rate || 0);
            
            // Populate Vendor Select2 (Display One)
            const $vendor = $('#vendor_id');
            $vendor.empty(); // Clear existing
            var vendorOption = new Option(po.vendor_name, po.vendor_id, true, true);
            $vendor.append(vendorOption).trigger('change');

            // Populate Items
            const tbody = document.getElementById('items_body');
            tbody.innerHTML = '';
            
            let subTotal = 0;
            if(items.length > 0){
                items.forEach(item => {
                    addItemRow(item);
                    subTotal += parseFloat(item.amount) || 0;
                });
            }
            
            // Set Hidden Subtotal for Calculation
            document.getElementById('sub_total').value = subTotal;
            
            calculateTotal(); // Refresh totals based on fields
        },
        error: function(err){
            console.error(err);
            alert('Failed to fetch PO details');
        }
    });
}

function resetForm(){
    document.getElementById('po_form').reset();
    document.getElementById('items_body').innerHTML = '';
    $('#vendor_id').val(null).trigger('change');
}
</script>
<?php $extra_scripts = ob_get_clean(); ?>

<?php
// Since we are in an includes/routing file structure, we need to ensure this file is included correctly. 
// However, the typical pattern here seems to be simple includes.
?>
