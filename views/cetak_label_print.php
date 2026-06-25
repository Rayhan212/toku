<?php
session_start();
require_once '../config/database.php';

// Keamanan: Jika tidak login, redirect ke login
if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];
$selected_items = $_POST['selected_items'] ?? [];
$qtys = $_POST['qty'] ?? [];

if (empty($selected_items)) {
    echo "<script>alert('Gagal: Tidak ada barang yang dipilih!'); window.location.href='cetak_label.php';</script>";
    exit;
}

// Generate placeholders untuk IN clause
$placeholders = implode(',', array_fill(0, count($selected_items), '?'));
$query = "SELECT b.*, t.nama_toko, k.nama_kategori 
          FROM barang b 
          JOIN toko t ON b.id_toko = t.id_toko 
          LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
          WHERE b.id_toko = ? AND b.id_barang IN ($placeholders)";

$stmt = $pdo->prepare($query);
$stmt->execute(array_merge([$id_toko], $selected_items));
$barang_list = $stmt->fetchAll();

// Map ID barang ke data detailnya
$barang_by_id = [];
foreach ($barang_list as $b) {
    $barang_by_id[$b['id_barang']] = $b;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Rak</title>
    <!-- JsBarcode library -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        body {
            margin: 0;
            padding: 20px;
            background-color: #f1f5f9;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .no-print-bar {
            background-color: #1e293b;
            color: white;
            padding: 10px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        .btn {
            background-color: #3b82f6;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.2s;
        }

        .btn:hover {
            background-color: #2563eb;
        }

        .btn-secondary {
            background-color: #64748b;
        }

        .btn-secondary:hover {
            background-color: #475569;
        }

        .labels-container {
            display: flex;
            flex-wrap: wrap;
            gap: 1cm;
            justify-content: flex-start;
        }

        /* Ukuran label presisi 6 x 3 cm */
        .label-card {
            width: 6cm;
            height: 3cm;
            background-color: #ffffff;
            border: 1px dashed #000000;
            padding: 5px 8px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            page-break-inside: avoid;
        }

        .label-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7.5px;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            border-bottom: 0.5px solid #cbd5e1;
            padding-bottom: 2px;
        }

        .store-name {
            font-weight: 800;
            color: #1e293b;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 60%;
        }

        .category-name {
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 35%;
        }

        .product-name {
            font-size: 10px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
            margin: 2px 0;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            text-align: left;
        }

        .barcode-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            height: 30px;
            overflow: hidden;
        }

        .barcode-wrapper svg {
            max-width: 100%;
        }

        .label-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 0.5px solid #cbd5e1;
            padding-top: 2px;
        }

        .sku-text {
            font-size: 7.5px;
            font-family: monospace;
            color: #64748b;
            font-weight: 700;
        }

        .price-text {
            font-size: 12px;
            font-weight: 800;
            color: #ef4444; /* Warna merah agar mencolok di rak */
        }

        @media print {
            body {
                background-color: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .label-card {
                border: 1px dashed #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar no-print">
        <div>
            <h4 style="margin: 0; font-size: 16px;">Pratinjau Cetak Label Rak</h4>
            <span style="font-size: 12px; opacity: 0.8;">Ukuran: 6cm × 3cm | Celah: 1cm</span>
        </div>
        <div>
            <a href="cetak_label.php" class="btn btn-secondary" style="margin-right: 8px;">← Kembali</a>
            <button onclick="window.print();" class="btn">🖨️ Cetak Sekarang</button>
        </div>
    </div>

    <div class="labels-container">
        <?php 
        foreach ($selected_items as $id_barang): 
            if (!isset($barang_by_id[$id_barang])) continue;
            $b = $barang_by_id[$id_barang];
            $qty_print = (int)($qtys[$id_barang] ?? 1);
            if ($qty_print < 1) $qty_print = 1;
            
            for ($i = 0; $i < $qty_print; $i++):
        ?>
            <div class="label-card">
                <div class="label-header">
                    <span class="store-name"><?= htmlspecialchars($b['nama_toko']) ?></span>
                    <span class="category-name"><?= htmlspecialchars($b['nama_kategori'] ?: 'Umum') ?></span>
                </div>
                <div class="product-name"><?= htmlspecialchars($b['nama_barang']) ?></div>
                <div class="barcode-wrapper">
                    <svg class="barcode-item" 
                         data-val="<?= htmlspecialchars($b['sku']) ?>"></svg>
                </div>
                <div class="label-footer">
                    <span class="sku-text"><?= htmlspecialchars($b['sku']) ?></span>
                    <span class="price-text">Rp <?= number_format($b['harga_jual'], 0, ',', '.') ?></span>
                </div>
            </div>
        <?php 
            endfor;
        endforeach; 
        ?>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // Render barcode
        const barcodes = document.querySelectorAll(".barcode-item");
        barcodes.forEach(el => {
            const val = el.getAttribute("data-val");
            try {
                JsBarcode(el, val, {
                    format: "CODE128",
                    width: 1.1,
                    height: 20,
                    displayValue: false, // Disembunyikan karena SKU sudah ada di footer label
                    margin: 0
                });
            } catch (err) {
                console.error("Barcode generation failed for " + val, err);
            }
        });

        // Trigger print dialog automatically after browser loads the layout
        setTimeout(() => {
            window.print();
        }, 500);
    });
    </script>
</body>
</html>
