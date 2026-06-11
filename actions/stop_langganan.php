<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_toko'])) {
    header('Location: ../index.php');
    exit;
}

$id_toko = $_SESSION['id_toko'];

try {
    $stmt = $pdo->prepare("SELECT status_langganan, premium_expired_at FROM toko WHERE id_toko = ?");
    $stmt->execute([$id_toko]);
    $user = $stmt->fetch();

    if (!$user || $user['status_langganan'] == 0) {
        echo "<script>alert('Akun Anda tidak sedang aktif Premium.'); window.location.href='../views/profile.php';</script>";
        exit;
    }

    $expiredAt = $user['premium_expired_at'] ? $user['premium_expired_at'] : date('Y-m-d H:i:s');

    $pdo->beginTransaction();
    $stmt_update = $pdo->prepare("UPDATE toko SET status_langganan = 0 WHERE id_toko = ?");
    $stmt_update->execute([$id_toko]);

    $stmt_log = $pdo->prepare("INSERT INTO expired_akun_premium (id_toko, expired_at, reason) VALUES (?, ?, ?)");
    $stmt_log->execute([$id_toko, $expiredAt, 'Stop langganan manual']);

    $pdo->commit();
    $_SESSION['status_langganan'] = 0;

    echo "<script>alert('Langganan premium berhasil dihentikan.'); window.location.href='../views/profile.php';</script>";
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();
    die('Error Hentikan Langganan: ' . $e->getMessage());
}
