<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];

try {
    // 1. Update status di database jadi 1 (Premium)
    $stmt = $pdo->prepare("UPDATE toko SET status_langganan = 1 WHERE id_toko = ?");
    $stmt->execute([$id_toko]);

    // 2. Update status di Session PHP biar sistem langsung sadar kalau akun udah berubah
    $_SESSION['status_langganan'] = 1;

    echo "<script>alert('Selamat! Akun Anda berhasil di-upgrade ke Premium.'); window.location.href='../views/dashboard.php';</script>";
} catch (PDOException $e) {
    die("Error Upgrade: " . $e->getMessage());
}
?>