<?php
include_once("./db/conn.php");
// require_once("./db/admin_sequre.php");
require 'vendor/autoload.php';
use Picqer\Barcode\BarcodeGeneratorPNG;

// Handle AJAX requests
$action = isset($_POST['action']) ? $_POST['action'] : '';

function generateBarcodeImageWithText($barcode, $generator, $temp = false) {
    if (!preg_match('/^\d{13}$/', $barcode)) {
        return null; // Return null for non-13-digit barcodes
    }

    try {
        $barcode_image = $generator->getBarcode($barcode, $generator::TYPE_EAN_13, 3, 100);
        $img = imagecreatefromstring($barcode_image);
        $width = imagesx($img);
        $height = imagesy($img);

        $padding = 20;
        $new_height = $height + 30 + $padding;
        $new_width = $width + ($padding * 2);
        $new_img = imagecreatetruecolor($new_width, $new_height);

        $white = imagecolorallocate($new_img, 255, 255, 255);
        $black = imagecolorallocate($new_img, 0, 0, 0);
        imagefill($new_img, 0, 0, $white);

        imagecopy($new_img, $img, $padding, $padding, 0, 0, $width, $height);

        $font = './dashboard-source/assets/fonts/arial.ttf';
        if (!file_exists($font)) {
            throw new Exception('Font file not found: ' . $font);
        }

        $font_size = 12;
        $text = $barcode;
        $text_box = imagettfbbox($font_size, 0, $font, $text);
        $text_width = $text_box[2] - $text_box[0];
        $text_x = ($new_width - $text_width) / 2;
        $text_y = $padding + $height + 20;

        imagettftext($new_img, $font_size, 0, $text_x, $text_y, $black, $font, $text);

        $folder = $temp ? 'uploads/temp_barcodes' : 'uploads/barcodes';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $barcode_file = "$folder/$barcode.png";
        if (!is_writable(dirname($barcode_file))) {
            throw new Exception('Cannot write to directory: ' . dirname($barcode_file));
        }

        imagepng($new_img, $barcode_file);
        chmod($barcode_file, 0644);

        imagedestroy($img);
        imagedestroy($new_img);

        return $barcode_file;
    } catch (Exception $e) {
        error_log('Barcode image generation failed: ' . $e->getMessage());
        return null;
    }
}

