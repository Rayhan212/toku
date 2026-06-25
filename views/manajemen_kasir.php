<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

// Keamanan Ganda: Pastikan yang akses adalah Owner dan berstatus Premium
if ($_SESSION['role'] != 'owner' || $_SESSION['status_langganan'] != 1) {
    echo "<script>alert('Akses Ditolak! Fitur ini khusus Akun Premium.'); window.location.href='dashboard.php';</script>";
    exit;
}

$id_toko = $_SESSION['id_toko'];

// Ambil daftar akun kasir milik toko ini
$stmt = $pdo->prepare("SELECT * FROM akun_kasir WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$data_kasir = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>👥 Manajemen Akun Kasir</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahKasir">
        + Tambah Kasir Baru
    </button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-hover">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Nama Karyawan</th>
                    <th>Username Login</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($data_kasir) > 0): ?>
                    <?php $no=1; foreach($data_kasir as $k): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($k['nama_kasir']) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($k['username']) ?></span></td>
                        <td>
                            <a href="../actions/manajemen_kasir_proses.php?action=delete&id=<?= $k['id_kasir'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus akun kasir ini?')">Hapus Akses</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">Belum ada akun kasir. Silakan tambah baru.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahKasir" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="../actions/manajemen_kasir_proses.php?action=add" method="POST">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Tambah Akun Kasir</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
                <label>Nama Lengkap Karyawan</label>
                <input type="text" name="nama_kasir" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Username (Untuk Login)</label>
                <input type="text" name="username" class="form-control" placeholder="Contoh: kasir_budi" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary w-100">Simpan Akun</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once 'components/footer.php'; ?>