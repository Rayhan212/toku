<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

require_once '../config/database.php';

if ($_SESSION['role'] != 'owner') {
    echo "<script>alert('Akses Ditolak! Kasir tidak boleh masuk ke halaman ini.'); window.location.href='dashboard.php';</script>";
    exit;
}

$id_toko = $_SESSION['id_toko'];
$id_barang = $_GET['id'] ?? 0;

// Ambil data barang yang mau diedit (Pastikan itu milik toko yang sedang login)
$stmt = $pdo->prepare("SELECT * FROM barang WHERE id_barang = ? AND id_toko = ?");
$stmt->execute([$id_barang, $id_toko]);
$barang = $stmt->fetch();

// Jika barang tidak ditemukan atau diakali lewat URL, tendang balik
if (!$barang) {
    echo "<script>alert('Data barang tidak ditemukan!'); window.location.href='barang.php';</script>";
    exit;
}

// Ambil daftar kategori untuk dropdown
$stmt_kategori = $pdo->prepare("SELECT * FROM kategori WHERE id_toko = ?");
$stmt_kategori->execute([$id_toko]);
$kategori = $stmt_kategori->fetchAll();
?>

<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-header bg-warning text-dark fw-bold">
        <h5 class="mb-0">✏️ Edit Barang</h5>
    </div>
    <div class="card-body">
        <form action="../actions/barang_proses.php?action=edit" method="POST">
            <input type="hidden" name="id_barang" value="<?= $barang['id_barang'] ?>">
            
            <div class="mb-3">
                <label>Nama Barang</label>
                <input type="text" name="nama_barang" class="form-control" value="<?= htmlspecialchars($barang['nama_barang']) ?>" required>
            </div>
            <div class="mb-3">
                <label>Kategori</label>
                <select name="id_kategori" class="form-select" required>
                    <?php foreach($kategori as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>" <?= ($k['id_kategori'] == $barang['id_kategori']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Harga Beli (Rp)</label>
                    <input type="number" name="harga_beli" class="form-control" value="<?= $barang['harga_beli'] ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" class="form-control" value="<?= $barang['harga_jual'] ?>" required>
                </div>
            </div>
            <div class="mb-3">
                <label>Stok Saat Ini</label>
                <input type="number" name="stok" class="form-control" value="<?= $barang['stok'] ?>" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-100">Update Data Barang</button>
            <a href="barang.php" class="btn btn-secondary w-100 mt-2">Batal</a>
        </form>
    </div>
</div>

<?php require_once 'components/footer.php'; ?>