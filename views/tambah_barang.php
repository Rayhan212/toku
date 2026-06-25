<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

if ($_SESSION['role'] != 'owner') {
    echo "<script>alert('Akses Ditolak! Kasir tidak boleh masuk ke halaman ini.'); window.location.href='dashboard.php';</script>";
    exit;
}

$id_toko = $_SESSION['id_toko'];

// Ambil daftar kategori milik toko ini untuk dropdown
$stmt = $pdo->prepare("SELECT * FROM kategori WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$kategori = $stmt->fetchAll();
?>

<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Tambah Barang Baru</h5>
    </div>
    <div class="card-body">
        <form action="../actions/barang_proses.php?action=add" method="POST">
            <div class="mb-3">
                <label>Nama Barang</label>
                <input type="text" name="nama_barang" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Kategori</label>
                <select name="id_kategori" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach($kategori as $k): ?>
                        <option value="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Harga Beli (Rp)</label>
                    <input type="number" name="harga_beli" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label>Stok Awal</label>
                <input type="number" name="stok" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-success w-100">Simpan Barang</button>
            <a href="barang.php" class="btn btn-secondary w-100 mt-2">Batal</a>
        </form>
    </div>
</div>

<?php require_once 'components/footer.php'; ?>