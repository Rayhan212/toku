<?php
// Mulai session di file paling atas
session_start();

// Keamanan: Jika tidak ada session id_toko, tendang kembali ke halaman login
if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$status_akun = $_SESSION['status_langganan'] == 1 ? 'Premium' : 'Free';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SaaS Kasir Mini</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex" style="min-height: 100vh;">
    <div class="bg-dark text-white p-3" style="width: 250px;">
        <h4 class="text-center mt-2">KASIR MINI</h4>
        <div class="text-center mb-4">
            <span class="badge <?= $status_akun == 'Premium' ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                Akun <?= $status_akun ?>
            </span>
        </div>
        <hr>
        <ul class="nav flex-column mb-auto">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link text-white">Dashboard</a>
            </li>

            <?php if($_SESSION['role'] == 'owner'): ?>
                <li class="nav-item">
                    <a href="kategori.php" class="nav-link text-white">Kategori Barang</a>
                </li>
                <li class="nav-item">
                    <a href="barang.php" class="nav-link text-white">Master Barang</a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a href="kasir.php" class="nav-link text-white text-uppercase fw-bold mt-3">🛒 Mode Kasir</a>
            </li>

            <?php if($_SESSION['role'] == 'owner'): ?>
                <li class="nav-item">
                    <a href="laporan.php" class="nav-link text-white mt-3">Laporan Penjualan</a>
                </li>
                
                <?php if($_SESSION['status_langganan'] == 1): ?>
                <li class="nav-item">
                    <a href="manajemen_kasir.php" class="nav-link text-info mt-1">👥 Manajemen Kasir</a>
                </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
        <hr>
        <a href="../actions/logout_proses.php" class="btn btn-danger w-100">Logout</a>
    </div>

    <div class="grow p-4">