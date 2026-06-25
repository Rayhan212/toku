<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

require_once '../config/database.php';


if ($_SESSION['role'] != 'owner') {
    echo "<script>alert('Akses Ditolak! Kasir tidak boleh masuk ke halaman ini.'); window.location.href='dashboard.php';</script>";
    exit;
}

$id_toko = $_SESSION['id_toko'];
$stmt = $pdo->prepare("SELECT * FROM kategori WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$kategori = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Data Kategori</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalKategori">
        + Tambah Kategori
    </button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-hover">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; foreach($kategori as $k): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($k['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="#" class="btn btn-sm btn-danger">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalKategori" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="../actions/kategori_proses.php" method="POST">
          <div class="modal-header">
            <h5 class="modal-title">Tambah Kategori Baru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
                <label>Nama Kategori</label>
                <input type="text" name="nama_kategori" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Simpan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once 'components/footer.php'; ?>