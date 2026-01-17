<?php
include_once '../db/conn.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

if (isset($_GET['barcode_search']) && $_GET['barcode_search'] != '') {
    $barcode_search = mysqli_real_escape_string($conn, trim($_GET['barcode_search']));

    $sql = "SELECT 
                pm.*,
                um.unit_name,
                pc.product_category_name,
                pupm.new_purchas_price,
                pupm.sale_price
            FROM product_master pm 
            LEFT JOIN product_category pc 
                ON pc.product_category_id = pm.product_category_id
            LEFT JOIN product_unit_price_master pupm
                ON pupm.product_id = pm.product_id
            LEFT JOIN unit_master um 
                ON pupm.unit_id = um.unit_id
            LEFT JOIN product_barcode_master pbm 
                ON pbm.product_id = pm.product_id
            WHERE pbm.product_barcode_no = '$barcode_search'";

    $query = mysqli_query($conn, $sql);

    if (!$query) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Query error',
            'db_error' => mysqli_error($conn)
        ]);
        exit;
    }

    if (mysqli_num_rows($query) === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Barcode not available']);
        exit;
    }

    $products = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $product_id = $row['product_id'];

        // Check if barcode generated (you are calculating but not returning it – optional)
        $barcode_query = mysqli_query($conn, "SELECT 1 FROM product_barcode_master WHERE product_id = '$product_id' LIMIT 1");
        $barcode_generated = mysqli_num_rows($barcode_query) > 0 ? "generated_barcode_scanner.png" : "not_generated_barcode_scanner.png";

        $products[] = [
            'product_id'            => $product_id,
            'product_name'          => $row['product_name'],
            'product_shot_name'     => $row['product_shot_name'],
            'product_category_name' => $row['product_category_name'] ?? 'Not Updated',
            'unit_name'             => $row['unit_name'] ?? 'Not Updated',
            'product_mrp'           => number_format($row['product_mrp'], 2),
            'whole_sale_price'      => number_format($row['whole_sale_price'], 2),
            // old_purchas_price: you don't have this column in given schema; set 0 or same as new if needed
            'old_purchas_price'     => isset($row['old_purchas_price']) 
                                        ? number_format($row['old_purchas_price'], 2) 
                                        : number_format(0, 2),
            'new_purchas_price'     => isset($row['new_purchas_price']) 
                                        ? number_format($row['new_purchas_price'], 2) 
                                        : number_format(0, 2),
            'sales_price'           => isset($row['sale_price']) 
                                        ? number_format($row['sale_price'], 2) 
                                        : number_format(0, 2),
            'update_datetime'       => !empty($row['update_datetime']) 
                                        ? date('d/m/y h:i A', strtotime($row['update_datetime'])) 
                                        : ''
            // 'barcode_image'      => $barcode_generated, // if you want to return it
        ];
    }

    echo json_encode([
        'status' => 'success',
        'data'   => $products,
        'total'  => mysqli_num_rows($query)
    ]);
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'No barcode provided']);
    exit;
}
?>
