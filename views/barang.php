<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

require_once '../config/database.php';


if ($_SESSION['role'] != 'owner') {
    echo "<script>alert('Akses Ditolak! Kasir tidak boleh masuk ke halaman ini.'); window.location.href='dashboard.php';</script>";
    exit;
}

$id_toko = $_SESSION['id_toko'];
$status_akun = $_SESSION['status_langganan'];

// Cek jumlah barang untuk limitasi akun Free
$stmt_count = $pdo->prepare("SELECT COUNT(*) as total FROM barang WHERE id_toko = ?");
$stmt_count->execute([$id_toko]);
$total_barang = $stmt_count->fetch()['total'];

// Ambil data barang beserta nama kategorinya
$stmt = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori k ON b.id_kategori = k.id_kategori WHERE b.id_toko = ?");
$stmt->execute([$id_toko]);
$barang = $stmt->fetchAll();

$limit_tercapai = ($status_akun == 0 && $total_barang >= 50);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Master Barang</h2>
    <?php if($limit_tercapai): ?>
        <button class="btn btn-secondary" disabled>Batas 50 Barang Tercapai (Upgrade Premium)</button>
    <?php else: ?>
        <a href="tambah_barang.php" class="btn btn-primary">+ Tambah Barang</a>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($barang as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                    <td><?= htmlspecialchars($b['nama_kategori']) ?></td>
                    <td>Rp <?= number_format($b['harga_jual'], 0, ',', '.') ?></td>
                    <td>
                        <?php if($b['stok'] <= 5): ?>
                            <span class="badge bg-danger"><?= $b['stok'] ?></span>
                        <?php else: ?>
                            <span class="badge bg-success"><?= $b['stok'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="edit_barang.php?id=<?= $b['id_barang'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'components/footer.php'; ?>