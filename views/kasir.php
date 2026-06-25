<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

// Ambil daftar barang untuk dropdown
$stmt = $pdo->prepare("SELECT * FROM barang WHERE id_toko = ? AND stok > 0");
$stmt->execute([$_SESSION['id_toko']]);
$barang = $stmt->fetchAll();

$total_belanja = 0;
?>

<h2 class="mb-4">🛒 Mode Kasir</h2>

<div class="row">
    <div class="col-md-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">Input Barang</div>
            <div class="card-body">
                <form action="../actions/kasir_proses.php?action=add" method="POST">
                    <div class="mb-3">
                        <label>Pilih Barang</label>
                        <select name="id_barang" class="form-select" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach($barang as $b): ?>
                                <option value="<?= $b['id_barang'] ?>">
                                    <?= htmlspecialchars($b['nama_barang']) ?> - Rp <?= number_format($b['harga_jual'], 0, ',', '.') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Jumlah (Qty)</label>
                        <input type="number" name="qty" class="form-control" value="1" min="1" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Tambah ke Keranjang ➔</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">Keranjang Belanja</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Harga</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php                         
                        if(isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])): 
                            foreach($_SESSION['keranjang'] as $id_barang => $item): 
                                $subtotal = $item['harga'] * $item['qty'];
                                $total_belanja += $subtotal; // Tambahkan subtotal ke grand total
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nama']) ?></td>
                            <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td>Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">Keranjang masih kosong</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <hr>
                
                <form action="../actions/kasir_proses.php?action=checkout" method="POST">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Total Bayar:</h5>
                        <h3 class="text-primary">Rp <?= number_format($total_belanja, 0, ',', '.') ?></h3>
                    </div>
                    <div class="mb-3">
                        <label>Uang Diterima</label>
                        <input type="number" name="uang_bayar" class="form-control form-control-lg" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg w-100" <?= ($total_belanja == 0) ? 'disabled' : '' ?>>
                        💳 Proses Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'components/footer.php'; ?>