<?php
session_start();
require_once '../config/database.php';

// Pastikan user login
if (!isset($_SESSION['id_toko'])) {
    die("Akses ditolak.");
}

$id_toko = $_SESSION['id_toko'];
$id_transaksi = $_GET['id'] ?? 0;

try {
    // 1. Ambil data profil toko (untuk nama dan alamat di struk)
    $stmt_toko = $pdo->prepare("SELECT nama_toko, alamat FROM toko WHERE id_toko = ?");
    $stmt_toko->execute([$id_toko]);
    $toko = $stmt_toko->fetch();

    // 2. Ambil data header transaksi
    $stmt_trans = $pdo->prepare("SELECT * FROM transaksi WHERE id_transaksi = ? AND id_toko = ?");
    $stmt_trans->execute([$id_transaksi, $id_toko]);
    $transaksi = $stmt_trans->fetch();

    // Cegah error jika ID transaksi tidak valid
    if (!$transaksi) {
        die("Data transaksi tidak ditemukan atau bukan milik toko Anda.");
    }

    // 3. Ambil rincian barang yang dibeli (Join tabel detail_transaksi dan barang)
    $stmt_detail = $pdo->prepare("
        SELECT dt.*, b.nama_barang 
        FROM detail_transaksi dt 
        JOIN barang b ON dt.id_barang = b.id_barang 
        WHERE dt.id_transaksi = ?
    ");
    $stmt_detail->execute([$id_transaksi]);
    $detail = $stmt_detail->fetchAll();

} catch (PDOException $e) {
    die("Error Cetak Struk: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk - <?= htmlspecialchars($transaksi['no_invoice']) ?></title>
    <style>
        /* CSS khusus untuk printer thermal (ukuran kecil) */
        body { font-family: 'Courier New', Courier, monospace; font-size: 13px; width: 280px; margin: 0 auto; padding: 10px; color: #000; }
        .text-center { text-align: center; }
        .divider { border-top: 1px dashed #000; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .right { text-align: right; }
        .fw-bold { font-weight: bold; }
    </style>
</head>
<body onload="window.print()">

    <div class="text-center">
        <?php if($_SESSION['status_langganan'] == 1): ?>
            <h2 style="margin:0;">👑</h2>
        <?php endif; ?>
        
        <h3 style="margin-bottom: 5px;"><?= htmlspecialchars($toko['nama_toko']) ?></h3>
        <p style="margin-top: 0; font-size: 11px;"><?= nl2br(htmlspecialchars($toko['alamat'])) ?></p>
    </div>

    <div class="divider"></div>
    <p style="font-size: 12px; margin: 5px 0;">
        No : <?= htmlspecialchars($transaksi['no_invoice']) ?><br>
        Tgl: <?= date('d/m/Y H:i', strtotime($transaksi['tanggal_transaksi'])) ?>
    </p>
    <div class="divider"></div>

    <table>
        <?php foreach($detail as $d): ?>
        <tr>
            <td colspan="2"><?= htmlspecialchars($d['nama_barang']) ?></td>
        </tr>
        <tr>
            <td><?= $d['qty'] ?> x <?= number_format($d['harga_satuan'], 0, ',', '.') ?></td>
            <td class="right"><?= number_format($d['subtotal'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="divider"></div>
    <table>
        <tr>
            <td><strong class="fw-bold">TOTAL</strong></td>
            <td class="right"><strong class="fw-bold"><?= number_format($transaksi['total_belanja'], 0, ',', '.') ?></strong></td>
        </tr>
        <tr>
            <td>TUNAI</td>
            <td class="right"><?= number_format($transaksi['uang_bayar'], 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td>KEMBALI</td>
            <td class="right"><?= number_format($transaksi['kembalian'], 0, ',', '.') ?></td>
        </tr>
    </table>

    <div class="divider"></div>
    <div class="text-center" style="font-size: 11px;">
        <p>Terima Kasih Atas Kunjungan Anda</p>
        <?php if($_SESSION['status_langganan'] == 1): ?>
            <p style="margin-top:-5px;"><i>*Powered by Layanan Premium*</i></p>
        <?php endif; ?>
    </div>

</body>
</html>