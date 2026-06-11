<?php
require_once 'components/header.php';
require_once '../config/database.php';

$id_toko = $_SESSION['id_toko'];
$stmt = $pdo->prepare("SELECT * FROM toko WHERE id_toko = ?");
$stmt->execute([$id_toko]);
$user = $stmt->fetch();

if (!$user) {
    echo "<script>alert('Data akun tidak ditemukan.'); window.location.href='dashboard.php';</script>";
    exit;
}

$status = $user['status_langganan'] == 1 ? 'Premium' : 'Free';
$expired_at = $user['premium_expired_at'] ? strtotime($user['premium_expired_at']) : null;
$remaining_days = null;
if ($expired_at && $expired_at > time()) {
    $remaining_days = ceil(($expired_at - time()) / 86400);
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Profil Akun</h2>
        <p class="text-muted">Kelola detail akun dan langganan premium Anda.</p>
    </div>
    <div>
        <a href="premium.php" class="btn btn-success">Perpanjang Premium</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Informasi Toko</h5>
                <p><strong>Nama Toko:</strong> <?= htmlspecialchars($user['nama_toko']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                <p><strong>Alamat:</strong> <?= nl2br(htmlspecialchars($user['alamat'])) ?></p>
                <p><strong>Status Akun:</strong>
                    <span class="badge <?= $status == 'Premium' ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                        <?= $status ?>
                    </span>
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Status Premium</h5>
                <?php if ($status == 'Premium'): ?>
                    <p>Akun Anda aktif sebagai Premium.</p>
                    <p><strong>Sisa Waktu:</strong>
                        <?= $remaining_days !== null ? $remaining_days . ' hari' : 'Sedang berlangsung' ?>
                    </p>
                    <?php if ($remaining_days !== null && $remaining_days <= 3): ?>
                        <div class="alert alert-warning">⚠️ Masa aktif Premium Anda tersisa <?= $remaining_days ?> hari. Silakan perpanjang jika ingin tetap Premium.</div>
                    <?php endif; ?>
                    <a href="../actions/stop_langganan.php" class="btn btn-danger">Stop Langganan</a>
                <?php else: ?>
                    <p>Akun Free hanya mendapatkan fitur dasar.</p>
                    <p>Upgrade ke Premium untuk fitur tambahan seperti laporan lengkap, peringatan, dan laporan periode.</p>
                    <a href="premium.php" class="btn btn-primary">Lanjutkan ke Pembayaran Premium</a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($user['premium_expired_at'] && strtotime($user['premium_expired_at']) < time()): ?>
            <div class="alert alert-secondary">
                Premium Anda pernah aktif hingga <?= date('d/m/Y H:i', strtotime($user['premium_expired_at'])) ?>.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'components/footer.php'; ?>