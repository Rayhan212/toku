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
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Dashboard Toko</h2>
    <?php if($_SESSION['status_langganan'] == 0): ?>
        <a href="../actions/upgrade_proses.php" class="btn btn-warning fw-bold">⭐ Upgrade ke Premium</a>
    <?php endif; ?>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card text-white bg-primary mb-3 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Total Barang</h5>
                <p class="card-text display-4"><?= $total_barang ?></p>
                
                <?php if($_SESSION['role'] == 'owner'): ?>
                    <a href="barang.php" class="text-white text-decoration-none">Lihat Detail ➔</a>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    
    <?php if($_SESSION['status_langganan'] == 1): ?>
    <div class="col-md-8">
        <div class="card border-danger mb-3 shadow-sm">
            <div class="card-header bg-danger text-white fw-bold">⚠️ Peringatan Stok Menipis</div>
            <div class="card-body">
                <?php
                // Cari barang yang stoknya 5 ke bawah
                $stmt_stok = $pdo->prepare("SELECT nama_barang, stok FROM barang WHERE id_toko = ? AND stok <= 5");
                $stmt_stok->execute([$id_toko]);
                $barang_menipis = $stmt_stok->fetchAll();
                
                if (count($barang_menipis) > 0): 
                ?>
                    <ul class="list-group">
                        <?php foreach($barang_menipis as $bm): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center text-danger">
                                <?= htmlspecialchars($bm['nama_barang']) ?>
                                <span class="badge bg-danger rounded-pill">Sisa: <?= $bm['stok'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="card-text text-muted">Semua stok barang dalam kondisi aman.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php 
// Panggil kerangka bawah
require_once 'components/footer.php'; 
?>