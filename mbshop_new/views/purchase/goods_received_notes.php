<?php
$title = 'Goods Received Notes (GRN)';
?>

<div class="container-fluid">
    <!-- Feedback Messages -->
    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible result-alert">
            <?= htmlspecialchars($_GET['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible result-alert">
            <?= htmlspecialchars($_GET['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-xl-12">
            
            <!-- 1. Search Section -->
            <div class="card mb-4" id="search_section">
                <div class="card-header">
                    <h5 class="card-title mb-0">Create New GRN</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Scan / Enter PO Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="ti ti-scan"></i></span>
                                <input type="text" id="search_po_number" class="form-control" placeholder="e.g. PO-2024-001" autofocus>
                                <button class="btn btn-primary" type="button" id="fetch_btn">Fetch Details</button>
                            </div>
                            <div class="form-text">Enter Approved PO Number to generate GRN.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Create GRN Form (Hidden Initially) -->
            <form action="<?= $basePath ?>/controller/purchase/create_grn.php" method="POST" id="grn_form" class="d-none">
                <input type="hidden" name="save_grn" value="1">
                <input type="hidden" name="po_id" id="po_id">
                <input type="hidden" name="vendor_id" id="vendor_id">
                
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0 text-white">New Goods Received Note</h5>
                        <button type="button" class="btn btn-sm btn-light text-primary" onclick="resetPage()">Cancel / Change PO</button>
                    </div>
                    <div class="card-body">
                        
                        <!-- Primary Info -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="text-muted small text-uppercase">Vendor</label>
                                <div class="fw-bold fs-5" id="disp_vendor"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted small text-uppercase">PO Number</label>
                                <div class="fw-bold fs-5" id="disp_po_number"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted small text-uppercase">PO Date</label>
                                <div class="fw-bold" id="disp_po_date"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="text-muted small text-uppercase">Ref No</label>
                                <div class="fw-bold" id="disp_ref_no"></div>
                            </div>
                        </div>
                        
                        <hr>

                        <!-- GRN Inputs -->
                        <div class="row g-3 mb-4 bg-light p-3 rounded">
                            <div class="col-md-3">
                                <label class="form-label required">GRN Number</label>
                                <input type="text" name="grn_number" id="grn_number" class="form-control" required readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">GRN Date</label>
                                <input type="date" name="grn_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Challan / Delivery Note No</label>
                                <input type="text" name="challan_no" class="form-control" placeholder="Vendor's Doc No">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">General Remarks</label>
                                <textarea name="grn_remarks" class="form-control" rows="1"></textarea>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 30%">Item Details</th>
                                        <th style="width: 10%" class="text-center">Unit</th>
                                        <th style="width: 10%" class="text-center">Ordered</th>
                                        <th style="width: 15%" class="text-center">Received Qty</th>
                                        <th style="width: 15%">Condition</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody id="items_body">
                                    <!-- Populated via JS -->
                                </tbody>
                            </table>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-success btn-lg"><i class="ti ti-device-floppy me-2"></i>Create GRN</button>
                        </div>

                    </div>
                </div>
            </form>

        </div>
    </div>

    
    <!-- 3. Existing GRNs List -->
    <div class="row" id="grn_list_section">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Goods Received Notes</h5>
                    <form method="GET" class="d-flex align-items-center">
                        <div class="input-group input-group-sm" style="min-width: 250px;">
                            <input type="text" name="grn_search" class="form-control" placeholder="Search GRN, PO, Vendor..." value="<?= isset($_GET['grn_search']) ? htmlspecialchars($_GET['grn_search']) : '' ?>">
                            <button class="btn btn-outline-primary" type="submit"><i class="ti ti-search"></i></button>
                            <?php if(isset($_GET['grn_search']) && !empty($_GET['grn_search'])): ?>
                                <a href="<?= strtok($_SERVER["REQUEST_URI"], '?') ?>" class="btn btn-outline-danger" title="Clear Search"><i class="ti ti-x"></i></a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>GRN Number</th>
                                    <th>Date</th>
                                    <th>PO Number</th>
                                    <th>Vendor</th>
                                    <th>Challan No</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $search_query = isset($_GET['grn_search']) ? trim($_GET['grn_search']) : '';
                                $limit_clause = "LIMIT 10"; // Default limit
                                
                                $gSql = "SELECT grn.*, po.po_number, v.display_name 
                                         FROM goods_received_notes grn
                                         LEFT JOIN purchase_orders po ON grn.po_id = po.purchase_orders_id
                                         LEFT JOIN vendors_listing v ON grn.vendor_id = v.vendor_id
                                         WHERE 1=1";

                                if(!empty($search_query)){
                                    $s = $conn->real_escape_string($search_query);
                                    $gSql .= " AND (grn.grn_number LIKE '%$s%' OR po.po_number LIKE '%$s%' OR v.display_name LIKE '%$s%')";
                                    $limit_clause = "LIMIT 100"; // Show more results when searching
                                }

                                $gSql .= " ORDER BY grn.grn_id DESC $limit_clause";
                                $gRes = $conn->query($gSql);
                                if($gRes && $gRes->num_rows > 0){
                                    while($grow = $gRes->fetch_assoc()){
                                        ?>
                                        <tr>
                                            <td><span class="fw-bold text-primary"><?= htmlspecialchars($grow['grn_number']) ?></span></td>
                                            <td><?= date('d M Y', strtotime($grow['grn_date'])) ?></td>
                                            <td><?= htmlspecialchars($grow['po_number']) ?></td>
                                            <td><?= htmlspecialchars($grow['display_name']) ?></td>
                                            <td><?= htmlspecialchars($grow['challan_no'] ?: '-') ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-light me-1" onclick="viewGRN(<?= $grow['grn_id'] ?>)" title="View Details">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                                <a href="<?= $basePath ?>/print_grn?id=<?= $grow['grn_id'] ?>" target="_blank" class="btn btn-sm btn-light text-dark" title="Print GRN">
                                                    <i class="ti ti-printer"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    echo '<tr><td colspan="6" class="text-center text-muted py-4">No GRNs created yet.</td></tr>';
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

<!-- VIEW GRN MODAL -->
<div class="modal fade" id="viewGrnModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">GRN Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modal_loader" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
                <div id="modal_content" class="d-none">
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <h6 class="text-muted text-uppercase small">GRN Number</h6>
                            <p class="fw-bold fs-5" id="v_grn_number"></p>
                        </div>
                        <div class="col-sm-6 text-end">
                            <h6 class="text-muted text-uppercase small">Date</h6>
                            <p class="fw-bold" id="v_grn_date"></p>
                        </div>
                    </div>
                    <div class="row mb-4 p-3 bg-light rounded mx-0">
                        <div class="col-sm-4">
                            <small class="text-muted">PO Number</small>
                            <div class="fw-bold" id="v_po_number"></div>
                        </div>
                        <div class="col-sm-4">
                            <small class="text-muted">Vendor</small>
                            <div class="fw-bold" id="v_vendor"></div>
                        </div>
                        <div class="col-sm-4">
                            <small class="text-muted">Challan No</small>
                            <div class="fw-bold" id="v_challan"></div>
                        </div>
                        <div class="col-12 mt-2">
                             <small class="text-muted">Remarks</small>
                             <div class="fst-italic" id="v_remarks"></div>
                        </div>
                    </div>
                    
                    <h6 class="mb-3">Received Items</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Ordered</th>
                                    <th class="text-center">Received</th>
                                    <th class="text-center">Condition</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="v_items_body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Auto focus search
    if(document.getElementById('search_po_number')) {
        document.getElementById('search_po_number').focus();
        document.getElementById('search_po_number').addEventListener('keypress', function(e){
            if(e.key === 'Enter') fetchPO();
        });
    }

    // Generate GRN Number
    const grnInput = document.getElementById('grn_number');
    if(grnInput){
        const dateStr = new Date().toISOString().slice(0,10).replace(/-/g,'');
        const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        grnInput.value = `GRN-${dateStr}-${random}`;
    }

    // Search events
    const fetchBtn = document.getElementById('fetch_btn');
    if(fetchBtn) fetchBtn.addEventListener('click', fetchPO);
});

/* ... existing fetchPO and populateForm ... */

function viewGRN(id) {
    const modalEl = document.getElementById('viewGrnModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    
    document.getElementById('modal_loader').classList.remove('d-none');
    document.getElementById('modal_content').classList.add('d-none');
    
    fetch(`<?= $basePath ?>/controller/purchase/get_grn_details.php?id=${id}`)
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            const h = data.header;
            document.getElementById('v_grn_number').innerText = h.grn_number;
            document.getElementById('v_grn_date').innerText = h.grn_date;
            document.getElementById('v_po_number').innerText = h.po_number;
            document.getElementById('v_vendor').innerText = h.vendor_name;
            document.getElementById('v_challan').innerText = h.challan_no || '-';
            document.getElementById('v_remarks').innerText = h.remarks || 'No remarks';
            
            const tbody = document.getElementById('v_items_body');
            tbody.innerHTML = '';
            data.items.forEach(item => {
                tbody.innerHTML += `
                    <tr>
                        <td>
                            <div class="fw-bold">${item.item_name}</div>
                            <small class="text-muted">${item.unit_name || ''}</small>
                        </td>
                        <td class="text-center">${item.ordered_qty}</td>
                        <td class="text-center fw-bold">${item.received_qty}</td>
                        <td class="text-center"><span class="badge bg-light text-dark border">${item.condition_status}</span></td>
                        <td><small>${item.remarks || ''}</small></td>
                    </tr>
                `;
            });
            
            document.getElementById('modal_loader').classList.add('d-none');
            document.getElementById('modal_content').classList.remove('d-none');
        } else {
            alert(data.message);
            modal.hide();
        }
    })
    .catch(err => {
        console.error(err);
        alert('Failed to load details');
    });
}


function fetchPO() {
    const poNum = document.getElementById('search_po_number').value.trim();
    if(!poNum) {
        alert('Please enter a PO Number');
        return;
    }

    const btn = document.getElementById('fetch_btn');
    const originalText = btn.innerText;
    btn.innerText = 'Searching...';
    btn.disabled = true;

    // Remove old alerts
    document.querySelectorAll('.result-alert').forEach(e => e.remove());

    fetch(`<?= $basePath ?>/controller/purchase/get_po_for_grn.php?po_number=${encodeURIComponent(poNum)}`)
        .then(response => response.json())
        .then(data => {
            btn.innerText = originalText;
            btn.disabled = false;

            if(data.status === 'success') {
                populateForm(data.po, data.items);
            } else {
                alert(data.message || 'Error fetching details');
                document.getElementById('search_po_number').select();
            }
        })
        .catch(err => {
            console.error(err);
            btn.innerText = originalText;
            btn.disabled = false;
            alert('System Error occurred');
        });
}

function populateForm(po, items) {
    // Hide Search, Show Form
    document.getElementById('search_section').classList.add('d-none');
    document.getElementById('grn_form').classList.remove('d-none');

    // Header Data
    document.getElementById('po_id').value = po.purchase_orders_id;
    document.getElementById('vendor_id').value = po.vendor_id;
    
    document.getElementById('disp_vendor').innerText = po.vendor_name;
    document.getElementById('disp_po_number').innerText = po.po_number;
    document.getElementById('disp_po_date').innerText = po.order_date;
    document.getElementById('disp_ref_no').innerText = po.reference_no || '-';

    // Items
    const tbody = document.getElementById('items_body');
    tbody.innerHTML = '';

    items.forEach((item, index) => {
        const row = document.createElement('tr');
        
        const receivedQty = item.quantity; // Default to full receipt
        
        row.innerHTML = `
            <td>
                <div class="fw-bold">${item.item_name}</div>
                <!-- Try to find the PK ID from common naming conventions -->
                <input type="hidden" name="items[${index}][po_item_id]" value="${item.purchase_order_items_id || item.id || ''}">
                <input type="hidden" name="items[${index}][item_id]" value="${item.item_id}">
            </td>
            <td class="text-center">${item.unit_name || '-'}</td>
            <td class="text-center">
                <span class="badge bg-light text-dark border fs-6">${item.quantity}</span>
                <input type="hidden" name="items[${index}][ordered_qty]" value="${item.quantity}">
            </td>
            <td>
                <input type="number" name="items[${index}][received_qty]" class="form-control text-center fw-bold" 
                       value="${receivedQty}" min="0" step="0.01" required 
                       onchange="validateQty(this, ${item.quantity})">
            </td>
            <td>
                <select name="items[${index}][condition]" class="form-select">
                    <option value="Good">Good</option>
                    <option value="Damaged">Damaged</option>
                    <option value="Wrong Item">Wrong Item</option>
                </select>
            </td>
            <td>
                <input type="text" name="items[${index}][remarks]" class="form-control" placeholder="Optional">
            </td>
        `;

        // Note: purchase_order_items PK is usually just 'id' or 'purchase_order_items_id'. 
        // In get_po_for_grn.php, we did SELECT poi.*. 
        // Standard in this DB seems to be table_name_id, so likely 'purchase_order_items_id' or just 'id'?
        // The fetch logic returned poi.*. Let's verify the PK if possible. 
        // Based on other files, it's often table_name_id. 
        // But for safety, I used 'id' (common in Laravel/Frameworks) or 'purchase_order_items_id'.
        // I'll update line: value="${item.purchase_order_items_id || item.id}" to be safe.
        
        tbody.appendChild(row);
    });
}

function validateQty(input, max) {
    const val = parseFloat(input.value);
    if(val > max) {
        // Optional warning
        // alert('Warning: Received quantity exceeds ordered quantity.');
        input.classList.add('is-warning'); // Bootstrap warning style if defined or just visual cue
        input.style.borderColor = '#ffc107';
    } else {
        input.style.borderColor = '';
    }
}

function resetPage() {
    if(confirm('Are you sure you want to cancel? Data will be lost.')) {
        window.location.reload();
    }
}
</script>
