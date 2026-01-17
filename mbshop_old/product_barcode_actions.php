<?php
include_once("./db/conn.php");
require_once("./db/admin_sequre.php");
require 'vendor/autoload.php';
use Picqer\Barcode\BarcodeGeneratorPNG;

// Handle AJAX requests
$action = isset($_POST['action']) ? $_POST['action'] : '';

function clearTempBarcodes($folder) {
    if (is_dir($folder)) {
        foreach (glob($folder . '/*.png') as $file) {
            if (is_file($file) && is_writable($file)) {
                unlink($file);
            }
        }
    }
}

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

if ($action == 'check_barcode') {
    $barcode = trim($_POST['product_barcode_no'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');
    $is_generated = isset($_POST['is_generated']) && $_POST['is_generated'] == 1;

    if ($barcode !== '' && !preg_match('/^\d{1,16}$/', $barcode)) {
        echo json_encode(['exists' => false, 'error' => 'Invalid barcode: Must be 1 to 16 digits']);
        exit;
    }

    $sql = "SELECT COUNT(*) as count FROM product_barcode_master WHERE product_barcode_no = ?";
    $params = [$barcode];
    $types = 's';

    if ($product_id) {
        $sql .= " AND product_id != ?";
        $params[] = $product_id;
        $types .= 'i';
    }

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['exists' => false, 'error' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    $response = ['exists' => $row['count'] > 0];
    if ($barcode !== '') {
        $perm_file = "uploads/barcodes/$barcode.png";
        if ($response['exists']) {
            $response['barcode_image'] = file_exists($perm_file) ? $perm_file : null;
        } elseif ($is_generated && preg_match('/^\d{13}$/', $barcode)) {
            $temp_file = "uploads/temp_barcodes/$barcode.png";
            if (file_exists($temp_file)) {
                $response['temp_barcode_image'] = $temp_file;
            } else {
                try {
                    $generator = new BarcodeGeneratorPNG();
                    $temp_barcode_image = generateBarcodeImageWithText($barcode, $generator, true);
                    $response['temp_barcode_image'] = $temp_barcode_image;
                } catch (Exception $e) {
                    $response['temp_barcode_image'] = null;
                }
            }
        }
    }

    echo json_encode($response);
    exit;
}

if ($action == 'generate_barcode') {
    $generator = new BarcodeGeneratorPNG();
    $attempts = 0;
    $max_attempts = 10;
    $barcode = '';

    clearTempBarcodes('uploads/temp_barcodes');
    unset($_SESSION['temp_barcode']);

    while ($attempts < $max_attempts) {
        $random_number = sprintf("%012d", mt_rand(100000000000, 999999999999)); // Start from 1xxxx... to avoid leading 0
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += ($i % 2 === 0) ? $random_number[$i] * 1 : $random_number[$i] * 3;
        }
        $check_digit = (10 - ($sum % 10)) % 10;
        $barcode = $random_number . $check_digit;

        $sql = "SELECT COUNT(*) as count FROM product_barcode_master WHERE product_barcode_no = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 's', $barcode);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        if ($row['count'] == 0) {
            $barcode_file = generateBarcodeImageWithText($barcode, $generator, true);
            if ($barcode_file === null) {
                echo json_encode(['status' => 'error', 'message' => 'Failed to generate barcode image']);
                exit;
            }
            $_SESSION['temp_barcode'] = $barcode;
            echo json_encode(['status' => 'success', 'barcode' => $barcode, 'temp_barcode_image' => $barcode_file]);
            exit;
        }
        $attempts++;
    }

    echo json_encode(['status' => 'error', 'message' => 'Failed to generate unique EAN-13 barcode']);
    exit;
}

if ($action == 'cleanup_temp_barcode') {
    $barcode = trim($_POST['barcode'] ?? '');
    if ($barcode !== '') {
        $temp_file = "uploads/temp_barcodes/$barcode.png";
        if (file_exists($temp_file) && is_writable($temp_file)) {
            unlink($temp_file);
        }
        unset($_SESSION['temp_barcode']);
    }
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action == 'insert_barcodes') {
    $product_id = trim($_POST['product_id']);
    $product_barcodes = isset($_POST['product_barcodes']) ? array_filter(array_map('trim', $_POST['product_barcodes'])) : [];
    $is_generated = isset($_POST['is_generated']) ? array_map('intval', $_POST['is_generated']) : array_fill(0, count($product_barcodes), 0);

    $sql = "SELECT COUNT(*) as count FROM product_master WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'i', $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product ID']);
        exit;
    }

    $valid_barcodes = [];
    foreach ($product_barcodes as $index => $barcode) {
        if ($barcode !== '' && preg_match('/^\d{1,16}$/', $barcode)) {
            $sql = "SELECT COUNT(*) as count FROM product_barcode_master WHERE product_barcode_no = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $barcode);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            if ($row['count'] == 0) {
                $valid_barcodes[] = [
                    'barcode' => $barcode,
                    'is_generated' => isset($is_generated[$index]) ? $is_generated[$index] : 0
                ];
            }
        }
    }

    $success = true;
    foreach ($valid_barcodes as $item) {
        $barcode = $item['barcode'];
        $is_gen = $item['is_generated'];
        $sql = "INSERT INTO product_barcode_master (product_id, product_barcode_no) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            $success = false;
            error_log('Prepare failed: ' . mysqli_error($conn));
            break;
        }
        mysqli_stmt_bind_param($stmt, 'is', $product_id, $barcode);
        if (!mysqli_stmt_execute($stmt)) {
            $success = false;
            error_log('Insert failed: ' . mysqli_error($conn));
            break;
        }
        if ($is_gen && preg_match('/^\d{13}$/', $barcode)) {
            $temp_file = "uploads/temp_barcodes/$barcode.png";
            $perm_file = "uploads/barcodes/$barcode.png";
            if (file_exists($temp_file) && is_writable(dirname($perm_file))) {
                if (!is_dir('uploads/barcodes')) {
                    mkdir('uploads/barcodes', 0755, true);
                }
                rename($temp_file, $perm_file);
                chmod($perm_file, 0644);
            }
        }
    }

    if ($success && !empty($valid_barcodes)) {
        echo json_encode(['status' => 'success', 'message' => 'Barcodes added successfully']);
    } else {
        $response = ['status' => 'error', 'message' => 'Failed to add barcodes'];
        if (!empty($valid_barcodes)) {
            $response['message'] .= ': ' . mysqli_error($conn);
        }
        foreach ($valid_barcodes as $item) {
            $temp_file = "uploads/temp_barcodes/{$item['barcode']}.png";
            if ($item['is_generated'] && file_exists($temp_file) && is_writable($temp_file)) {
                unlink($temp_file);
            }
        }
        echo json_encode($response);
    }
    exit;
}