if ($action == 'check_short_name') {
    $short_name = trim($_POST['product_shot_name'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');

    $sql = "SELECT COUNT(*) as count FROM product_master WHERE product_shot_name = ?";
    $params = [$short_name];
    $types = 's';

    if ($product_id) {
        $sql .= " AND product_id != ?";
        $params[] = $product_id;
        $types .= 'i';
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    echo json_encode(['exists' => $row['count'] > 0]);
    exit;
}


    
// if ($action == 'fetch_products') {
//     $offset = max(0, (int)($_POST['offset'] ?? 0));
//     $limit  = 20;

//     $product_name        = trim($_POST['product_name']        ?? '');
//     $product_shot_name   = trim($_POST['product_shot_name']   ?? '');
//     $product_category_id = $_POST['product_category_id'] ?? '';
//     $barcode_search      = trim($_POST['barcode_search']      ?? '');

//     // ==============================================
//     // STEP 1: Get only 20 product IDs (super fast)
//     // ==============================================
//     $idSql  = "SELECT pm.product_id FROM product_master pm";
//     $where  = [];
//     $params = [];
//     $types  = '';

//     // Name search - fast LIKE (no LOWER(REPLACE) killer)
//     if ($product_name !== '') {
//         $words = array_filter(explode(' ', preg_replace('/\s+/', ' ', $product_name)));
//         $likes = [];
//         foreach ($words as $w) {
//             $likes[] = "pm.product_name LIKE ?";
//             $params[] = "%$w%";
//             $types .= 's';
//         }
//         $where[] = '(' . implode(' OR ', $likes) . ')';
//     }

//     // Short name search
//     if ($product_shot_name !== '') {
//         $words = array_filter(explode(' ', preg_replace('/\s+/', ' ', $product_shot_name)));
//         $likes = [];
//         foreach ($words as $w) {
//             $likes[] = "pm.product_shot_name LIKE ?";
//             $params[] = "%$w%";
//             $types .= 's';
//         }
//         $where[] = '(' . implode(' OR ', $likes) . ')';
//     }

//     // Category
//     if ($product_category_id !== '' && is_numeric($product_category_id)) {
//         $where[] = "pm.product_category_id = ?";
//         $params[] = (int)$product_category_id;
//         $types .= 'i';
//     }

//     // Barcode - JOIN is 10x faster than EXISTS
//     if ($barcode_search !== '') {
//         $idSql .= " INNER JOIN product_barcode_master pb 
//                     ON pb.product_id = pm.product_id 
//                   AND pb.product_barcode_no = ?";
//         $params[] = $barcode_search;
//         $types .= 's';
//     }

//     if ($where) {
//         $idSql .= " WHERE " . implode(' AND ', $where);
//     }

//     $idSql .= " GROUP BY pm.product_id ORDER BY pm.product_name LIMIT ?, ?";
//     $params[] = $offset;
//     $params[] = $limit;
//     $types .= 'ii';

//     $stmt = mysqli_prepare($conn, $idSql);
//     if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
//     mysqli_stmt_execute($stmt);
//     $idResult = mysqli_stmt_get_result($stmt);

//     $productIds = [];
//     while ($row = mysqli_fetch_assoc($idResult)) {
//         $productIds[] = (int)$row['product_id'];
//     }

//     // No results? Exit fast
//     if (empty($productIds)) {
//         echo "<tr><td colspan='9' class='text-center'>No records found</td></tr>";
//         exit;
//     }

//     // ==============================================
//     // STEP 2: Fetch full data ONLY for these 20 products
//     // ==============================================
//     $placeholders = str_repeat('?,', count($productIds) - 1) . '?';

//     $sql = "SELECT 
//                 pm.product_id,
//                 pm.product_name,
//                 pm.product_shot_name,
//                 pm.product_mrp,
//                 pm.whole_sale_price,
//                 pm.product_category_id,
//                 pm.hot_item,
//                 pm.update_datetime,
//                 COALESCE(pc.product_category_name, 'Not Updated') AS product_category_name,

//                 GROUP_CONCAT(
//                     CONCAT(
//                         COALESCE(um.unit_name, '—'),
//                         '||',
//                         COALESCE(FORMAT(COALESCE(pupm.new_purchas_price,0),2),'0.00'),
//                         '||',
//                         COALESCE(FORMAT(COALESCE(pupm.sale_price,0),2),'0.00')
//                     ) ORDER BY um.unit_name SEPARATOR '|||'
//                 ) AS unit_data,

//                 (SELECT COUNT(*) FROM product_barcode_master pb2 WHERE pb2.product_id = pm.product_id) AS barcode_count,

//                 EXISTS(SELECT 1 FROM stock_report_details s WHERE s.product_id = pm.product_id) AS referenced_in_stock_report,
//                 EXISTS(SELECT 1 FROM invoice_items ii WHERE ii.product_id = pm.product_id) AS referenced_in_invoice_items

//             FROM product_master pm
//             LEFT JOIN product_category pc ON pc.product_category_id = pm.product_category_id
//             LEFT JOIN product_unit_price_master pupm ON pupm.product_id = pm.product_id
//             LEFT JOIN unit_master um ON um.unit_id = pupm.unit_id
//             WHERE pm.product_id IN ($placeholders)
//             GROUP BY pm.product_id
//             ORDER BY pm.product_name";

//     $stmt = mysqli_prepare($conn, $sql);
//     mysqli_stmt_bind_param($stmt, str_repeat('i', count($productIds)), ...$productIds);
//     mysqli_stmt_execute($stmt);
//     $query = mysqli_stmt_get_result($stmt);

//     // ==============================================
//     // STEP 3: Build HTML (your exact design + delete protection)
//     // ==============================================
//     $output = '';
//     $product_index = $offset; // correct odd/even on pagination

//     while ($row = mysqli_fetch_assoc($query)) {
//         $product_index++;

//         $product_id            = $row['product_id'];
//         $product_name          = $row['product_name'];
//         $product_shot_name     = $row['product_shot_name'];
//         $product_category_name = $row['product_category_name'];
//         $product_mrp           = number_format((float)$row['product_mrp'], 2);
//         $whole_sale_price      = number_format((float)$row['whole_sale_price'], 2);
//         $update_datetime       = $row['update_datetime'] ? date('d/m/y h:i A', strtotime($row['update_datetime'])) : '';
//         $barcode_genarated     = $row['barcode_count'] > 0 ? "generated_barcode_scanner.png" : "not_generated_barcode_scanner.png";
//         $category_class        = ($product_category_name === 'Not Updated') ? 'text-danger' : '';

//         // Unit data
//         $units = [];
//         if (!empty($row['unit_data'])) {
//             foreach (explode('|||', $row['unit_data']) as $uRow) {
//                 if ($uRow === '') continue;
//                 $p = explode('||', $uRow);
//                 $units[] = [
//                     'unit_name'  => $p[0] ?? '—',
//                     'new_price'  => $p[1] ?? '0.00',
//                     'sale_price' => $p[2] ?? '0.00',
//                 ];
//             }
//         }
//         if (empty($units)) {
//             $units[] = ['unit_name' => '—', 'new_price' => '—', 'sale_price' => '—'];
//         }

//         $rowspan = count($units);
//         $first   = true;

//         // Delete protection logic
//         $in_stock   = (bool)$row['referenced_in_stock_report'];
//         $in_invoice = (bool)$row['referenced_in_invoice_items'];
//         $is_referenced = $in_stock || $in_invoice;

//         if ($is_referenced) {
//             $reasons = [];
//             if ($in_stock)   $reasons[] = "stock report";
//             if ($in_invoice) $reasons[] = "invoice";
//             $reason_text = htmlspecialchars(implode(' & ', $reasons));
//             $delete_button_html = "<button type='button' style='border:none;background:transparent;opacity:0.4;cursor:not-allowed;' 
//                                         title='Cannot delete — used in {$reason_text}'>
//                                       <img src='dashboard-source/assets/img/delete.png' style='width:25px;filter:grayscale(1);'>
//                                   </button>";
//         } else {
//             $delete_button_html = "<button style='border:none;background:transparent;' type='submit' name='delete' 
//                                         onclick='return confirm(\"Are you sure you want to delete this product?\");' title='Delete'>
//                                       <img src='dashboard-source/assets/img/delete.png' style='width:25px;'>
//                                   </button>";
//         }

//         foreach ($units as $idx => $u) {
//             $bgColor = ($product_index % 2 === 1) ? "#E4E4E4FF" : (($idx % 2 == 0) ? "#F9F9F9" : "#EDEDED");
//             $unitSky = ($rowspan > 1) ? (($idx % 2 == 0) ? '#8ED8F8' : '#B8E9FF') : $bgColor;

//             $output .= "<tr style='background-color:{$bgColor};'>";

//             if ($first) {
//                 $output .= "
//                     <td rowspan='{$rowspan}' class='text-center'>
//                         <a href='product_barcode_master.php?product_id={$product_id}'>
//                             <img src='dashboard-source/assets/img/{$barcode_genarated}' style='width:25px;'>
//                         </a>
//                     </td>
//                     <td rowspan='{$rowspan}'><b>{$product_name} == ({$product_shot_name})</b></td>
//                     <td rowspan='{$rowspan}' class='text-left {$category_class}'><b>{$product_category_name}</b></td>
//                     <td rowspan='{$rowspan}' class='text-right'><b>{$product_mrp}</b></td>
//                     <td rowspan='{$rowspan}' class='text-right'><b>{$whole_sale_price}</b></td>";
//             }

//             $output .= "
//                 <td class='text-left' style='background-color:{$unitSky}'><b>{$u['unit_name']}</b></td>
//                 <td class='text-right' style='background-color:{$unitSky}'><b>{$u['new_price']}</b></td>
//                 <td class='text-right' style='background-color:{$unitSky}'><b>{$u['sale_price']}</b></td>";

//             if ($first) {
//                 $output .= "
//                     <td rowspan='{$rowspan}' class='text-right'>
//                         <form class='delete-form d-flex justify-content-end' method='post'>
//                             <input type='hidden' name='product_id' value='{$product_id}'>
//                             <div class='d-flex'>
//                                 <div>
//                                     <button type='button' style='border:none;background:transparent;' data-toggle='tooltip' title='Last Update - {$update_datetime}'>
//                                         <img src='dashboard-source/assets/img/info.png' style='width:25px;'>
//                                     </button>
//                                 </div>
//                                 <div>
//                                     <a href='product_master.php?xedit=1&product_id={$product_id}' title='Update'>
//                                         <img src='dashboard-source/assets/img/pencil.png' style='width:25px;'>
//                                     </a>
//                                 </div>
//                                 <div>{$delete_button_html}</div>
//                             </div>
//                         </form>
//                     </td>";
//                 $first = false;
//             }
//             $output .= "</tr>";
//         }
//     }

//     echo $output ?: "<tr><td colspan='9' class='text-center'>No records found</td></tr>";
//     exit;
// }


if ($action == 'fetch_products') {
    $offset = max(0, (int)($_POST['offset'] ?? 0));
    $limit  = 20;

    $name        = trim($_POST['product_name']      ?? '');
    $shot        = trim($_POST['product_shot_name'] ?? '');
    $cat         = $_POST['product_category_id']    ?? '';
    $barcode     = trim($_POST['barcode_search']    ?? '');

    // =======================================================
    // STEP 1: Get ONLY 20 product IDs — lightning fast query
    // =======================================================
    $sql = "SELECT SQL_CALC_FOUND_ROWS pm.product_id
            FROM product_master pm
            WHERE 1=1";

    $params = [];
    $types  = '';

    if ($name !== '') {
        $words = preg_split('/\s+/', $name);
        foreach ($words as $w) {
            if ($w === '') continue;
            $sql .= " AND pm.product_name LIKE ?";
            $params[] = "%$w%";
            $types .= 's';
        }
    }

    if ($shot !== '') {
        $words = preg_split('/\s+/', $shot);
        foreach ($words as $w) {
            if ($w === '') continue;
            $sql .= " AND pm.product_shot_name LIKE ?";
            $params[] = "%$w%";
            $types .= 's';
        }
    }

    if ($cat !== '' && is_numeric($cat)) {
        $sql .= " AND pm.product_category_id = ?";
        $params[] = (int)$cat;
        $types .= 'i';
    }

    if ($barcode !== '') {
        $sql .= " AND EXISTS (
                    SELECT 1 FROM product_barcode_master b 
                    WHERE b.product_id = pm.product_id 
                      AND b.product_barcode_no = ?
                 )";
        $params[] = $barcode;
        $types .= 's';
    }

    $sql .= " ORDER BY pm.product_name LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    $types .= 'ii';

    $stmt = mysqli_prepare($conn, $sql);
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $productIds = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $productIds[] = (int)$r['product_id'];
    }

    // No products? Exit instantly
    if (empty($productIds)) {
        echo "<tr><td colspan='9' class='text-center'>No records found</td></tr>";
        exit;
    }

    // =======================================================
    // STEP 2: ONE SINGLE FAST QUERY for ALL needed data (20 rows only!)
    // =======================================================
    $idsPlaceholders = implode(',', $productIds);  // Safe because we control the IDs

    $sql = "SELECT 
                pm.product_id,
                pm.product_name,
                pm.product_shot_name,
                pm.product_mrp,
                pm.whole_sale_price,
                COALESCE(pc.product_category_name, 'Not Updated') AS product_category_name,
                pm.update_datetime,

                GROUP_CONCAT(
                    CONCAT_WS('||',
                        COALESCE(um.unit_name, '—'),
                        COALESCE(FORMAT(pupm.new_purchas_price,2), '0.00'),
                        COALESCE(FORMAT(pupm.sale_price,2), '0.00')
                    ) ORDER BY um.unit_name SEPARATOR '|||'
                ) AS unit_data,

                COALESCE((
                    SELECT COUNT(*) FROM product_barcode_master b 
                    WHERE b.product_id = pm.product_id
                ), 0) AS barcode_count,

                COALESCE((
                    SELECT 1 FROM stock_report_details s 
                    WHERE s.product_id = pm.product_id LIMIT 1
                ), 0) AS in_stock,

                COALESCE((
                    SELECT 1 FROM invoice_items i 
                    WHERE i.product_id = pm.product_id LIMIT 1
                ), 0) AS in_invoice

            FROM product_master pm
            LEFT JOIN product_category pc ON pc.product_category_id = pm.product_category_id
            LEFT JOIN product_unit_price_master pupm ON pupm.product_id = pm.product_id
            LEFT JOIN unit_master um ON um.unit_id = pupm.unit_id
            WHERE pm.product_id IN ($idsPlaceholders)
            GROUP BY pm.product_id
            ORDER BY pm.product_name";

    $query = mysqli_query($conn, $sql);  // Direct query — only 20 rows → super fast & safe

    // =======================================================
    // STEP 3: Output HTML (same look, blazing fast)
    // =======================================================
    $output = '';
    $idx = $offset;

    while ($row = mysqli_fetch_assoc($query)) {
        $idx++;
        $pid = $row['product_id'];

        $units = [];
        if ($row['unit_data']) {
            foreach (explode('|||', $row['unit_data']) as $part) {
                if (!$part) continue;
                $p = explode('||', $part);
                $units[] = [
                    'unit' => $p[0] ?? '—',
                    'buy'  => $p[1] ?? '0.00',
                    'sell' => $p[2] ?? '0.00'
                ];
            }
        }
        if (!$units) $units[] = ['unit'=>'—','buy'=>'—','sell'=>'—'];

        $rowspan = count($units);
        $first = true;

        $mrp = number_format((float)$row['product_mrp'], 2);
        $ws  = number_format((float)$row['whole_sale_price'], 2);
        $catClass = $row['product_category_name'] === 'Not Updated' ? 'text-danger' : '';
        $update = $row['update_datetime'] ? date('d/m/y h:i A', strtotime($row['update_datetime'])) : '';
        $barcodeImg = $row['barcode_count'] > 0 ? 'generated_barcode_scanner.png' : 'not_generated_barcode_scanner.png';

        $cannotDelete = $row['in_stock'] || $row['in_invoice'];
        $reason = [];
        if ($row['in_stock'])  $reason[] = 'stock report';
        if ($row['in_invoice']) $reason[] = 'invoice';
        $reasonText = htmlspecialchars(implode(' & ', $reason));

        if ($cannotDelete) {
            $deleteBtn = "<button type='submit' name='delete' disabled
                                style='border:none;background:transparent;opacity:0.4;cursor:not-allowed;'
                                onclick='return false;'
                                title='Cannot delete — used in $reasonText'>
                            <img src='dashboard-source/assets/img/delete.png' style='width:25px;filter:grayscale(1);'>
                        </button>";
        } else {
            $deleteBtn = "<button type='submit' name='delete'
                                style='border:none;background:transparent;'
                                onclick='return confirm(\"Are you sure to delete?\");'
                                title='Delete'>
                            <img src='dashboard-source/assets/img/delete.png' style='width:25px;'>
                        </button>";
        }
        foreach ($units as $i => $u) {
            $bg     = $idx % 2 ? '#E4E4E4FF' : ($i%2 ? '#EDEDED' : '#F9F9F9');
            $sky    = $rowspan > 1 ? ($i%2 ? '#B8E9FF' : '#8ED8F8') : $bg;

            $output .= "<tr style='background:$bg'>";

            if ($first) {
                $output .= "
                    <td rowspan='$rowspan' class='text-center'>
                        <a href='product_barcode_master.php?product_id=$pid'>
                            <img src='dashboard-source/assets/img/$barcodeImg' style='width:25px'>
                        </a>
                    </td>
                    <td rowspan='$rowspan'><b>{$row['product_name']} == ({$row['product_shot_name']})</b></td>
                    <td rowspan='$rowspan' class='$catClass'><b>{$row['product_category_name']}</b></td>
                    <td rowspan='$rowspan' class='text-right'><b>$mrp</b></td>
                    <td rowspan='$rowspan' class='text-right'><b>$ws</b></td>";
            }

            $output .= "
                <td style='background:$sky'><b>{$u['unit']}</b></td>
                <td class='text-right' style='background:$sky'><b>{$u['buy']}</b></td>
                <td class='text-right' style='background:$sky'><b>{$u['sell']}</b></td>";

            if ($first) {
                $output .= "
                    <td rowspan='$rowspan' class='text-right'>
                        <form class='delete-form d-flex justify-content-end' method='post'>
                            <input type='hidden' name='product_id' value='$pid'>
                            <div class='d-flex gap-2'>
                                <button type='button' style='border:none;background:transparent' title='Last Update - $update'>
                                    <img src='dashboard-source/assets/img/info.png' style='width:25px'>
                                </button>
                                <a href='product_master.php?xedit=1&product_id=$pid'>
                                    <img src='dashboard-source/assets/img/pencil.png' style='width:25px'>
                                </a>
                                $deleteBtn
                            </div>
                        </form>
                    </td>";
                $first = false;
            }
            $output .= "</tr>";
        }
    }

    echo $output ?: "<tr><td colspan='9' class='text-center'>No records found</td></tr>";
    exit;
}

if ($action == 'insert') {
    // -----------------
    // Basic product fields
    // -----------------
    $product_name = trim($_POST['product_name'] ?? '');
    $product_shot_name = trim($_POST['product_shot_name'] ?? '');
    // Keep category as string/int depending on your schema; cast to int if needed:
    $product_category_id = trim($_POST['product_category_id'] ?? '');
    $hot_item = trim($_POST['hot_item'] ?? 'NO');

    // Keep these as strings first; we'll normalize to floats for binding
    $product_mrp = trim($_POST['product_mrp'] ?? '');
    $whole_sale_price = trim($_POST['whole_sale_price'] ?? '');

    // -----------------
    // Multiple unit rows (consistent names)
    // -----------------
    $unit_ids            = isset($_POST['unit_id']) ? $_POST['unit_id'] : [];
    $new_purchase_prices = isset($_POST['new_purchas_price']) ? $_POST['new_purchas_price'] : [];
    $sales_prices        = isset($_POST['sales_price']) ? $_POST['sales_price'] : [];

    // -----------------
    // Barcodes
    // -----------------
    $product_barcodes = isset($_POST['product_barcodes']) ? array_filter(array_map('trim', $_POST['product_barcodes'])) : [];
    $is_generated = isset($_POST['is_generated']) ? array_map('intval', $_POST['is_generated']) : array_fill(0, count($product_barcodes), 0);

    // -----------------
    // Quick debug logging (optional) - comment out in production
    // -----------------
    // error_log('POST unit_id: ' . print_r($_POST['unit_id'] ?? [], true));
    // error_log('POST new_purchas_price: ' . print_r($_POST['new_purchas_price'] ?? [], true));
    // error_log('POST sales_price: ' . print_r($_POST['sales_price'] ?? [], true));

    // -----------------
    // Validate required fields
    // -----------------
    $missing = [];
    if ($product_name === '') $missing[] = 'product_name';
    if ($product_shot_name === '') $missing[] = 'product_shot_name';

    // Ensure at least one unit row has both unit_id and sales_price
    $hasValidUnitPair = false;
    foreach ($unit_ids as $idx => $uid_raw) {
        $uid = trim($uid_raw);
        $sp  = isset($sales_prices[$idx]) ? trim($sales_prices[$idx]) : '';
        if ($uid !== '' && $sp !== '') { $hasValidUnitPair = true; break; }
    }
    if (! $hasValidUnitPair) $missing[] = 'unit_id/sales_price';

    if (!empty($missing)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Required fields are missing',
            'missing' => $missing
        ]);
        exit;
    }

    // -----------------
    // Build and normalize unit rows
    // -----------------
    $unit_rows = [];
    $normalize_number = function($v) {
        $v = trim($v);
        $v = str_replace(',', '.', $v);                // allow comma decimal
        $v = preg_replace('/[^\d\.\-]/', '', $v);     // remove currency symbols/spaces
        return $v;
    };

    foreach ($unit_ids as $idx => $unit_id_raw) {
        $unit_id = trim($unit_id_raw);
        // correctly reference POST array
        $new_purchase_val  = isset($new_purchase_prices[$idx]) ? trim($new_purchase_prices[$idx]) : '';
        $sale_price_val    = isset($sales_prices[$idx]) ? trim($sales_prices[$idx]) : '';

        // Skip totally empty rows
        if ($unit_id === '' && $new_purchase_val === '' && $sale_price_val === '') continue;

        // Required per-row
        if ($unit_id === '' || $sale_price_val === '') {
            echo json_encode(['status' => 'error', 'message' => 'Unit and Sales Price are required for all rows']);
            exit;
        }

        $norm_purchase = ($new_purchase_val === '' ? null : $normalize_number($new_purchase_val));
        $norm_sale     = $normalize_number($sale_price_val);

        // Validate numeric
        if ($norm_purchase !== null && $norm_purchase !== '' && !is_numeric($norm_purchase)) {
            echo json_encode(['status' => 'error', 'message' => "Invalid purchase price for unit index $idx", 'value' => $new_purchase_val]);
            exit;
        }
        if ($norm_sale === '' || !is_numeric($norm_sale)) {
            echo json_encode(['status' => 'error', 'message' => "Invalid sale price for unit index $idx", 'value' => $sale_price_val]);
            exit;
        }

        $unit_rows[] = [
            'unit_id' => (int)$unit_id,
            'new_purchas_price' => ($norm_purchase === null ? null : $norm_purchase),
            'sale_price' => $norm_sale,
        ];
    }

    if (empty($unit_rows)) {
        echo json_encode(['status' => 'error', 'message' => 'At least one Unit row is required']);
        exit;
    }

    // No duplicate unit ids
    $unit_only_ids = array_column($unit_rows, 'unit_id');
    if (count($unit_only_ids) !== count(array_unique($unit_only_ids))) {
        echo json_encode(['status' => 'error', 'message' => 'Same unit cannot be selected more than once']);
        exit;
    }

    // -----------------
    // Validate short name uniqueness
    // -----------------
    $sql = "SELECT COUNT(*) AS count FROM product_master WHERE product_shot_name = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'DB prepare failed']);
        exit;
    }
    // bind variable
    $psn = $product_shot_name;
    mysqli_stmt_bind_param($stmt, 's', $psn);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    if ($row['count'] > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Short name already exists']);
        exit;
    }

    // -----------------
    // Validate barcodes (uniqueness)
    // -----------------
    $valid_barcodes = [];
    foreach ($product_barcodes as $index => $barcode_raw) {
        $barcode = trim($barcode_raw);
        if ($barcode !== '' && preg_match('/^\d{1,16}$/', $barcode)) {
            $sql = "SELECT COUNT(*) as count FROM product_barcode_master WHERE product_barcode_no = ?";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                echo json_encode(['status' => 'error', 'message' => 'DB prepare failed']);
                exit;
            }
            $barcode_param = $barcode;
            mysqli_stmt_bind_param($stmt, 's', $barcode_param);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($row['count'] == 0) {
                $valid_barcodes[] = [
                    'barcode' => $barcode,
                    'is_generated' => isset($is_generated[$index]) ? $is_generated[$index] : 0
                ];
            } else {
                echo json_encode(['status' => 'error', 'message' => "Barcode $barcode already exists"]);
                exit;
            }
        }
    }

    // -----------------
    // Start transaction & inserts
    // -----------------
    mysqli_begin_transaction($conn);

    try {
        // --- Insert product_master
        $sql = "INSERT INTO product_master 
                    (`product_name`, `product_shot_name`, `product_category_id`, `hot_item`, `product_mrp`, `whole_sale_price`)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) throw new Exception('Prepare failed (product_master): ' . mysqli_error($conn));

        // bind only variables (no expressions)
        $product_name_v = $product_name;
        $product_shot_name_v = $product_shot_name;
        $product_category_id_v = $product_category_id;
        $hot_item_v = $hot_item;

        // prepare numeric defaults as variables so bind_param gets variables (not expressions)
        $product_mrp_val = ($product_mrp === '' ? 0.00 : (float)$product_mrp);
        $whole_sale_price_val = ($whole_sale_price === '' ? 0.00 : (float)$whole_sale_price);

        mysqli_stmt_bind_param(
            $stmt,
            'ssisdd',
            $product_name_v,
            $product_shot_name_v,
            $product_category_id_v,
            $hot_item_v,
            $product_mrp_val,
            $whole_sale_price_val
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Insert product failed: ' . mysqli_error($conn));
        }
        $product_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // --- Insert product_unit_price_master
        $sql = "INSERT INTO product_unit_price_master 
                    (`product_id`, `unit_id`, `new_purchas_price`, `sale_price`)
                VALUES (?, ?, ?, ?)";
        $stmt_unit = mysqli_prepare($conn, $sql);
        if (!$stmt_unit) throw new Exception('Prepare failed (product_unit_price_master): ' . mysqli_error($conn));

        foreach ($unit_rows as $urow) {
            $uid = (int)$urow['unit_id'];

            // normalize purchase price: use 0.00 fallback to avoid DB null errors
            if (!isset($urow['new_purchas_price']) || $urow['new_purchas_price'] === '' || $urow['new_purchas_price'] === null) {
                $new_purchase_price_val = 0.00;
            } else {
                $new_purchase_price_val = (float)$urow['new_purchas_price'];
            }

            $sale_price_val = (float)$urow['sale_price'];

            // bind variables (important: bind_param requires variables)
            $bind_product_id = $product_id;
            $bind_unit_id = $uid;

            mysqli_stmt_bind_param($stmt_unit, 'iidd', $bind_product_id, $bind_unit_id, $new_purchase_price_val, $sale_price_val);

            if (!mysqli_stmt_execute($stmt_unit)) {
                throw new Exception('Insert unit price failed: ' . mysqli_error($conn));
            }
        }
        mysqli_stmt_close($stmt_unit);

        // --- Insert barcodes and handle images
        $generator = new BarcodeGeneratorPNG();
        foreach ($valid_barcodes as $item) {
            $barcode = $item['barcode'];
            $is_gen = $item['is_generated'];

            $sql = "INSERT INTO product_barcode_master (product_id, product_barcode_no) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) throw new Exception('Prepare failed (barcode insert): ' . mysqli_error($conn));

            $bind_product_id = $product_id;
            $bind_barcode = $barcode;
            mysqli_stmt_bind_param($stmt, 'is', $bind_product_id, $bind_barcode);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Insert barcode failed: ' . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt);

            if ($is_gen && preg_match('/^\d{13}$/', $barcode)) {
                $temp_file = "uploads/temp_barcodes/$barcode.png";
                $perm_file = "uploads/barcodes/$barcode.png";
                if (file_exists($temp_file)) {
                    if (!is_dir('uploads/barcodes')) {
                        mkdir('uploads/barcodes', 0755, true);
                    }
                    if (!rename($temp_file, $perm_file)) {
                        throw new Exception('Failed to move barcode image');
                    }
                    chmod($perm_file, 0644);
                } else {
                    // Regenerate barcode image if not found in temp
                    $barcode_file = generateBarcodeImageWithText($barcode, $generator, false);
                    if ($barcode_file === null) {
                        throw new Exception('Failed to generate barcode image');
                    }
                }
            }
        }

        // Commit
        mysqli_commit($conn);

        echo json_encode([
            'status' => 'success',
            'message' => 'New product and barcodes added successfully',
            'data' => ['product_id' => $product_id]
        ]);
    } catch (Exception $e) {
        // Rollback
        mysqli_rollback($conn);

        // cleanup any temp barcode images we may have generated
        foreach ($valid_barcodes as $item) {
            if ($item['is_generated']) {
                $temp_file = "uploads/temp_barcodes/{$item['barcode']}.png";
                if (file_exists($temp_file) && is_writable($temp_file)) @unlink($temp_file);
            }
        }

        error_log('Insert failed: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed: ' . $e->getMessage()]);
    }

    exit;
}


