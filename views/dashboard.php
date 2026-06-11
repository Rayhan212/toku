<?php 
// Panggil kerangka atas
require_once 'components/header.php'; 

// Panggil koneksi database
require_once '../config/database.php';

$id_toko = $_SESSION['id_toko'];

// Hitung total barang dari database khusus untuk toko ini
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM barang WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$total_barang = $stmt->fetch()['total'];

$stmt_exp = $pdo->prepare("SELECT premium_expired_at FROM toko WHERE id_toko = ?");
$stmt_exp->execute([$id_toko]);
$premium_info = $stmt_exp->fetch();
$remaining_days = null;
if (!empty($premium_info['premium_expired_at'])) {
    $expires = strtotime($premium_info['premium_expired_at']);
    if ($expires > time()) {
        $remaining_days = ceil(($expires - time()) / 86400);
    }
}

$stmt_best = $pdo->prepare("SELECT b.nama_barang, b.sku, COALESCE(SUM(dt.qty), 0) AS total_sold FROM barang b LEFT JOIN detail_transaksi dt ON dt.id_barang = b.id_barang LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi AND t.id_toko = ? WHERE b.id_toko = ? GROUP BY b.id_barang ORDER BY total_sold DESC LIMIT 3");
$stmt_best->execute([$id_toko, $id_toko]);
$best_sellers = $stmt_best->fetchAll();

$stmt_worst = $pdo->prepare("SELECT b.nama_barang, b.sku, COALESCE(SUM(dt.qty), 0) AS total_sold FROM barang b LEFT JOIN detail_transaksi dt ON dt.id_barang = b.id_barang LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi AND t.id_toko = ? WHERE b.id_toko = ? GROUP BY b.id_barang ORDER BY total_sold ASC LIMIT 3");
$stmt_worst->execute([$id_toko, $id_toko]);
$worst_sellers = $stmt_worst->fetchAll();

$stmt_restock = $pdo->prepare("SELECT nama_barang, sku, stok FROM barang WHERE id_toko = ? AND stok <= 5 ORDER BY stok ASC LIMIT 5");
$stmt_restock->execute([$id_toko]);
$restock_items = $stmt_restock->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Dashboard Toko</h2>
        <?php if($_SESSION['status_langganan'] == 1 && $remaining_days !== null && $remaining_days <= 3): ?>
            <div class="alert alert-warning py-2 mt-2">⚠️ Akun Premium Anda akan berakhir dalam <?= $remaining_days ?> hari. Silakan perpanjang layanan.</div>
        <?php endif; ?>
    </div>
    <?php if($_SESSION['status_langganan'] == 0): ?>
        <a href="premium.php" class="btn btn-warning fw-bold">⭐ Upgrade ke Premium</a>
    <?php endif; ?>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card text-white bg-primary mb-3 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Total Barang</h5>
                <p class="card-text display-4"><?= $total_barang ?></p>
                <a href="barang.php" class="text-white text-decoration-none">Lihat Detail ➔</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success mb-3 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Barang Terlaris</h5>
                <?php if(count($best_sellers) > 0): ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach($best_sellers as $item): ?>
                            <li><?= htmlspecialchars($item['sku']) ?> - <?= htmlspecialchars($item['nama_barang']) ?> <span class="badge bg-light text-dark">Terjual <?= $item['total_sold'] ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mb-0 text-muted">Belum ada transaksi.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-secondary mb-3 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Barang Tidak Laris</h5>
                <?php if(count($worst_sellers) > 0): ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach($worst_sellers as $item): ?>
                            <li><?= htmlspecialchars($item['sku']) ?> - <?= htmlspecialchars($item['nama_barang']) ?> <span class="badge bg-light text-dark">Terjual <?= $item['total_sold'] ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mb-0 text-muted">Belum ada data barang.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">Rekomendasi Restock Bulan Depan</div>
            <div class="card-body">
                <?php if(count($restock_items) > 0): ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($restock_items as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['sku']) ?></td>
                                    <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                                    <td><span class="badge bg-danger"><?= $item['stok'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="mb-0 text-muted">Tidak ada barang yang butuh restock sekarang.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php 
// Panggil kerangka bawah
require_once 'components/footer.php'; 
?>