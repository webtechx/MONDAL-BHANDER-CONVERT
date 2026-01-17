<?php
$title = 'Access Control';
require_once __DIR__ . '/../../controller/masters/access_control/get_permissions_data.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="card-title mb-0">Role Permissions & Redirects</h5>
                    <?php if($selected_employee_id > 0): ?>
                    <!-- Fixed Save Button -->
                    <div style="position: fixed; top: 126px; right: 25px; z-index: 999;">
                        <button type="button" onclick="document.getElementById('perm_form').submit()" class="btn btn-primary d-flex align-items-center gap-2 shadow-lg px-3 py-2">
                            <i class="ti ti-device-floppy fs-5"></i> 
                            <span class="fw-bold tracking-wide">SAVE CHANGES</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    
                    <!-- Employee Selector -->
                    <form method="get" class="row g-3 mb-4 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Select Employee</label>
                            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Select Employee --</option>
                                <?php
                                foreach($employees as $emp){
                                    $sel = ($selected_employee_id == $emp['employee_id']) ? 'selected' : '';
                                    echo "<option value='{$emp['employee_id']}' $sel>{$emp['first_name']} {$emp['last_name']}  ({$emp['role_name']} - {$emp['employee_code']})</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </form>

                    <?php if($selected_employee_id > 0): ?>
                    
                    <form id="perm_form" action="<?= $basePath ?>/controller/masters/access_control/save_permissions.php" method="post">
                        <input type="hidden" name="employee_id" value="<?= $selected_employee_id ?>">
                        
                        <!-- Redirect Setting -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Login Redirect Page</label>
                                <select name="redirect_url" class="form-select">
                                    <?php foreach($modules as $slug => $name): ?>
                                        <option value="<?= $slug ?>" <?= $currentRedirect == $slug ? 'selected' : '' ?>><?= $name ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Where should this employee be redirected after login?</div>
                            </div>
                        </div>

                        <!-- Permissions Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Module</th>
                                        <th class="text-center">Can View</th>
                                        <th class="text-center">Can Add</th>
                                        <th class="text-center">Can Edit</th>
                                        <th class="text-center">Can Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($modules as $slug => $name): 
                                        $p = $permMap[$slug] ?? [];
                                        $view = isset($p['can_view']) && $p['can_view'] ? 'checked' : '';
                                        $add = isset($p['can_add']) && $p['can_add'] ? 'checked' : '';
                                        $edit = isset($p['can_edit']) && $p['can_edit'] ? 'checked' : '';
                                        $del = isset($p['can_delete']) && $p['can_delete'] ? 'checked' : '';
                                    ?>
                                    <tr>
                                        <td class="fw-medium"><?= $name ?></td>
                                        
                                        <td class="text-center">
                                            <div class="form-check d-inline-block">
                                                <input class="form-check-input" type="checkbox" name="perms[<?= $slug ?>][view]" value="1" <?= $view ?>>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check d-inline-block">
                                                <input class="form-check-input" type="checkbox" name="perms[<?= $slug ?>][add]" value="1" <?= $add ?>>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check d-inline-block">
                                                <input class="form-check-input" type="checkbox" name="perms[<?= $slug ?>][edit]" value="1" <?= $edit ?>>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check d-inline-block">
                                                <input class="form-check-input" type="checkbox" name="perms[<?= $slug ?>][delete]" value="1" <?= $del ?>>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                    <?php endif; ?>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const table = document.querySelector('.table');
                            if (table) {
                                table.addEventListener('change', function(e) {
                                    if (e.target.matches('input[type="checkbox"]')) {
                                        const name = e.target.name;
                                        
                                        // Case 1: If Add/Edit/Delete is checked, View must be checked
                                        if (name.includes('[add]') || name.includes('[edit]') || name.includes('[delete]')) {
                                            if (e.target.checked) {
                                                const row = e.target.closest('tr');
                                                const viewCheckbox = row.querySelector('input[name*="[view]"]');
                                                if (viewCheckbox && !viewCheckbox.checked) {
                                                    viewCheckbox.checked = true;
                                                }
                                            }
                                        }

                                        // Case 2: If View is unchecked, uncheck Add/Edit/Delete
                                        if (name.includes('[view]')) {
                                            if (!e.target.checked) {
                                                const row = e.target.closest('tr');
                                                const otherCheckboxes = row.querySelectorAll('input[name*="[add]"], input[name*="[edit]"], input[name*="[delete]"]');
                                                otherCheckboxes.forEach(checkbox => {
                                                    checkbox.checked = false;
                                                });
                                            }
                                        }

                                    }
                                });
                            }
                        });
                    </script>

                </div>
            </div>
        </div>
    </div>
</div>