if ($action == 'update') {
    $update_datetime = date('Y-m-d H:i:s');
    $product_id = intval($_POST['product_id']);

    // Basic product fields
    $product_name        = trim($_POST['product_name']);
    $product_shot_name   = trim($_POST['product_shot_name']);
    $product_category_id = ($_POST['product_category_id'] != '' ? intval($_POST['product_category_id']) : null);
    $hot_item            = trim($_POST['hot_item'] ?? 'NO');
    $product_mrp         = trim($_POST['product_mrp']);
    $whole_sale_price    = trim($_POST['whole_sale_price']);

    // Multiple unit-price rows (arrays)
    $unit_ids           = $_POST['unit_id'] ?? [];
    $new_purchas_prices = $_POST['new_purchas_price'] ?? [];  // <-- keep as array
    $sales_prices       = $_POST['sales_price'] ?? [];

    // Build cleaned unit entries
    $unit_rows = [];
    foreach ($unit_ids as $idx => $unit_id) {
        $unit_id   = trim($unit_id);
        $new_price = isset($new_purchas_prices[$idx]) ? trim($new_purchas_prices[$idx]) : '';
        $sale_price = isset($sales_prices[$idx]) ? trim($sales_prices[$idx]) : '';

        // Ignore completely blank rows (all 3 empty)
        if ($unit_id === '' && $new_price === '' && $sale_price === '') {
            continue;
        }

        // All 3 must be filled; prevent NULL in DB
        if ($unit_id === '' || $new_price === '' || $sale_price === '') {
            echo json_encode(['status' => 'error', 'message' => 'Unit, New Price & Sales Price required in all rows']);
            exit;
        }

        $unit_rows[] = [
            'unit_id'           => intval($unit_id),
            'new_purchas_price' => $new_price,    // never null now
            'sale_price'        => $sale_price,
        ];
    }

    if (empty($unit_rows)) {
        echo json_encode(['status' => 'error', 'message' => 'At least one Unit row is required']);
        exit;
    }


    // Short name unique check
    $sql  = "SELECT COUNT(*) AS cnt FROM product_master 
             WHERE product_shot_name = ? AND product_id != ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $product_shot_name, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row['cnt'] > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Short name already exists']);
        mysqli_stmt_close($stmt);
        exit;
    }
    mysqli_stmt_close($stmt);

    mysqli_begin_transaction($conn);

    try {

        // 1) Update product_master table
        $sql = "UPDATE product_master SET 
                    product_name = ?, 
                    product_shot_name = ?, 
                    product_category_id = ?, 
                    hot_item = ?,
                    product_mrp = ?, 
                    whole_sale_price = ?,
                    update_datetime = ?
                WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt, 'ssisddsi',
            $product_name,
            $product_shot_name,
            $product_category_id,
            $hot_item,
            $product_mrp,
            $whole_sale_price,
            $update_datetime,
            $product_id
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);

        // 2) Delete old unit rows
        $sql = "DELETE FROM product_unit_price_master WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // 3) Insert updated unit rows
        // IMPORTANT: column name must match your table schema
        // If your column is `new_price`, change it here.
        $sql = "INSERT INTO product_unit_price_master 
                    (product_id, unit_id, new_purchas_price, sale_price)
                VALUES (?, ?, ?, ?)";
        $stmt_unit = mysqli_prepare($conn, $sql);

        foreach ($unit_rows as $u) {
            mysqli_stmt_bind_param(
                $stmt_unit, 'iiss',
                $product_id,
                $u['unit_id'],
                $u['new_purchas_price'],
                $u['sale_price']
            );
            if (!mysqli_stmt_execute($stmt_unit)) {
                throw new Exception(mysqli_error($conn));
            }
        }
        mysqli_stmt_close($stmt_unit);

        mysqli_commit($conn);

        echo json_encode([
            'status' => 'success',
            'message' => 'Product updated successfully',
            'product_id' => $product_id
        ]);

    } catch (Exception $err) {
        mysqli_rollback($conn);
        echo json_encode([
            'status' => 'error',
            'message' => "Update failed: " . $err->getMessage()
        ]);
    }

    exit;
}


