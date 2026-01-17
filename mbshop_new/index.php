<?php

$requestUri    = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$requestMethod = $_SERVER['REQUEST_METHOD'];

// 🔥 dynamic base path
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$scriptDir = rtrim($scriptDir, '/');
$basePath  = $scriptDir === '/' ? '' : $scriptDir;

// clean route path
$path = trim(str_replace($basePath, '', $requestUri), '/');
 

$routes = [
    'GET' => [
        //==>Auth Routes
        ''              => 'views/auth/auth-sign-in.php',
        'register'      => 'views/auth/auth-sign-up.php',
        'lock-screen'   => 'views/auth/auth-lock-screen.php',
        'reset-password' => 'views/auth/auth-reset-pass.php',
        'new-password'   => 'views/auth/auth-new-pass.php',
        'two-factor'     => 'views/auth/auth-two-factor.php',
        'logout'         => 'controller/auth/LogoutController.php',
        
        //==>Add more GET routes as needed
        'dashboard'      => 'views/dashboard/index.php',
        'profile'        => 'views/profile/index.php',
        'account_settings' => 'views/profile/settings.php',
        
        //==>Access Masters//
        'access_control' => 'views/masters/access_control.php',
        'roles'          => 'views/masters/roles_listing.php',
        'designation_listing' => 'views/masters/designation_listing.php',
        'employees'      => 'views/masters/employees_listing.php',

        //==>Inventory Masters//


        //Products Masters
        'items'           => 'views/masters/items_listing.php',
        'units'           => 'views/masters/units_listing.php',
        'current_stock'   => 'views/inventory/current_stock.php',
  

        //==>Sales & Billing//
  
        'purchase_orders'  => 'views/purchase/purchase_orders_listing.php',
        'purchase_orders_pending'  => 'views/purchase/purchase_orders_pending.php',
        'purchase_orders_approved' => 'views/purchase/purchase_orders_approved.php',
        'purchase_invoice' => 'views/purchase/purchase_invoice_listing.php',
        'goods_received_notes' => 'views/purchase/goods_received_notes.php',
        'print_grn' => 'views/purchase/print_grn.php',

        //==>Supplier Management//
        'vendors'          => 'views/masters/vendors_listing.php',



    ],
];


if (isset($routes[$requestMethod][$path])) {
    $file = __DIR__ . '/' . $routes[$requestMethod][$path];

    if (file_exists($file)) {
        
        // Determine if we should use the Master Layout
        // We use layout for Dashboard and Masters, but NOT for Auth views or Controllers.
        $isAuthView = strpos($routes[$requestMethod][$path], 'views/auth/') !== false;
        $isController = strpos($routes[$requestMethod][$path], 'controller/') !== false;

        if ($isAuthView || $isController || strpos($path, 'print_grn') !== false) {
            // Render directly without layout
            require $file;
        } else {
            // Render with Master Layout
            require __DIR__ . '/config/auth_guard.php'; // Ensure user is logged in
            
            // Set variables for the view if needed (can be set inside the view files too)
            $viewFile = $file; 
            
            // Load the Master Layout
            require __DIR__ . '/views/layouts/main_layout.php';
        }
        exit;
    }
}

http_response_code(404);
require __DIR__ . '/404.php';
