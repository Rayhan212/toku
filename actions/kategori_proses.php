<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];
$nama_kategori = htmlspecialchars($_POST['nama_kategori'], ENT_QUOTES, 'UTF-8');

try {
    // Insert ke tabel kategori
    $stmt = $pdo->prepare("INSERT INTO kategori (id_toko, nama_kategori) VALUES (?, ?)");
    $stmt->execute([$id_toko, $nama_kategori]);

    echo "<script>alert('Kategori berhasil ditambahkan!'); window.location.href='../views/kategori.php';</script>";
} catch (PDOException $e) {
    die("Error Tambah Kategori: " . $e->getMessage());
}
?>