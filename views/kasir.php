<?php
require_once 'components/header.php';
require_once '../config/database.php';

// Ambil daftar barang untuk dropdown
$stmt = $pdo->prepare("SELECT * FROM barang WHERE id_toko = ? AND stok > 0");
$stmt->execute([$_SESSION['id_toko']]);
$barang = $stmt->fetchAll();

$total_belanja = 0;
if (isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item) {
        $total_belanja += $item['harga'] * $item['qty'];
    }
}
?>

<!-- Include html5-qrcode library from CDN -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<style>
/* Custom POS styles */
:root {
    --pos-primary: #3b82f6;
    --pos-success: #10b981;
    --pos-bg: #f1f5f9;
}

body {
    background-color: var(--pos-bg) !important;
}

/* POS Page Styling */
.pos-header {
    background: linear-gradient(135deg, #1e293b, #0f172a);
    color: white;
    padding: 10px 15px;
    border-radius: 8px;
    margin-bottom: 12px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
    flex-shrink: 0;
}

.card {
    border: none;
    border-radius: 8px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
    overflow: hidden;
}

.card-header {
    border-bottom: none;
    font-weight: 600;
}

/* Compact Table Row Padding */
.table td, .table th {
    padding: 6px 10px;
}

/* Keypad Grid & Button */
.keypad-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}

.keypad-btn {
    padding: 12px 0;
    font-size: 1.25rem;
    font-weight: 700;
    border: 1px solid #e2e8f0;
    background-color: #ffffff;
    border-radius: 6px;
    transition: all 0.1s ease;
    color: #1e293b;
}

.keypad-btn:active, .keypad-btn.active {
    background-color: #f1f5f9;
    transform: scale(0.96);
}

.keypad-btn-danger {
    background-color: #fee2e2;
    color: #ef4444;
    border-color: #fecaca;
}

.keypad-btn-danger:active {
    background-color: #fca5a5;
}

.btn-cash-shortcut {
    font-weight: 600;
    font-size: 0.85rem;
    border-radius: 6px;
    transition: all 0.1s ease;
}

/* Total Belanja Card styling */
.total-display-card {
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    padding: 10px 15px;
    margin-bottom: 10px;
}

#keypad_display_container {
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 8px 12px;
    font-family: monospace;
    font-size: 1.3rem;
    font-weight: bold;
    text-align: right;
    color: #334155;
    min-height: 48px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

/* Hide navigation sidebar on mobile for true POS experience */
@media (max-width: 768px) {
    .d-flex > .bg-dark {
        display: none !important;
    }
    .grow {
        padding: 10px !important;
        width: 100% !important;
        flex-grow: 1;
    }
}

