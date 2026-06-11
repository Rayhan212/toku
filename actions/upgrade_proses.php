<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];

try {
    $expiredAt = new DateTime();
    $expiredAt->modify('+30 days');

    $pdo->beginTransaction();

    // 1. Update status di database jadi 1 (Premium) dan atur masa aktif selama 30 hari
    $stmt = $pdo->prepare("UPDATE toko SET status_langganan = 1, premium_expired_at = ? WHERE id_toko = ?");
    $stmt->execute([$expiredAt->format('Y-m-d H:i:s'), $id_toko]);

    // 2. Update status pembayaran terakhir menjadi 'success' di tabel midtrans_payments
    $stmt_pay = $pdo->prepare("UPDATE midtrans_payments SET status = 'success' WHERE id_toko = ? AND status = 'pending' ORDER BY id_payment DESC LIMIT 1");
    $stmt_pay->execute([$id_toko]);

    $pdo->commit();

    // 3. Update status di Session PHP biar sistem langsung sadar kalau akun udah berubah
    $_SESSION['status_langganan'] = 1;

    echo "<script>alert('Selamat! Akun Anda berhasil di-upgrade ke Premium sampai " . $expiredAt->format('d/m/Y H:i') . "'); window.location.href='../views/dashboard.php';</script>";
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("Error Upgrade: " . $e->getMessage());
}
?>