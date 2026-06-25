<?php
session_start();
require_once '../config/database.php';

// Validasi hak akses
if (!isset($_SESSION['id_toko']) || $_SESSION['role'] != 'owner' || $_SESSION['status_langganan'] != 1) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];
$action = $_GET['action'] ?? '';

// ==========================================
// TAMBAH AKUN KASIR BARU
// ==========================================
if ($action == 'add') {
    $nama_kasir = htmlspecialchars($_POST['nama_kasir'], ENT_QUOTES, 'UTF-8');
    $username   = htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8');
    $password   = password_hash($_POST['password'], PASSWORD_BCRYPT);

    try {
        // Cek dulu apakah username sudah ada yang pakai (username harus unik)
        $stmt_cek = $pdo->prepare("SELECT id_kasir FROM akun_kasir WHERE username = ?");
        $stmt_cek->execute([$username]);
        
        if ($stmt_cek->rowCount() > 0) {
            echo "<script>alert('Gagal: Username sudah digunakan! Silakan cari username lain.'); window.location.href='../views/manajemen_kasir.php';</script>";
            exit;
        }

        // Insert ke tabel
        $stmt = $pdo->prepare("INSERT INTO akun_kasir (id_toko, nama_kasir, username, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_toko, $nama_kasir, $username, $password]);

        echo "<script>alert('Akun kasir berhasil dibuat!'); window.location.href='../views/manajemen_kasir.php';</script>";
    } catch (PDOException $e) {
        die("Error Tambah Kasir: " . $e->getMessage());
    }
}

// ==========================================
// HAPUS AKUN KASIR
// ==========================================
elseif ($action == 'delete') {
    $id_kasir = $_GET['id'];

    try {
        // Hapus akun kasir (Pastikan ID toko cocok agar tidak bisa menghapus kasir toko lain)
        $stmt = $pdo->prepare("DELETE FROM akun_kasir WHERE id_kasir = ? AND id_toko = ?");
        $stmt->execute([$id_kasir, $id_toko]);

        echo "<script>alert('Akun kasir berhasil dihapus!'); window.location.href='../views/manajemen_kasir.php';</script>";
    } catch (PDOException $e) {
        die("Error Hapus Kasir: " . $e->getMessage());
    }
}