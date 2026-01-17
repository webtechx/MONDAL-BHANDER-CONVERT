    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <?php 
    $C_P ="";
    $C_P = basename($_SERVER['PHP_SELF']);
    ?>

        <!-- START SIDEBAR-->
        <nav class="page-sidebar" style="position:fixed; height:100%; overflow-y: auto;">
            <div id="sidebar-collapse">
                <div class="admin-block d-flex">
                    <img src="dashboard-source/assets/img/admin-avatar.png" width="40px"/>
                    <div class="admin-info">
                    <div class="font-strong">Admin</div><small>Administrator</small></div>
                </div>
                
                <ul class="side-menu metismenu">
                    <li>
                        <a  href="dashboard"  class="<?php if($C_P=='dashboard.php' || $C_P=='sale_report.php'){ echo "active"; } ?>" ><i class="sidebar-item-icon fa-solid fa-chart-line"></i> 
                            <span class="nav-label">Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="create_invoice" class="<?php if($C_P=='create_invoice.php' || $C_P=='view_all_invoice.php'){ echo "active"; } ?>">
                            <i class="sidebar-item-icon fa-solid fa-file-invoice"></i>
                            <span class="nav-label">Create Invoice</span>
                        </a>    
                    </li>

                    <li class="<?= in_array($C_P, ['vendor_master.php','unit_master.php', 'vendor_outstanding_update.php', 'expenses_category_master.php','create_stock_report.php','stock_report_history.php', 'stock_add_product.php', 'cc_loan_statement.php','edit_stock_report.php','product_category.php'],) ? 'active' : '' ?>">
                        <a href="javascript:;"><i class="sidebar-item-icon fa-solid fa-gears"></i> 
       
                        <span class="nav-label" >Master</span><i class="fa fa-angle-left arrow" ></i></a>
                        <ul class="nav-2-level collapse">
                            <li>
                                <a href="vendor_master" class="<?php if($C_P=='vendor_master.php'){ echo "active"; } ?>">Vendor Master</a>
                            </li>
                            <li>
                                <a href="unit_master" class="<?php if($C_P=='unit_master.php'){ echo "active"; } ?>">Unit Master</a>
                            </li>
                            <li>
                                <a href="product_category" class="<?php if($C_P=='product_category.php'){ echo "active"; } ?>">Category Master</a>
                            </li>
                            <li>
                                <a href="vendor_outstanding_update" class="<?php if($C_P=='vendor_outstanding_update.php'){ echo "active"; } ?>">Vendor Outstanding</a>
                            </li>
                            <li>
                                <a href="expenses_category_master" class="<?php if($C_P=='expenses_category_master.php'){ echo "active"; } ?>">Expenses Category</a>
                            </li>
                            <li>
                                <a href="create_stock_report" class="<?php if($C_P=='create_stock_report.php'){ echo "active"; } ?>">Create Stock Report</a>
                            </li>
                            <li>
                                <a href="stock_report_history" class="<?php if($C_P=='stock_report_history.php' || $C_P=='edit_stock_report.php'){ echo "active"; } ?>">Stock Report History</a>
                            </li>
                           
                            <li>
                                <a href="cc_loan_statement" class="<?php if($C_P=='cc_loan_statement.php'){ echo "active"; } ?>">Statement Report</a>
                            </li>
                           
                        </ul>
                    </li>
                   
                    <li>
                        <a  href="product_master"  class="<?php if($C_P=='product_master.php' ){ echo "active"; } ?>" ><i class="sidebar-item-icon fa-sharp fa-solid fa-cubes-stacked"></i> 
                            <span class="nav-label">Product Managment</span>
                        </a>
                    </li>
                   <li>
                        <a href="select_print_barcode.php" class="<?php if($C_P=='select_print_barcode.php'){ echo "active"; } ?>">
                            <i class="sidebar-item-icon fa-solid fa-print"></i> 
                            <span class="nav-label">Print Barcode</span>
                        </a>
                    </li>
                   
                    <li class="<?= in_array($C_P, ['product_purchase.php','vendor_purchase.php','vendor_purchase_report.php']) ? 'active' : '' ?>">
                        <a href="javascript:;"><i class="sidebar-item-icon fa-solid fa-cart-shopping"></i>   
       
                        <span class="nav-label" >Purchase</span><i class="fa fa-angle-left arrow" ></i></a>
                        <ul class="nav-2-level collapse">
                            <li>
                                <a href="product_purchase" class="<?php if($C_P=='product_purchase.php'){ echo "active"; } ?>">My Purchase</a>
                            </li>
                            <li>
                                <a href="vendor_purchase" class="<?php if($C_P=='vendor_purchase.php'){ echo "active"; } ?>">Vendor Purchase</a>
                            </li>
                            <li>
                                <a href="vendor_purchase_report" class="<?php if($C_P=='vendor_purchase_report.php'){ echo "active"; } ?>">Vendor Purchase Report</a>
                            </li>
                           
                            
                        </ul>
                    </li>

                    
                    <li class="<?= in_array($C_P, ['vendor_payment.php','vendor_payment_report.php', 'expenses_master.php']) ? 'active' : '' ?>">
                        <a href="javascript:;"><i class="sidebar-item-icon fa-solid fa-cash-register"></i> 
       
                        <span class="nav-label" >Payment</span><i class="fa fa-angle-left arrow" ></i></a>
                        <ul class="nav-2-level collapse">
                            <li>
                                <a href="vendor_payment" class="<?php if($C_P=='vendor_payment.php'){ echo "active"; } ?>">Vendor Payment</a>
                            </li>
                            <li>
                                <a href="expenses_master" class="<?php if($C_P=='expenses_master.php'){ echo "active"; } ?>">Expenses</a>
                            </li>

                            <li>
                                <a href="vendor_payment_report" class="<?php if($C_P=='vendor_payment_report.php'){ echo "active"; } ?>">Vendor Payment Report</a>
                            </li>
                             
                        </ul>
                    </li>
                      
                    
                    <li class="<?= in_array($C_P, ['stock_report.php','stock_ledger.php']) ? 'active' : '' ?>">
                        <a href="javascript:;"><i class="sidebar-item-icon fa-solid fa-cart-shopping"></i>   
       
                        <span class="nav-label" >Stock </span><i class="fa fa-angle-left arrow" ></i></a>
                        <ul class="nav-2-level collapse">
                            <li>
                                <a href="stock_report" class="<?php if($C_P=='stock_report.php'){ echo "active"; } ?>">Stock Report</a>
                            </li>
                            <li>
                                <a href="stock_ledger" class="<?php if($C_P=='stock_ledger.php'){ echo "active"; } ?>">Stock Ledger</a>
                            </li>
                        </ul>
                    </li>
 
                    <li>
                        <a  href="vendor_ledger"  class="<?php if($C_P=='vendor_ledger.php' ){ echo "active"; } ?>" ><i class="sidebar-item-icon fa-solid fa fa-exchange"></i>  
                            <span class="nav-label">Transactions Report</span> 
                        </a>
                    </li>
                    
                    <li>
                        <a  href="cheque_payment_report.php"  class="<?php if($C_P=='cheque_payment_report.php' ){ echo "active"; } ?>" ><i class="sidebar-item-icon fa-solid fa-credit-card"></i>  
                            <span class="nav-label">Cheque Payment Report </span>
                        </a>
                    </li>

                    <li>
                        <a  href="daily_sale_report.php"  class="<?php if($C_P=='daily_sale_report.php' ){ echo "active"; } ?>" ><i class="sidebar-item-icon fa-solid fa-receipt"></i> 
                            <span class="nav-label">Sale Report </span>
                        </a>
                    </li>
 
                     <li class="<?= in_array($C_P, ['cc_loan_management.php','current_account_management.php', 'account_management_ppf.php', 'account_management_saveings.php', 'account_management_saveing_sbi_account.php']) ? 'active' : '' ?>">
                        <a href="javascript:;"><i class="sidebar-item-icon fa-solid fa-receipt"></i> 

                        <span class="nav-label" >Bank Accounts</span><i class="fa fa-angle-left arrow" ></i></a>
                        <ul class="nav-2-level collapse">
                            <li>
                                <a href="cc_loan_management" class="<?php if($C_P=='cc_loan_management.php'){ echo "active"; } ?>">BOB Loan Account</a>
                            </li>
                            <li>
                                <a href="current_account_management" class="<?php if($C_P=='current_account_management.php'){ echo "active"; } ?>">BOB Current Account</a>
                            </li>
                            <li>
                                <a href="account_management_ppf" class="<?php if($C_P=='account_management_ppf.php'){ echo "active"; } ?>">BOB PPF Account</a>
                            </li>
                              <li>
                                <a href="account_management_saveings" class="<?php if($C_P=='account_management_saveings.php'){ echo "active"; } ?>">BOB Saveings Account</a>
                            </li>
                             <li>
                                <a href="account_management_saveing_sbi_account" class="<?php if($C_P=='account_management_saveing_sbi_account.php'){ echo "active"; } ?>">SBI Saveings Account</a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a href="javascript:;" style="color:#fff;">
                            <span class="nav-label">&nbsp;</span>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:;" style="color:#fff;">
                            <span class="nav-label">&nbsp;</span>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:;" style="color:#fff;">
                            <span class="nav-label">&nbsp;</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>