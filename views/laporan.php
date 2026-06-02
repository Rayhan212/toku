<?php 
// Panggil kerangka atas
require_once 'components/header.php'; 
// Panggil koneksi database
require_once '../config/database.php';

$is_premium = $_SESSION['status_langganan'] == 1;
$id_toko = $_SESSION['id_toko'];

// Logika Filter Tanggal
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-d');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

// Jika akun Free, paksa tanggalnya hanya ke hari ini, abaikan inputan user
if (!$is_premium) {
    $tgl_awal = date('Y-m-d');
    $tgl_akhir = date('Y-m-d');
}

// Ambil data transaksi berdasarkan rentang tanggal
$stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id_toko = ? AND DATE(tanggal_transaksi) BETWEEN ? AND ? ORDER BY tanggal_transaksi DESC");
$stmt->execute([$id_toko, $tgl_awal, $tgl_akhir]);
$laporan = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Laporan Penjualan</h2>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET" action="laporan.php">
            <div class="col-md-4">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>" <?= !$is_premium ? 'readonly' : '' ?>>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>" <?= !$is_premium ? 'readonly' : '' ?>>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary" <?= !$is_premium ? 'disabled' : '' ?>>Filter Laporan</button>
            </div>
        </form>
        <?php if(!$is_premium): ?>
            <small class="text-danger mt-2 d-block">*Akun Free hanya dapat melihat laporan hari ini. Upgrade ke Premium untuk filter rentang waktu.</small>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>No. Invoice</th>
                        <th>Tanggal Transaksi</th>
                        <th>Total Belanja</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $grand_total = 0;
                    if(count($laporan) > 0):
                        foreach($laporan as $row): 
                            $grand_total += $row['total_belanja'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['no_invoice']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                        <td>Rp <?= number_format($row['total_belanja'], 0, ',', '.') ?></td>
                        <td>
                            <a href="struk.php?id=<?= $row['id_transaksi'] ?>" target="_blank" class="btn btn-sm btn-info text-white">Cetak Struk</a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">Belum ada transaksi di rentang tanggal ini.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                
                <?php if(count($laporan) > 0): ?>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="2" class="text-end align-middle">TOTAL PENDAPATAN:</th>
                        <th colspan="2" class="text-success fs-5 align-middle">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
                <?php endif; ?>
                
            </table>
        </div>
    </div>
</div>

<?php 
// Panggil kerangka bawah
require_once 'components/footer.php'; 
?>