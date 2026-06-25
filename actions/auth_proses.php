<?php
// Mulai session
session_start();

// Panggil koneksi database
require_once '../config/database.php';

// Tangkap parameter action dari URL (register atau login)
$action = $_GET['action'] ?? '';

// ==========================================
// LOGIKA REGISTRASI TOKO BARU
// ==========================================
if ($action == 'register') {
    // Tangkap dan bersihkan inputan untuk cegah XSS
    $nama_toko = htmlspecialchars($_POST['nama_toko'], ENT_QUOTES, 'UTF-8');
    $email     = htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8');
    $alamat    = htmlspecialchars($_POST['alamat'], ENT_QUOTES, 'UTF-8');
    
    // Hash password demi keamanan (Wajib)
    $password_plain = $_POST['password'];
    $password_hash  = password_hash($password_plain, PASSWORD_BCRYPT);

    try {
        // Cek apakah email sudah pernah didaftarkan
        $stmt_cek = $pdo->prepare("SELECT id_toko FROM toko WHERE email = ?");
        $stmt_cek->execute([$email]);
        
        if ($stmt_cek->rowCount() > 0) {
            echo "<script>alert('Pendaftaran Gagal: Email sudah digunakan!'); window.location.href='../register.php';</script>";
            exit;
        }

        // Jika email aman, masukkan data ke tabel toko
        // Default status_langganan adalah 0 (Akun Free)
        $stmt = $pdo->prepare("INSERT INTO toko (nama_toko, email, password, alamat, status_langganan) VALUES (?, ?, ?, ?, 0)");
        $stmt->execute([$nama_toko, $email, $password_hash, $alamat]);

        echo "<script>alert('Registrasi Berhasil! Silakan Login.'); window.location.href='../index.php';</script>";
        
    } catch (PDOException $e) {
        die("Error Registrasi: " . $e->getMessage());
    }
} 

// ==========================================
// LOGIKA LOGIN (OWNER & KASIR)
// ==========================================
elseif ($action == 'login') {
    $email_or_username = $_POST['email']; // Di form depan tulisannya masih "Email", tapi nanti bisa diisi username kasir
    $password = $_POST['password'];

    try {
        // 1. Cek apakah yang login adalah OWNER (Pemilik Toko)
        $stmt_owner = $pdo->prepare("SELECT * FROM toko WHERE email = ?");
        $stmt_owner->execute([$email_or_username]);
        $owner = $stmt_owner->fetch();

        if ($owner && password_verify($password, $owner['password'])) {
            $_SESSION['id_toko']          = $owner['id_toko'];
            $_SESSION['status_langganan'] = $owner['status_langganan'];
            $_SESSION['nama_user']        = $owner['nama_toko'];
            $_SESSION['role']             = 'owner'; // Tanda hak akses penuh
            
            header("Location: ../views/dashboard.php");
            exit;
        }

        // 2. Jika bukan Owner, cek apakah yang login adalah KASIR (Karyawan)
        $stmt_kasir = $pdo->prepare("SELECT * FROM akun_kasir WHERE username = ?");
        $stmt_kasir->execute([$email_or_username]);
        $kasir = $stmt_kasir->fetch();

        if ($kasir && password_verify($password, $kasir['password'])) {
            // Kita butuh status langganan tokonya, jadi ambil dari tabel toko
            $stmt_toko = $pdo->prepare("SELECT status_langganan FROM toko WHERE id_toko = ?");
            $stmt_toko->execute([$kasir['id_toko']]);
            $toko_induk = $stmt_toko->fetch();

            // Simpan Session untuk Kasir
            $_SESSION['id_toko']          = $kasir['id_toko']; // Tetap numpang ke ID Toko induk
            $_SESSION['status_langganan'] = $toko_induk['status_langganan'];
            $_SESSION['nama_user']        = $kasir['nama_kasir'];
            $_SESSION['role']             = 'kasir'; // Tanda hak akses terbatas
            
            header("Location: ../views/kasir.php"); // Kasir langsung dilempar ke mesin kasir
            exit;
        }

        // Jika salah dua-duanya
        echo "<script>alert('Login Gagal: Akun tidak ditemukan atau password salah!'); window.location.href='../index.php';</script>";

    } catch (PDOException $e) {
        die("Error Login: " . $e->getMessage());
    }
}

// Jika ada yang iseng akses file ini tanpa parameter
else {
    header("Location: ../index.php");
    exit;
}
?>