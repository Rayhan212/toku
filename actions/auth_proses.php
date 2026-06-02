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
// LOGIKA LOGIN TOKO
// ==========================================
elseif ($action == 'login') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    try {
        // Cari toko berdasarkan email
        $stmt = $pdo->prepare("SELECT * FROM toko WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Jika user ketemu DAN password yang diinput cocok dengan hash di database
        if ($user && password_verify($password, $user['password'])) {
            
            // SIMPAN SESSION (Sangat Penting untuk Multi-tenant SaaS)
            $_SESSION['id_toko']          = $user['id_toko'];
            $_SESSION['status_langganan'] = $user['status_langganan'];
            $_SESSION['nama_toko']        = $user['nama_toko'];

            // Arahkan ke dashboard
            header("Location: ../views/dashboard.php");
            exit;
        } else {
            echo "<script>alert('Login Gagal: Email atau Password salah!'); window.location.href='../index.php';</script>";
        }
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