/* desktop/laptop viewport-height fitting goals (min-width: 992px) */
@media (min-width: 992px) {
    .grow {
        height: 100vh !important;
        max-height: 100vh !important;
        padding: 12px !important;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    
    .grow > .row {
        flex: 1;
        min-height: 0;
        margin-bottom: 0;
    }
    
    .grow > .row > .col-lg-7,
    .grow > .row > .col-lg-5 {
        height: 100%;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    
    /* Left Cart Column */
    .col-lg-7 > .card {
        height: 100%;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    
    .col-lg-7 > .card > .card-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 0;
        padding: 12px !important;
    }
    
    .col-lg-7 .table-responsive {
        flex: 1;
        max-height: none !important;
        overflow-y: auto;
    }
    
    /* Right Column (Scanner & Keypad) */
    .col-lg-5 {
        display: flex;
        flex-direction: column;
        height: 100%;
        gap: 10px;
    }
    
    .col-lg-5 > .card {
        margin-bottom: 0 !important;
    }
    
    .col-lg-5 > .card:first-child {
        flex-shrink: 0; /* Keep scanner compact */
    }
    
    .col-lg-5 > .card:last-child {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    
    .col-lg-5 > .card:last-child > .card-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 0;
        padding: 10px !important;
    }
    
    .keypad-btn {
        padding: 8px 0 !important;
        font-size: 1.15rem !important;
    }
    
    .keypad-grid {
        gap: 4px !important;
    }
}
</style>

<div class="pos-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center">
        <h2 class="mb-0 me-3 fs-4">🛒 Mode Kasir (POS)</h2>
        <span class="badge bg-warning text-dark me-2 d-none d-sm-inline">Toku App</span>
    </div>
    <div class="d-flex gap-2">
        <a href="dashboard.php" class="btn btn-outline-light btn-sm d-md-none">Dashboard</a>
        <a href="barang.php" class="btn btn-outline-light btn-sm d-md-none">Barang</a>
    </div>
</div>

<div class="row">
    <!-- Kolom Kiri: Keranjang Belanja -->
    <div class="col-lg-7 col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2">
                <span class="fs-6">Keranjang Belanja</span>
                <div id="btn_clear_cart_container" style="<?= (isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])) ? '' : 'display: none;' ?>">
                    <button type="button" id="btn_clear_cart" class="btn btn-sm btn-outline-danger text-white border-0 py-0">
                        🗑️ Kosongkan
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Barang</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center" style="width: 70px;">Qty</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-center" style="width: 40px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cart_tbody">
                            <!-- Dihasilkan secara dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <div class="border-top pt-2 mt-2">
                    <div class="total-display-card d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-secondary">TOTAL BELANJA:</h6>
                        <h3 class="mb-0 text-primary fw-bold" id="total_belanja_text">Rp <?= number_format($total_belanja, 0, ',', '.') ?></h3>
                    </div>

                    <form id="checkout_form" action="../actions/kasir_proses.php?action=checkout" method="POST">
                        <input type="hidden" id="total_belanja_val" value="<?= $total_belanja ?>">
                        
                        <div class="row g-2 align-items-center mb-2">
                            <div class="col-sm-4">
                                <label class="form-label fw-bold mb-0">Uang Diterima (Rp)</label>
                            </div>
                            <div class="col-sm-8">
                                <input type="number" id="uang_bayar_input" name="uang_bayar" class="form-control form-control-lg fw-bold text-primary border-primary py-1" placeholder="0" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-lg w-100 py-2 fw-bold fs-5">
                            💳 Proses Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Scanner & Keypad -->
    <div class="col-lg-5 col-md-12">
        <!-- 1. Cam Scanner Card -->
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-2">
                <span class="fs-6">📷 Barcode Cam Scanner</span>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="cameraToggle">
                    <label class="form-check-label text-white small" for="cameraToggle">ON</label>
                </div>
            </div>
            <div class="card-body p-0 bg-dark" style="position: relative; min-height: 80px; display: flex; align-items: center; justify-content: center;">
                <div id="scanner_placeholder" class="text-center text-white p-2">
                    <span class="small text-muted">Aktifkan switch di atas untuk memindai barcode</span>
                </div>
                <div id="reader" style="width: 100%; display: none; background-color: #000;"></div>
            </div>
        </div>

        <!-- 2. Virtual Keypad Card -->
        <div class="card shadow-sm">
            <div class="card-header bg-secondary text-white py-2">
                <span class="fs-6">⌨️ Virtual POS Keypad</span>
            </div>
            <div class="card-body">
                <!-- Toggle Mode Keypad -->
                <div class="btn-group w-100 mb-2" role="group">
                    <input type="radio" class="btn-check" name="keypad_mode" id="btn_mode_sku" autocomplete="off" checked>
                    <label class="btn btn-outline-primary fw-bold py-1 btn-sm" for="btn_mode_sku">Input SKU Barang</label>

                    <input type="radio" class="btn-check" name="keypad_mode" id="btn_mode_bayar" autocomplete="off">
                    <label class="btn btn-outline-primary fw-bold py-1 btn-sm" for="btn_mode_bayar">Input Uang Bayar</label>
                </div>

                <!-- Display Visual Keypad -->
                <div class="mb-2">
                    <div id="keypad_display_container">-</div>
                </div>

                <!-- SKU Input Field (Ketik Biasa / Keyboard) -->
                <div id="sku_input_wrapper" class="mb-2">
                    <div class="input-group input-group-sm">
                        <input type="text" id="sku_input_field" class="form-control" placeholder="Ketik SKU...">
                        <button class="btn btn-primary px-3" type="button" id="btn_add_sku">Tambah ➔</button>
                    </div>
                </div>

                <!-- Grid Keypad POS -->
                <div class="keypad-grid mb-2">
                    <button type="button" class="keypad-btn" data-val="7">7</button>
                    <button type="button" class="keypad-btn" data-val="8">8</button>
                    <button type="button" class="keypad-btn" data-val="9">9</button>
                    
                    <button type="button" class="keypad-btn" data-val="4">4</button>
                    <button type="button" class="keypad-btn" data-val="5">5</button>
                    <button type="button" class="keypad-btn" data-val="6">6</button>
                    
                    <button type="button" class="keypad-btn" data-val="1">1</button>
                    <button type="button" class="keypad-btn" data-val="2">2</button>
                    <button type="button" class="keypad-btn" data-val="3">3</button>
                    
                    <button type="button" class="keypad-btn keypad-btn-danger" data-val="clear">C</button>
                    <button type="button" class="keypad-btn" data-val="0">0</button>
                    <button type="button" class="keypad-btn" data-val="00">00</button>
                </div>

                <!-- Control Buttons -->
                <div class="row g-1 mb-2">
                    <div class="col-8">
                        <button type="button" class="btn btn-outline-secondary w-100 py-1 btn-sm fw-bold" id="btn_backspace">⌫ Hapus</button>
                    </div>
                    <div class="col-4">
                        <button type="button" class="btn btn-primary w-100 py-1 btn-sm fw-bold" id="btn_keypad_enter">OK</button>
                    </div>
                </div>

                <!-- Cash Shortcut Buttons -->
                <div id="cash_shortcuts" class="mb-2" style="display: none;">
                    <div class="row g-1">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success w-100 py-1 btn-sm btn-cash-shortcut" data-amount="5000">+ 5rb</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success w-100 py-1 btn-sm btn-cash-shortcut" data-amount="10000">+ 10rb</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success w-100 py-1 btn-sm btn-cash-shortcut" data-amount="20000">+ 20rb</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success w-100 py-1 btn-sm btn-cash-shortcut" data-amount="50000">+ 50rb</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success w-100 py-1 btn-sm btn-cash-shortcut" data-amount="100000">+ 100rb</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-success text-white w-100 py-1 btn-sm btn-cash-shortcut" data-amount="pas">Uang Pas</button>
                        </div>
                    </div>
                </div>

                <!-- Dropdown Pilih Barang Bawaan (Manual Alternatif) -->
                <div class="border-top mt-2 pt-2">
                    <form action="../actions/kasir_proses.php?action=add" method="POST" class="row g-1">
                        <div class="col-8">
                            <select name="id_barang" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Barang Dropdown --</option>
                                <?php foreach ($barang as $b): ?>
                                    <option value="<?= $b['id_barang'] ?>">
                                        <?= htmlspecialchars($b['sku']) ?> - <?= htmlspecialchars($b['nama_barang']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <input type="hidden" name="qty" value="1">
                            <button type="submit" class="btn btn-sm btn-dark w-100">Tambah</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Modal Pop-up Kembalian -->
<div class="modal fade" id="kembalianModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">✔ Pembayaran Diterima</h5>
            </div>
            <div class="modal-body text-center p-4">
                <p class="text-muted mb-1 fs-6">Total Belanja</p>
                <h4 class="fw-bold mb-3" style="color: #475569;">Rp <span id="modal_total_belanja">0</span></h4>
                
                <p class="text-muted mb-1 fs-6">Uang Diterima</p>
                <h4 class="fw-bold text-success mb-3">Rp <span id="modal_uang_bayar">0</span></h4>
                
                <hr class="my-3">
                
                <p class="text-muted mb-1 fs-5 fw-bold text-dark">Kembalian</p>
                <h1 class="fw-bold text-danger mb-0">Rp <span id="modal_kembalian">0</span></h1>
            </div>
            <div class="modal-footer justify-content-center border-0 pb-4">
                <button type="button" class="btn btn-outline-secondary px-4 me-2" id="btn_cancel_modal" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success px-5 fw-bold fs-5" id="btn_confirm_payment">OK & Proses</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Modal Pop-up Edit Qty -->
<div class="modal fade" id="qtyModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 320px;">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title fw-bold fs-6">✏️ Edit Jumlah (Qty)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="text-center mb-2">
                    <h6 class="fw-bold text-dark mb-1" id="qty_modal_barang_nama">-</h6>
                    <span class="text-muted small">Stok tersedia: <span id="qty_modal_barang_stok">-</span></span>
                </div>
                
                <!-- Display Qty Input -->
                <div class="mb-2">
                    <input type="number" id="qty_modal_input" class="form-control form-control-lg text-center fw-bold fs-4 border-primary" value="1" min="1" readonly>
                </div>
                
                <!-- Grid Keypad for Qty -->
                <div class="keypad-grid mb-2">
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="7">7</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="8">8</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="9">9</button>
                    
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="4">4</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="5">5</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="6">6</button>
                    
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="1">1</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="2">2</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="3">3</button>
                    
                    <button type="button" class="keypad-btn keypad-btn-danger qty-keypad-btn" data-val="clear">C</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="0">0</button>
                    <button type="button" class="keypad-btn qty-keypad-btn" data-val="backspace">⌫</button>
                </div>
                
                <button type="button" class="btn btn-primary btn-lg w-100 py-2 fw-bold" id="btn_save_qty">
                    Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Data Barang dari PHP
const barangList = <?= json_encode($barang) ?>;

// State Keranjang Belanja (diambil dari session PHP)
let currentCart = <?= isset($_SESSION['keranjang']) ? json_encode($_SESSION['keranjang']) : '{}' ?>;

// Status Aktif Keypad & Modal
let activeKeypadField = 'sku';
let isModalOpen = false;
let isQtyModalOpen = false;
let qtyModalTargetId = null;
let isScanLocked = false;
let html5QrCode = null;

// Helpers Rupiah Formatter
function formatRupiah(number) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(number);
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;")
              .replace(/</g, "&lt;")
              .replace(/>/g, "&gt;")
              .replace(/"/g, "&quot;")
              .replace(/'/g, "&#039;");
}

// Render Keranjang Belanja secara Dinamis
function renderCart() {
    const tbody = document.getElementById('cart_tbody');
    tbody.innerHTML = '';
    
    let total = 0;
    const entries = Object.entries(currentCart);
    
    if (entries.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-muted py-4 small">Keranjang belanja kosong</td>
            </tr>
        `;
        document.getElementById('total_belanja_text').innerText = 'Rp 0';
        document.getElementById('total_belanja_val').value = 0;
        document.getElementById('btn_clear_cart_container').style.display = 'none';
        return;
    }
    
    document.getElementById('btn_clear_cart_container').style.display = 'block';

    entries.forEach(([id_barang, item]) => {
        const subtotal = item.harga * item.qty;
        total += subtotal;
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="fw-bold small">${escapeHtml(item.nama)}</div>
            </td>
            <td class="text-end small">Rp ${formatRupiah(item.harga)}</td>
            <td class="text-center small">
                <button type="button" class="btn btn-sm btn-outline-primary px-2 py-0 fw-bold qty-trigger" style="border-radius: 4px;" data-id="${id_barang}" data-nama="${escapeHtml(item.nama)}" data-qty="${item.qty}">
                    ${item.qty}
                </button>
            </td>
            <td class="text-end fw-bold text-dark small">Rp ${formatRupiah(subtotal)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-light text-danger border-0 p-0 px-1 delete-cart-item" data-id="${id_barang}">
                    ❌
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });
    
    document.getElementById('total_belanja_text').innerText = 'Rp ' + formatRupiah(total);
    document.getElementById('total_belanja_val').value = total;
    
    checkPaymentSufficient();
}

// AJAX Functions
function addToCart(idBarang, qty) {
    const formData = new FormData();
    formData.append('id_barang', idBarang);
    formData.append('qty', qty);
    
    return fetch('../actions/kasir_proses.php?action=add&ajax=1', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentCart = data.cart;
            renderCart();
        } else {
            alert(data.message || "Gagal menambahkan barang.");
        }
    })
    .catch(err => {
        console.error("Error adding to cart:", err);
        alert("Terjadi kesalahan koneksi saat menambah barang.");
    });
}

function updateQtyInCart(idBarang, qty) {
    const formData = new FormData();
    formData.append('id_barang', idBarang);
    formData.append('qty', qty);
    
    return fetch('../actions/kasir_proses.php?action=update_qty&ajax=1', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentCart = data.cart;
            renderCart();
            return true;
        } else {
            alert(data.message || "Gagal mengubah qty.");
            return false;
        }
    })
    .catch(err => {
        console.error("Error updating qty:", err);
        alert("Terjadi kesalahan koneksi.");
        return false;
    });
}

function deleteFromCart(idBarang) {
    return fetch(`../actions/kasir_proses.php?action=delete&id_barang=${idBarang}&ajax=1`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentCart = data.cart;
            renderCart();
        } else {
            alert(data.message || "Gagal menghapus barang.");
        }
    })
    .catch(err => {
        console.error("Error deleting item:", err);
        alert("Terjadi kesalahan koneksi.");
    });
}

function clearCart() {
    return fetch('../actions/kasir_proses.php?action=clear&ajax=1')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentCart = data.cart;
            renderCart();
        } else {
            alert(data.message || "Gagal mengosongkan keranjang.");
        }
    })
    .catch(err => {
        console.error("Error clearing cart:", err);
        alert("Terjadi kesalahan koneksi.");
    });
}

// Event Delegation untuk Tabel Keranjang (Delete & Click Qty)
document.getElementById('cart_tbody').addEventListener('click', function(e) {
    const deleteBtn = e.target.closest('.delete-cart-item');
    if (deleteBtn) {
        const id_barang = deleteBtn.getAttribute('data-id');
        deleteFromCart(id_barang);
        return;
    }
    
    const qtyBtn = e.target.closest('.qty-trigger');
    if (qtyBtn) {
        const id_barang = qtyBtn.getAttribute('data-id');
        const nama = qtyBtn.getAttribute('data-nama');
        const qty = parseInt(qtyBtn.getAttribute('data-qty')) || 1;
        openQtyModal(id_barang, nama, qty);
        return;
    }
});

// Modal Edit Qty Handlers
function openQtyModal(idBarang, nama, currentQty) {
    qtyModalTargetId = idBarang;
    
    const item = barangList.find(b => b.id_barang == idBarang);
    const maxStock = item ? item.stok : 999;
    
    document.getElementById('qty_modal_barang_nama').innerText = nama;
    document.getElementById('qty_modal_barang_stok').innerText = maxStock;
    document.getElementById('qty_modal_input').value = currentQty;
    
    const modalEl = document.getElementById('qtyModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

// Register shown/hidden listeners to track Qty Modal state
document.getElementById('qtyModal').addEventListener('shown.bs.modal', function () {
    isQtyModalOpen = true;
});
document.getElementById('qtyModal').addEventListener('hidden.bs.modal', function () {
    isQtyModalOpen = false;
});

// Qty Keypad Buttons Interaction
document.querySelectorAll('.qty-keypad-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const val = this.getAttribute('data-val');
        const input = document.getElementById('qty_modal_input');
        let currentVal = input.value;
        
        if (val === 'clear') {
            input.value = '0';
        } else if (val === 'backspace') {
            if (currentVal.length <= 1) {
                input.value = '0';
            } else {
                input.value = currentVal.slice(0, -1);
            }
        } else {
            if (currentVal === '0') {
                input.value = val;
            } else {
                input.value = currentVal + val;
            }
        }
    });
});

// Qty Save Action
document.getElementById('btn_save_qty').addEventListener('click', function() {
    const qty = parseInt(document.getElementById('qty_modal_input').value) || 0;
    if (qty <= 0) {
        alert("Jumlah (qty) harus lebih besar dari 0.");
        return;
    }
    
    const item = barangList.find(b => b.id_barang == qtyModalTargetId);
    if (item && qty > item.stok) {
        alert("Gagal: Jumlah melebihi stok yang tersedia (" + item.stok + ").");
        return;
    }
    
    updateQtyInCart(qtyModalTargetId, qty).then(success => {
        if (success) {
            const modalEl = document.getElementById('qtyModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }
    });
});

// Clear Cart button
document.getElementById('btn_clear_cart').addEventListener('click', function() {
    if (confirm('Kosongkan keranjang belanja?')) {
        clearCart();
    }
});

// Hijack manual dropdown form
const dropdownForm = document.querySelector('form[action*="action=add"]');
if (dropdownForm) {
    dropdownForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const select = this.querySelector('select[name="id_barang"]');
        const id_barang = select.value;
        if (!id_barang) return;
        
        addToCart(id_barang, 1).then(() => {
            select.value = ''; // Reset dropdown
        });
    });
}

// Switch Mode Keypad
document.getElementById('btn_mode_sku').addEventListener('change', function() {
    if (this.checked) {
        activeKeypadField = 'sku';
        document.getElementById('sku_input_wrapper').style.display = 'block';
        document.getElementById('cash_shortcuts').style.display = 'none';
        document.getElementById('keypad_display_container').innerText = document.getElementById('sku_input_field').value || '-';
    }
});

document.getElementById('btn_mode_bayar').addEventListener('change', function() {
    if (this.checked) {
        activeKeypadField = 'bayar';
        document.getElementById('sku_input_wrapper').style.display = 'none';
        document.getElementById('cash_shortcuts').style.display = 'block';
        document.getElementById('keypad_display_container').innerText = document.getElementById('uang_bayar_input').value || '-';
    }
});

// Auto-switch keypad mode based on physical input focus
document.getElementById('sku_input_field').addEventListener('focus', function() {
    document.getElementById('btn_mode_sku').click();
});

document.getElementById('uang_bayar_input').addEventListener('focus', function() {
    document.getElementById('btn_mode_bayar').click();
});

// Keypad Button Clicks
document.querySelectorAll('.keypad-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const val = this.getAttribute('data-val');
        handleKeypadPress(val);
    });
});

document.getElementById('btn_backspace').addEventListener('click', function() {
    handleKeypadPress('backspace');
});

document.getElementById('btn_keypad_enter').addEventListener('click', function() {
    handleKeypadPress('enter');
});

// Handlers Keypad logic
function handleKeypadPress(key) {
    const activeMode = document.querySelector('input[name="keypad_mode"]:checked').id;
    
    if (activeMode === 'btn_mode_sku') {
        const input = document.getElementById('sku_input_field');
        if (key === 'clear') {
            input.value = '';
        } else if (key === 'backspace') {
            input.value = input.value.slice(0, -1);
        } else if (key === 'enter') {
            addSkuToCart();
        } else {
            input.value += key;
        }
        document.getElementById('keypad_display_container').innerText = input.value || '-';
    } else if (activeMode === 'btn_mode_bayar') {
        const input = document.getElementById('uang_bayar_input');
        if (key === 'clear') {
            input.value = '';
        } else if (key === 'backspace') {
            input.value = input.value.slice(0, -1);
        } else if (key === 'enter') {
            checkPaymentSufficient();
        } else {
            input.value += key;
        }
        document.getElementById('keypad_display_container').innerText = input.value || '-';
        input.dispatchEvent(new Event('input'));
    }
}

// Cash Pecahan Shortcuts
document.querySelectorAll('.btn-cash-shortcut').forEach(btn => {
    btn.addEventListener('click', function() {
        const amount = this.getAttribute('data-amount');
        const input = document.getElementById('uang_bayar_input');
        const total = parseFloat(document.getElementById('total_belanja_val').value) || 0;
        
        if (amount === 'pas') {
            input.value = total;
        } else {
            let currentVal = parseFloat(input.value) || 0;
            input.value = currentVal + parseFloat(amount);
        }
        
        document.getElementById('keypad_display_container').innerText = input.value || '-';
        input.dispatchEvent(new Event('input'));
    });
});

// Add SKU via Keypad / Keyboard Enter
function addSkuToCart() {
    const sku = document.getElementById('sku_input_field').value.toUpperCase().trim();
    if (!sku) return;
    
    const item = barangList.find(b => b.sku.toUpperCase() === sku);
    if (item) {
        addToCart(item.id_barang, 1).then(() => {
            document.getElementById('sku_input_field').value = '';
            document.getElementById('keypad_display_container').innerText = '-';
        });
    } else {
        alert("Barang dengan SKU " + sku + " tidak ditemukan.");
    }
}

document.getElementById('btn_add_sku').addEventListener('click', addSkuToCart);

// Check if payment is enough & Trigger Modal
const uangBayarInput = document.getElementById('uang_bayar_input');
uangBayarInput.addEventListener('input', checkPaymentSufficient);

function checkPaymentSufficient() {
    const total = parseFloat(document.getElementById('total_belanja_val').value) || 0;
    const bayar = parseFloat(uangBayarInput.value) || 0;
    
    if (total > 0 && bayar >= total && !isModalOpen) {
        isModalOpen = true;
        
        // Update modal texts
        document.getElementById('modal_total_belanja').innerText = formatRupiah(total);
        document.getElementById('modal_uang_bayar').innerText = formatRupiah(bayar);
        document.getElementById('modal_kembalian').innerText = formatRupiah(bayar - total);
        
        // Show modal
        const modalEl = document.getElementById('kembalianModal');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    }
}

// Reset flag when modal is closed
document.getElementById('kembalianModal').addEventListener('hidden.bs.modal', function () {
    isModalOpen = false;
});

// Submit payment form when modal OK is clicked
document.getElementById('btn_confirm_payment').addEventListener('click', function() {
    document.getElementById('checkout_form').submit();
});

// Web Audio API Beep Sound
function playBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(850, audioCtx.currentTime); // Beep frequency
        gainNode.gain.setValueAtTime(0.08, audioCtx.currentTime); // Beep volume
        
        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.08); // duration 0.08s
    } catch (e) {
        console.error("Audio feedback failed:", e);
    }
}

// Camera Toggle & QR / Barcode Scanner setup
document.getElementById('cameraToggle').addEventListener('change', function() {
    const readerEl = document.getElementById('reader');
    const placeholderEl = document.getElementById('scanner_placeholder');
    
    if (this.checked) {
        readerEl.style.display = 'block';
        placeholderEl.style.display = 'none';
        
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("reader");
        }
        
        html5QrCode.start(
            { facingMode: "environment" },
            {
                fps: 15,
                qrbox: (width, height) => {
                    // Optimized scanner box layout for wide barcodes
                    return { width: Math.min(width * 0.85, 300), height: 140 };
                }
            },
            onScanSuccess,
            onScanFailure
        ).catch(err => {
            console.error("Camera access error:", err);
            alert("Gagal mengakses kamera. Pastikan memberikan izin akses kamera.");
            this.checked = false;
            readerEl.style.display = 'none';
            placeholderEl.style.display = 'block';
        });
    } else {
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                readerEl.style.display = 'none';
                placeholderEl.style.display = 'block';
            }).catch(err => {
                console.error("Camera stop error:", err);
            });
        }
    }
});

function onScanSuccess(decodedText, decodedResult) {
    if (isScanLocked) return;
    
    isScanLocked = true;
    
    // Play sound feedback and vibrate device if supported
    playBeep();
    if (navigator.vibrate) {
        navigator.vibrate(80);
    }
    
    // Find item with SKU
    const sku = decodedText.toUpperCase().trim();
    const item = barangList.find(b => b.sku.toUpperCase() === sku);
    if (item) {
        addToCart(item.id_barang, 1)
        .then(() => {
            // Lock camera scanning for 2 seconds to prevent double scanning
            setTimeout(() => {
                isScanLocked = false;
            }, 2000);
        })
        .catch(() => {
            isScanLocked = false;
        });
    } else {
        alert("Hasil scan: SKU '" + decodedText + "' tidak ditemukan dalam Master Barang.");
        setTimeout(() => {
            isScanLocked = false;
        }, 2000);
    }
}

function onScanFailure(error) {
    // Silently continue scanning
}

// Keyboard Event Listener for Seamless Typing
document.addEventListener('keydown', function(event) {
    const activeEl = document.activeElement;
    const isInputFocused = (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'SELECT' || activeEl.tagName === 'TEXTAREA'));
    
    // If Edit Qty Modal is open, handle keyboard digits & actions for it
    if (isQtyModalOpen) {
        const input = document.getElementById('qty_modal_input');
        let currentVal = input.value;
        
        if (event.key >= '0' && event.key <= '9') {
            event.preventDefault();
            if (currentVal === '0') {
                input.value = event.key;
            } else {
                input.value = currentVal + event.key;
            }
        } else if (event.key === 'Backspace') {
            event.preventDefault();
            if (currentVal.length <= 1) {
                input.value = '0';
            } else {
                input.value = currentVal.slice(0, -1);
            }
        } else if (event.key === 'Escape' || event.key === 'Delete') {
            event.preventDefault();
            input.value = '0';
        } else if (event.key === 'Enter') {
            event.preventDefault();
            document.getElementById('btn_save_qty').click();
        }
        return;
    }
    
    // If modal is open, Enter confirms and Escape cancels
    if (isModalOpen) {
        if (event.key === 'Enter') {
            event.preventDefault();
            document.getElementById('btn_confirm_payment').click();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            document.getElementById('btn_cancel_modal').click();
        }
        return;
    }
    
    // If focused on an input but presses Enter
    if (isInputFocused) {
        if (event.key === 'Enter') {
            event.preventDefault();
            if (activeEl.id === 'sku_input_field') {
                addSkuToCart();
            } else if (activeEl.id === 'uang_bayar_input') {
                checkPaymentSufficient();
            }
        }
        return;
    }
    
    // Global hotkeys when not focused on an input:
    // Numbers 0-9
    if (event.key >= '0' && event.key <= '9') {
        event.preventDefault();
        handleKeypadPress(event.key);
    }
    // Backspace
    else if (event.key === 'Backspace') {
        event.preventDefault();
        handleKeypadPress('backspace');
    }
    // Escape or Delete to clear
    else if (event.key === 'Escape' || event.key === 'Delete') {
        event.preventDefault();
        handleKeypadPress('clear');
    }
    // Enter
    else if (event.key === 'Enter') {
        event.preventDefault();
        handleKeypadPress('enter');
    }
    // Tab shortcuts to toggle modes:
    // 's' or 'S' for SKU mode, 'b' or 'B' for Bayar mode
    else if (event.key.toLowerCase() === 's' && !event.ctrlKey && !event.altKey && !event.metaKey) {
        event.preventDefault();
        document.getElementById('btn_mode_sku').click();
    }
    else if (event.key.toLowerCase() === 'b' && !event.ctrlKey && !event.altKey && !event.metaKey) {
        event.preventDefault();
        document.getElementById('btn_mode_bayar').click();
    }
});

// Render Cart on page load
document.addEventListener('DOMContentLoaded', function() {
    renderCart();
});
</script>

<?php require_once 'components/footer.php'; ?>