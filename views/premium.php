<?php
require_once 'components/header.php';
require_once '../config/database.php';
$midtrans = require '../config/midtrans.php';

$client_key = $midtrans['client_key'] ?? '';
$isProduction = (strpos($midtrans['server_key'] ?? '', 'SB-') === false);
$snapJsUrl = $isProduction 
    ? 'https://app.midtrans.com/snap/snap.js' 
    : 'https://app.sandbox.midtrans.com/snap/snap.js';

$id_toko = $_SESSION['id_toko'];
$stmt = $pdo->prepare("SELECT status_langganan, premium_expired_at FROM toko WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$user = $stmt->fetch();

$status = $user['status_langganan'] == 1 ? 'Premium' : 'Free';
$expired_at = $user['premium_expired_at'] ? strtotime($user['premium_expired_at']) : null;
$remaining_days = null;
if ($expired_at && $expired_at > time()) {
    $remaining_days = ceil(($expired_at - time()) / 86400);
}
?>

<div class="mb-4">
    <h2>Bayar Premium</h2>
    <p class="text-muted">Harga langganan premium: <strong>Rp 50.000 / 30 hari</strong>. Pembayaran akan diproses melalui Midtrans Sandbox.</p>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Midtrans Sandbox</h5>
                <p>Ini adalah integrasi nyata ke Midtrans Sandbox menggunakan Snap JS Popup. Pastikan Anda sudah mengisi <code>config/midtrans.php</code> dengan <strong>Server Key</strong> dan <strong>Client Key</strong>.</p>
                <ul>
                    <li>Jumlah: <strong>Rp 50.000</strong></li>
                    <li>Durasi Premium: <strong>30 hari</strong></li>
                    <li>Metode: <strong>Midtrans Snap Popup</strong></li>
                </ul>

                <?php if ($status == 'Premium' && $remaining_days !== null): ?>
                    <div class="alert alert-success">Akun Premium Anda aktif, sisa <?= $remaining_days ?> hari.</div>
                <?php endif; ?>

                <form id="payment-form" method="POST">
                    <input type="hidden" name="amount" value="50000">
                    <button type="submit" id="pay-button" class="btn btn-success w-100 py-2 fw-bold">Bayar Sekarang</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Catatan</h5>
                <p>Fitur ini berada di file terpisah agar mudah dicabut bila dibutuhkan.</p>
                <p>Jika Anda sudah memiliki akun premium, cukup perpanjang masa aktifnya atau hentikan langganan dari halaman profil.</p>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript" src="<?= $snapJsUrl ?>" data-client-key="<?= $client_key ?>"></script>
<script type="text/javascript">
    document.getElementById('payment-form').addEventListener('submit', function (e) {
        e.preventDefault();
        
        const payButton = document.getElementById('pay-button');
        const originalText = payButton.innerHTML;
        payButton.disabled = true;
        payButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menyiapkan Pembayaran...';

        const formData = new FormData();
        formData.append('amount', '50000');

        fetch('../actions/midtrans_payment.php?action=checkout', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                window.snap.pay(data.token, {
                    onSuccess: function(result) {
                        alert("Pembayaran berhasil!");
                        window.location.href = '../actions/upgrade_proses.php';
                    },
                    onPending: function(result) {
                        alert("Menunggu pembayaran Anda. Silakan selesaikan pembayaran.");
                        window.location.href = 'profile.php';
                    },
                    onError: function(result) {
                        alert("Pembayaran gagal!");
                        payButton.disabled = false;
                        payButton.innerHTML = originalText;
                    },
                    onClose: function() {
                        alert('Anda menutup popup pembayaran.');
                        payButton.disabled = false;
                        payButton.innerHTML = originalText;
                    }
                });
            } else {
                alert(data.message || "Gagal mendapatkan token transaksi.");
                payButton.disabled = false;
                payButton.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Terjadi kesalahan jaringan atau server.");
            payButton.disabled = false;
            payButton.innerHTML = originalText;
        });
    });
</script>

<?php require_once 'components/footer.php'; ?>