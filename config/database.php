<?php
// config/database.php

if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            $value = trim($value, '"\'');
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Load .env
loadEnv(__DIR__ . '/../.env');

// 1. Deklarasi Informasi Database
$host     = $_ENV['DB_HOST'] ?? "localhost"; 
$dbname   = $_ENV['DB_NAME'] ?? "sdb_toku"; // Ganti sesuai dengan nama database yang lu buat di phpMyAdmin
$username = $_ENV['DB_USER'] ?? "root";       // Username default bawaan XAMPP/Laragon
$password = $_ENV['DB_PASSWORD'] ?? "";           // Password default bawaan XAMPP/Laragon biasanya kosong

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