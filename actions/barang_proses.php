<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];
$status_akun = $_SESSION['status_langganan'];
$action = $_GET['action'] ?? '';

if ($action == 'add') {
    // 1. CEK LIMITASI AKUN FREE
    if ($status_akun == 0) {
        $stmt_cek = $pdo->prepare("SELECT COUNT(*) as total FROM barang WHERE id_toko = ?");
        $stmt_cek->execute([$id_toko]);
        $total_barang = $stmt_cek->fetch()['total'];

        if ($total_barang >= 50) {
            echo "<script>alert('Gagal! Akun Free maksimal 50 barang. Silakan upgrade ke Premium.'); window.location.href='../views/barang.php';</script>";
            exit;
        }
    }

    // 2. TANGKAP INPUTAN
    $sku         = htmlspecialchars(strtoupper(trim($_POST['sku'])), ENT_QUOTES, 'UTF-8');
    $nama_barang = htmlspecialchars($_POST['nama_barang'], ENT_QUOTES, 'UTF-8');
    $id_kategori = $_POST['id_kategori'];
    $harga_beli  = $_POST['harga_beli'];
    $harga_jual  = $_POST['harga_jual'];
    $stok        = $_POST['stok'];

    if (empty($sku)) {
        echo "<script>alert('SKU wajib diisi!'); window.location.href='../views/tambah_barang.php';</script>";
        exit;
    }

    // 3. PROSES INSERT KE DATABASE
    try {
        $stmt = $pdo->prepare("INSERT INTO barang (id_toko, id_kategori, sku, nama_barang, harga_beli, harga_jual, stok) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_toko, $id_kategori, $sku, $nama_barang, $harga_beli, $harga_jual, $stok]);

        echo "<script>alert('Barang berhasil ditambahkan!'); window.location.href='../views/barang.php';</script>";
    } catch (PDOException $e) {
        die("Error Tambah Barang: " . $e->getMessage());
    }
}
// ==========================================
// LOGIKA EDIT BARANG
// ==========================================
elseif ($action == 'edit') {
    $id_barang   = $_POST['id_barang'];
    $sku         = htmlspecialchars(strtoupper(trim($_POST['sku'])), ENT_QUOTES, 'UTF-8');
    $nama_barang = htmlspecialchars($_POST['nama_barang'], ENT_QUOTES, 'UTF-8');
    $id_kategori = $_POST['id_kategori'];
    $harga_beli  = $_POST['harga_beli'];
    $harga_jual  = $_POST['harga_jual'];
    $stok        = $_POST['stok'];

    try {
        // Update data barang, pastikan WHERE mencakup id_toko demi keamanan
        $stmt = $pdo->prepare("UPDATE barang SET id_kategori = ?, sku = ?, nama_barang = ?, harga_beli = ?, harga_jual = ?, stok = ? WHERE id_barang = ? AND id_toko = ?");
        $stmt->execute([$id_kategori, $sku, $nama_barang, $harga_beli, $harga_jual, $stok, $id_barang, $id_toko]);

        echo "<script>alert('Data barang berhasil diupdate!'); window.location.href='../views/barang.php';</script>";
    } catch (PDOException $e) {
        die("Error Edit Barang: " . $e->getMessage());
    }
}
?>