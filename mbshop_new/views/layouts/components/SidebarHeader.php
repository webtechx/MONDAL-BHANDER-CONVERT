        <!-- Sidenav Menu Start -->
        <div class="sidenav-menu">
            <div class="scrollbar" data-simplebar>

                <!-- User -->
                <div class="sidenav-user text-nowrap border border-dashed rounded-3">
                    <a href="#!" class="sidenav-user-name d-flex align-items-center">
                        <?php 
                        if (!empty($currentUser['employee_image'])) {
                            echo '<img src="' . $basePath . '/uploads/employees/' . $currentUser['employee_image'] . '" width="36" class="rounded-circle me-2 d-flex" style="width: 40px; height: 40px; object-fit: cover;" alt="user-image">';
                        } else {
                            $initial = strtoupper(substr($currentUser['first_name'] ?? 'U', 0, 1));
                            echo '<div class="avatar-sm me-2 d-flex align-items-center justify-content-center bg-light text-primary fw-bold rounded-circle" style="width: 40px; height: 40px; min-width: 40px;">' . $initial . '</div>';
                        }
                        ?>
                        <span>
                            <h6 class="my-0 fw-semibold"><?= htmlspecialchars(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?></h5>
                            <h6 class="my-0 text-muted"><?= htmlspecialchars($currentUser['role_name'] ?? '') ?></h6>
                        </span>
                    </a>
                </div>

                <!--- Sidenav Menu -->
                <ul class="side-nav">

                    <li class="side-nav-item">
                        <a href="<?= $basePath ?>/dashboard" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="circle-gauge"></i></span>
                            <span class="menu-text" data-lang="dashboard">Dashboard</span>
                        </a>
                    </li>
 

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="javascript: void(0);" data-bs-target="#sidebarAccessControl" aria-expanded="false" aria-controls="sidebarMasters" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="layers-2"></i></span>
                            <span class="menu-text" data-lang="masters">Access Control</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarAccessControl">
                            <ul class="sub-menu">
                                <?php if(can_access('roles')): ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/roles" class="side-nav-link">
                                        <span class="menu-text" data-lang="roles">Roles</span>
                                    </a>
                                </li>
                                 <?php endif; ?>
                                 <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/designation_listing" class="side-nav-link">
                                        <span class="menu-text" data-lang="designation">Designation</span>
                                    </a>
                                </li>
                                  <?php if(can_access('access_control')): ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/access_control" class="side-nav-link">
                                        <span class="menu-text" data-lang="permissions">Role Permissions</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                               
                                <?php if (can_access('employees', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/employees" class="side-nav-link">
                                        <span class="menu-text" data-lang="employees">Employees</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </li>

                    <li class="side-nav-title mt-2" data-lang="items-title">Inventory Management</li>
                    
                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="javascript: void(0);" data-bs-target="#sidebarProductManage" aria-expanded="false" aria-controls="sidebarMasters" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="layers-2"></i></span>
                            <span class="menu-text" data-lang="masters">Product Management</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarProductManage">
                            <ul class="sub-menu">
                                <?php if (can_access('units', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/units" class="side-nav-link">
                                        <span class="menu-text" data-lang="units">Units</span>
                                    </a>
                                </li>
                                 <?php endif; ?>
                                <?php if (can_access('items', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/items" class="side-nav-link">
                                        <span class="menu-text" data-lang="items">Items</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if (can_access('current_stock', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/current_stock" class="side-nav-link">
                                        <span class="menu-text" data-lang="current_stock">Current Stock</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </li>
  

 

                    <li class="side-nav-title mt-2" data-lang="items-title">Sales & Billing</li>

                    <?php if (can_access('purchase_orders', 'view') || can_access('purchase_orders_pending', 'view') || can_access('purchase_orders_approved', 'view')) { ?>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="javascript: void(0);" data-bs-target="#sidebarSalesBilling" aria-expanded="false" aria-controls="sidebarSalesBilling" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="layers-2"></i></span>
                            <span class="menu-text" data-lang="sales">Sales</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarSalesBilling">
                            <ul class="sub-menu">
                                <?php if (can_access('purchase_orders', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/purchase_orders" class="side-nav-link" title="Purchase Order ">
                                        <span class="menu-text" data-lang="purchase_orders">Purchase Order</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if (can_access('purchase_orders_pending', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/purchase_orders_pending" class="side-nav-link" title="Purchase Order Pending">
                                        <span class="menu-text" data-lang="purchase_orders_pending">Purchase Order Pending</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if (can_access('purchase_orders_approved', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/purchase_orders_approved" class="side-nav-link" title="Purchase Order Approved">
                                        <span class="menu-text" data-lang="purchase_orders_approved">Purchase Order Approved</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <?php if (can_access('goods_received_notes', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/goods_received_notes" class="side-nav-link" title="Goods Received Notes">
                                        <span class="menu-text" data-lang="goods_received_notes">Goods Received Notes</span>
                                    </a>
                                </li>
                                <?php endif; ?>


                                <!-- <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/purchase_invoice" class="side-nav-link">
                                        <span class="menu-text" data-lang="units">Purchase Invoice</span>
                                    </a>
                                </li> -->
                            </ul>
                        </div>
                    </li>

                    <?php } ?>

                    

                    <li class="side-nav-title mt-2" data-lang="items-title">Supplier Management</li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="javascript: void(0);" data-bs-target="#sidebarSupplierManagement" aria-expanded="false" aria-controls="sidebarSupplierManagement" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="layers-2"></i></span>
                            <span class="menu-text" data-lang="masters">Supplier</span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarSupplierManagement">
                            <ul class="sub-menu">
                                <?php if (can_access('vendors', 'view')) : ?>
                                <li class="side-nav-item">
                                    <a href="<?= $basePath ?>/vendors" class="side-nav-link">
                                        <span class="menu-text" data-lang="units">Vendor</span>
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </li>



             

                 




                     <!-- <li class="side-nav-title mt-2" data-lang="items-title">Menu Items</li>

                    <li class="side-nav-item">
                        <a data-bs-toggle="collapse" href="#sidebarMenuLevels" aria-expanded="false" aria-controls="sidebarMenuLevels" class="side-nav-link">
                            <span class="menu-icon"><i data-lucide="command"></i></span>
                            <span class="menu-text" data-lang="menu-levels"> Menu Levels </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="sidebarMenuLevels">
                            <ul class="sub-menu">
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarSecondLevel" aria-expanded="false" aria-controls="sidebarSecondLevel" class="side-nav-link">
                                        <span class="menu-text" data-lang="second-level"> Second Level </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarSecondLevel">
                                        <ul class="sub-menu">
                                            <li class="side-nav-item">
                                                <a href="javascript: void(0);" class="side-nav-link">
                                                    <span class="menu-text">Item 2.1</span>
                                                </a>
                                            </li>
                                            <li class="side-nav-item">
                                                <a href="javascript: void(0);" class="side-nav-link">
                                                    <span class="menu-text">Item 2.2</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                                <li class="side-nav-item">
                                    <a data-bs-toggle="collapse" href="#sidebarThirdLevel" aria-expanded="false" aria-controls="sidebarThirdLevel" class="side-nav-link">
                                        <span class="menu-text" data-lang="third-level"> Third Level </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sidebarThirdLevel">
                                        <ul class="sub-menu">
                                            <li class="side-nav-item">
                                                <a href="javascript: void(0);" class="side-nav-link">Item 1</a>
                                            </li>
                                            <li class="side-nav-item">
                                                <a data-bs-toggle="collapse" href="#sidebarFourthLevel" aria-expanded="false" aria-controls="sidebarFourthLevel" class="side-nav-link">
                                                    <span class="menu-text"> Item 2 </span>
                                                    <span class="menu-arrow"></span>
                                                </a>
                                                <div class="collapse" id="sidebarFourthLevel">
                                                    <ul class="sub-menu">
                                                        <li class="side-nav-item">
                                                            <a href="javascript: void(0);" class="side-nav-link">
                                                                <span class="menu-text">Item 3.1</span>
                                                            </a>
                                                        </li>
                                                        <li class="side-nav-item">
                                                            <a href="javascript: void(0);" class="side-nav-link">
                                                                <span class="menu-text">Item 3.2</span>
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </li>  -->

                    <!-- <li class="side-nav-item">
                        <a href="#!" class="side-nav-link disabled">
                            <span class="menu-icon"><i data-lucide="shield-ban"></i></span>
                            <span class="menu-text" data-lang="disabled-menu"> Disabled Menu </span>
                        </a>
                    </li> -->
                </ul>
            </div>

            <div class="menu-collapse-box d-none d-xl-block">
                <button class="button-collapse-toggle">
                    <i data-lucide="square-chevron-left" class="align-middle flex-shrink-0"></i> <span>Collapse Menu</span>
                </button>
            </div>
        </div>
        <!-- Sidenav Menu End -->

        <script>
            // Note: If you do not want any of this logic here, you can remove it. It's already in app.js. This is for removing delays.

            // Sidenav Icons
            lucide.createIcons();

            // Sidenav Link Activation
            const currentUrlT = window.location.href.split(/[?#]/)[0];
            const currentPageT = window.location.pathname.split("").pop();
            const sideNavT = document.querySelector('.side-nav');

            document.querySelectorAll('.side-nav-link[href]').forEach(link => {
                const linkHref = link.getAttribute('href');
                if (!linkHref) return;

                const match = linkHref === currentPageT || link.href === currentUrlT;

                if (match) {
                    // Mark link and its li active
                    link.classList.add('active');
                    const li = link.closest('li.side-nav-item');
                    if (li) li.classList.add('active');

                    // Expand all parent .collapse and set toggles
                    let parentCollapse = link.closest('.collapse');
                    while (parentCollapse) {
                        parentCollapse.classList.add('show');

                        const parentToggle = document.querySelector(`a[href="#${parentCollapse.id}"]`);
                        if (parentToggle) {
                            parentToggle.setAttribute('aria-expanded', 'true');
                            const parentLi = parentToggle.closest('li.side-nav-item');
                            if (parentLi) parentLi.classList.add('active');
                        }

                        parentCollapse = parentCollapse.parentElement.closest('.collapse');
                    }
                }
            });
        </script>        
        
        
        <div class="content-page">
            <div class="container-fluid">
                <div class="row">   
                    <div class="col-xl-12">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <strong>Success!</strong> <?= htmlspecialchars($_GET['success']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                            <?php endif; ?>

                            <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>Error!</strong> <?= htmlspecialchars($_GET['error']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                    </div>        
                </div>
            </div>

