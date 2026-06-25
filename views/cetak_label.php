<?php 
require_once 'components/header.php'; 
require_once '../config/database.php';

$id_toko = $_SESSION['id_toko'];

// Ambil data barang beserta nama kategorinya
$stmt = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori k ON b.id_kategori = k.id_kategori WHERE b.id_toko = ? ORDER BY b.id_barang DESC");
$stmt->execute([$id_toko]);
$barang = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Cetak Label Rak Toko</h2>
    <span class="text-muted small">Cetak barcode harga/labeling untuk dipasang di rak toko Anda</span>
</div>

<form id="print_form" action="cetak_label_print.php" method="POST" target="_blank">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
            <span class="fs-6 fw-bold">Pilih Barang untuk Dicetak</span>
            <button type="submit" id="btn_submit_print" class="btn btn-primary btn-sm fw-bold px-3">
                🖨️ Cetak Label (0)
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 50px;">
                                <input type="checkbox" id="check_all" class="form-check-input">
                            </th>
                            <th>SKU</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-center" style="width: 100px;">Stok</th>
                            <th class="text-center" style="width: 120px;">Qty Cetak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($barang) > 0): ?>
                            <?php foreach($barang as $b): ?>
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" name="selected_items[]" value="<?= $b['id_barang'] ?>" class="form-check-input item-checkbox">
                                </td>
                                <td class="fw-semibold"><?= htmlspecialchars($b['sku']) ?></td>
                                <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($b['nama_kategori'] ?: 'Tanpa Kategori') ?></span>
                                </td>
                                <td class="text-end fw-bold text-dark">Rp <?= number_format($b['harga_jual'], 0, ',', '.') ?></td>
                                <td class="text-center">
                                    <?php if($b['stok'] <= 5): ?>
                                        <span class="badge bg-danger"><?= $b['stok'] ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?= $b['stok'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <input type="number" name="qty[<?= $b['id_barang'] ?>]" class="form-control form-control-sm text-center mx-auto item-qty" value="1" min="1" style="width: 80px;" disabled>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada data barang di toko ini. Silakan tambah barang terlebih dahulu.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const checkAll = document.getElementById('check_all');
    const checkboxes = document.querySelectorAll('.item-checkbox');
    const submitBtn = document.getElementById('btn_submit_print');
    const form = document.getElementById('print_form');

    function updateSubmitState() {
        const checkedCount = document.querySelectorAll('.item-checkbox:checked').length;
        submitBtn.innerText = `🖨️ Cetak Label (${checkedCount})`;
        
        // Disable/enable qty inputs based on whether the item is checked
        checkboxes.forEach(cb => {
            const row = cb.closest('tr');
            const qtyInput = row.querySelector('.item-qty');
            if (cb.checked) {
                qtyInput.removeAttribute('disabled');
            } else {
                qtyInput.setAttribute('disabled', 'disabled');
            }
        });
    }

    // Check All toggle
    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkboxes.forEach(cb => {
                cb.checked = checkAll.checked;
            });
            updateSubmitState();
        });
    }

    // Individual check toggle
    checkboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            // Uncheck checkAll if any checkbox is unchecked
            if (!this.checked) {
                checkAll.checked = false;
            } else {
                // Check checkAll if all checkboxes are checked
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                checkAll.checked = allChecked;
            }
            updateSubmitState();
        });
    });

    // Form submit validation
    form.addEventListener('submit', function(e) {
        const checkedCount = document.querySelectorAll('.item-checkbox:checked').length;
        if (checkedCount === 0) {
            e.preventDefault();
            alert("Silakan pilih minimal 1 barang untuk dicetak.");
        }
    });

    // Initial load state
    updateSubmitState();
});
</script>

<?php require_once 'components/footer.php'; ?>
