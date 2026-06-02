<?php
// config/database.php

// 1. Deklarasi Informasi Database
$host     = "localhost"; 
$dbname   = "toku"; // Ganti sesuai dengan nama database yang lu buat di phpMyAdmin
$username = "root";       // Username default bawaan XAMPP/Laragon
$password = "";           // Password default bawaan XAMPP/Laragon biasanya kosong

try {
    // 2. Membuat Instansi PDO untuk Koneksi
    // charset=utf8mb4 memastikan aplikasi lu aman menerima input karakter khusus (termasuk emoji)
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);

    // 3. Pengaturan Atribut PDO
    // Mengubah error mode menjadi Exception agar error SQL mudah dilacak saat proses coding
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Mengubah format tarikan data (fetch) default menjadi Array Asosiatif
    // Biar nanti manggil datanya gampang, contoh: $row['nama_barang']
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Set timezone default ke waktu Indonesia Barat (WIB)
    date_default_timezone_set('Asia/Jakarta');

} catch (PDOException $e) {
    // 4. Penanganan Jika Koneksi Gagal
    // Proses aplikasi akan langsung dihentikan (die) dan menampilkan pesan error
    die("Koneksi ke database gagal: " . $e->getMessage());
}
?>