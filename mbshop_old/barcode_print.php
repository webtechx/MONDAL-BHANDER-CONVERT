<?php
require_once("./db/admin_sequre.php");

// Use POST data only
if (!isset($_POST['selectedProducts']) || empty($_POST['selectedProducts'])) {
    die('No barcodes selected for printing.');
}
$selectedProducts = json_decode($_POST['selectedProducts'], true);
if (empty($selectedProducts)) {
    die('Invalid barcode data.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Barcodes</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .print_page {
            width: 210mm;
            height: 148.5mm; /* A5 size */
            box-sizing: border-box;
            padding: 15px;
            /* border: 1px solid red; */
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* 4 columns */
            grid-template-rows: repeat(5, 1fr); /* 5 rows */
            gap: 1mm;
            page-break-after: always;
        }
        .print_page:last-child {
            page-break-after: auto;
        }
        .barcode-item {
            width: 48.29mm;
            height: 24.93mm;
            text-align: center;
            position: relative;
            outline: 0.2mm dashed black;
            outline-offset: 0.7mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .barcode-item img {
            width: 48mm;
            height: auto;
            max-height: 20mm;
        }
        .barcode-item p {
            margin: 0.5px 0 0 0;
            font-size: 10px;
            line-height: 1.2;
        }
        @media print {
            @page {
                size: 210mm 148.5mm; /* A5 size */
                margin: 0;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .print_page {
                margin: 0;
                padding: 15px;
                width: 210mm;
                height: 148.5mm;
                break-after: page;
            }
            .print_page:last-child {
                break-after: auto;
            }
            .barcode-item {
                outline: 0.2mm dashed black !important;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <?php
    $items_per_page = 20; // 5 rows * 4 columns
    $product_chunks = array_chunk($selectedProducts, $items_per_page);
    foreach ($product_chunks as $chunk) {
        ?>
        <section class="print_page">
            <?php
            foreach ($chunk as $product) {
                ?>
                <div class="barcode-item">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Barcode">
                    <p><b><?php echo htmlspecialchars($product['name'] . ' (' . $product['shortName'] . ')'); ?></b></p>
                </div>
                <?php
            }
            ?>
        </section>
        <?php
    }
    ?>
</body>
</html>