if ($action == 'fetch_barcodes') {
    $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
    $limit = 20;
    $product_id = trim($_POST['product_id']);

    $sql = "SELECT product_barcode_id, product_barcode_no FROM product_barcode_master WHERE product_id = ? ORDER BY product_barcode_id LIMIT ?, ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo "<tr><td colspan='3' class='text-center'>Database error: " . mysqli_error($conn) . "</td></tr>";
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'iii', $product_id, $offset, $limit);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
    
    $output = '';
    $row_count = mysqli_num_rows($query);
    
    if ($row_count > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            $product_barcode_id = $row['product_barcode_id'];
            $product_barcode_no = $row['product_barcode_no'];
            $barcode_image = (preg_match('/^\d{13}$/', $product_barcode_no) && file_exists("uploads/barcodes/$product_barcode_no.png")) ? "uploads/barcodes/$product_barcode_no.png" : "NA";
            $output .= "
                <tr>
                    <td><b>$product_barcode_no</b></td>
                    <td class='text-center'>" . ($barcode_image !== "NA" ? "<img src='$barcode_image' style='max-width:150px; margin-top:5px;'>" : "NA") . "</td>
                    <td class='text-center'>
                        <form class='delete-barcode-form d-flex justify-content-center' method='post' action=''>
                            <input type='hidden' name='product_barcode_id' value='$product_barcode_id' />
                            <button style='border:none; color:#007bff; background:transparent;' type='submit' title='Delete' onclick='return confirm(\"Are you sure you want to delete this barcode?\");'>
                                <img src='dashboard-source/assets/img/delete.png' alt='Delete Icon' style='width:25px;'>
                            </button>
                        </form>
                    </td>
                </tr>";
        }
    } else {
        $output = "<tr><td colspan='3' class='text-center'>No barcodes found</td></tr>";
    }
    
    echo $output;
    exit;
}

if ($action == 'delete_barcode') {
    $product_barcode_id = trim($_POST['product_barcode_id']);
    $sql = "SELECT product_barcode_no FROM product_barcode_master WHERE product_barcode_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'i', $product_barcode_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $barcode = $row['product_barcode_no'];

    $sql = "DELETE FROM product_barcode_master WHERE product_barcode_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'i', $product_barcode_id);
    if (mysqli_stmt_execute($stmt)) {
        $barcode_file = "uploads/barcodes/$barcode.png";
        if (file_exists($barcode_file) && is_writable($barcode_file)) {
            unlink($barcode_file);
        }
        echo json_encode(['status' => 'success', 'message' => 'Barcode deleted successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed: ' . mysqli_error($conn)]);
    }
    exit;
}
?>