if ($action == 'delete') {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    if ($product_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product ID']);
        exit;
    }

    mysqli_begin_transaction($conn);

    try {
        // 1) Get barcodes for this product (to delete images)
        $sql  = "SELECT product_barcode_no FROM product_barcode_master WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new Exception('Prepare failed (select barcodes): ' . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $barcodes = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $barcodes[] = $row['product_barcode_no'];
        }
        mysqli_stmt_close($stmt);

        // 2) Delete barcode rows
        if (!empty($barcodes)) {
            $sql  = "DELETE FROM product_barcode_master WHERE product_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                throw new Exception('Prepare failed (delete barcodes): ' . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt, 'i', $product_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Delete barcodes failed: ' . mysqli_error($conn));
            }
            mysqli_stmt_close($stmt);
        }

        // 3) Delete unit price rows from product_unit_price_master
        $sql  = "DELETE FROM product_unit_price_master WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new Exception('Prepare failed (delete unit prices): ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Delete unit prices failed: ' . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);

        // 4) Delete product from product_master
        $sql  = "DELETE FROM product_master WHERE product_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new Exception('Prepare failed (delete product): ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, 'i', $product_id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Delete product failed: ' . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);

        // 5) Commit DB operations
        mysqli_commit($conn);

        // 6) Delete barcode images from disk (outside transaction)
        if (!empty($barcodes)) {
            foreach ($barcodes as $barcode) {
                $barcode_file = "uploads/barcodes/$barcode.png";
                if (file_exists($barcode_file)) {
                    @unlink($barcode_file); // suppress warning if fails
                }
            }
        }

        echo json_encode(['status' => 'success', 'message' => 'Successfully deleted']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        error_log('Delete failed: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed: ' . $e->getMessage()]);
    }

    exit;
}

?>