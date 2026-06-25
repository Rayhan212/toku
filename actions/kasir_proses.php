<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_toko'])) {
    header("Location: ../index.php");
    exit;
}

$id_toko = $_SESSION['id_toko'];
$action = $_GET['action'] ?? '';

// ==========================================
// 1. LOGIKA TAMBAH KE KERANJANG
// ==========================================
if ($action == 'add') {
    $id_barang = $_POST['id_barang'];
    $qty = (int)$_POST['qty'];

    // Cek detail barang di database
    $stmt = $pdo->prepare("SELECT nama_barang, harga_jual, stok FROM barang WHERE id_barang = ? AND id_toko = ?");
    $stmt->execute([$id_barang, $id_toko]);
    $barang = $stmt->fetch();

    if ($barang) {
        // Ambil Qty yang sudah ada di keranjang untuk barang ini
        $existing_qty = 0;
        if (isset($_SESSION['keranjang'][$id_barang])) {
            $existing_qty = $_SESSION['keranjang'][$id_barang]['qty'];
        }
        $new_qty = $existing_qty + $qty;

        // Cek apakah total qty baru melebihi stok
        if ($new_qty > $barang['stok']) {
            if (isset($_GET['ajax'])) {
                echo json_encode(['success' => false, 'message' => 'Gagal: Stok tidak cukup! (Maksimum ' . $barang['stok'] . ')']);
                exit;
            }
            echo "<script>alert('Gagal: Stok tidak cukup!'); window.location.href='../views/kasir.php';</script>";
            exit;
        }

        // Masukkan / update ke Session Keranjang
        $_SESSION['keranjang'][$id_barang] = [
            'nama'  => $barang['nama_barang'],
            'harga' => $barang['harga_jual'],
            'qty'   => $new_qty
        ];
    } else {
        if (isset($_GET['ajax'])) {
            echo json_encode(['success' => false, 'message' => 'Gagal: Barang tidak ditemukan.']);
            exit;
        }
        echo "<script>alert('Barang tidak ditemukan!'); window.location.href='../views/kasir.php';</script>";
        exit;
    }

    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => true, 'cart' => $_SESSION['keranjang']]);
        exit;
    }
    header("Location: ../views/kasir.php");
    exit;
}

// ==========================================
// 1.5. LOGIKA UPDATE QTY DI KERANJANG
// ==========================================
elseif ($action == 'update_qty') {
    $id_barang = $_POST['id_barang'] ?? '';
    $qty = (int)($_POST['qty'] ?? 0);

    if ($qty <= 0) {
        if (isset($_SESSION['keranjang'][$id_barang])) {
            unset($_SESSION['keranjang'][$id_barang]);
        }
        if (isset($_GET['ajax'])) {
            echo json_encode(['success' => true, 'cart' => $_SESSION['keranjang']]);
            exit;
        }
        header("Location: ../views/kasir.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT nama_barang, harga_jual, stok FROM barang WHERE id_barang = ? AND id_toko = ?");
    $stmt->execute([$id_barang, $id_toko]);
    $barang = $stmt->fetch();

    if ($barang) {
        if ($qty > $barang['stok']) {
            if (isset($_GET['ajax'])) {
                echo json_encode(['success' => false, 'message' => 'Gagal: Stok tidak cukup! (Maksimum ' . $barang['stok'] . ')']);
                exit;
            }
            echo "<script>alert('Gagal: Stok tidak cukup!'); window.location.href='../views/kasir.php';</script>";
            exit;
        }

        $_SESSION['keranjang'][$id_barang] = [
            'nama'  => $barang['nama_barang'],
            'harga' => $barang['harga_jual'],
            'qty'   => $qty
        ];
    } else {
        if (isset($_GET['ajax'])) {
            echo json_encode(['success' => false, 'message' => 'Gagal: Barang tidak ditemukan.']);
            exit;
        }
        echo "<script>alert('Barang tidak ditemukan!'); window.location.href='../views/kasir.php';</script>";
        exit;
    }

    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => true, 'cart' => $_SESSION['keranjang']]);
        exit;
    }
    header("Location: ../views/kasir.php");
    exit;
}

// ==========================================
// 2. LOGIKA CHECKOUT & PEMBAYARAN
// ==========================================
elseif ($action == 'checkout') {
    if (empty($_SESSION['keranjang'])) {
        echo "<script>alert('Keranjang kosong!'); window.location.href='../views/kasir.php';</script>";
        exit;
    }

    $uang_bayar = str_replace('.', '', $_POST['uang_bayar']); // Bersihkan titik jika ada
    
    // Hitung total belanja dari session
    $total_belanja = 0;
    foreach ($_SESSION['keranjang'] as $item) {
        $total_belanja += ($item['harga'] * $item['qty']);
    }

    // Cek uang cukup atau tidak
    if ($uang_bayar < $total_belanja) {
        echo "<script>alert('Gagal: Uang tidak cukup!'); window.location.href='../views/kasir.php';</script>";
        exit;
    }

    $kembalian = $uang_bayar - $total_belanja;
    $no_invoice = "INV-" . date("Ymd") . "-" . time();

    try {
        // Mulai Transaksi Database (Biar kalau error tengah jalan, di-rollback)
        $pdo->beginTransaction();

        // 1. Simpan ke tabel `transaksi` (Header)
        $stmt_trans = $pdo->prepare("INSERT INTO transaksi (id_toko, no_invoice, total_belanja, uang_bayar, kembalian) VALUES (?, ?, ?, ?, ?)");
        $stmt_trans->execute([$id_toko, $no_invoice, $total_belanja, $uang_bayar, $kembalian]);
        $id_transaksi = $pdo->lastInsertId(); // Ambil ID transaksi yang baru aja dibuat

        // 2. Simpan ke `detail_transaksi` & Kurangi `stok` di tabel `barang`
        $stmt_detail = $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_barang, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_stok = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id_barang = ?");

        foreach ($_SESSION['keranjang'] as $id_brg => $item) {
            $subtotal = $item['harga'] * $item['qty'];
            
            // Insert detail
            $stmt_detail->execute([$id_transaksi, $id_brg, $item['qty'], $item['harga'], $subtotal]);
            
            // Kurangi stok
            $stmt_stok->execute([$item['qty'], $id_brg]);
        }

        // Jika semua sukses, Commit (Simpan permanen)
        $pdo->commit();

        // Kosongkan keranjang setelah berhasil bayar
        unset($_SESSION['keranjang']);

        echo "<script>alert('Pembayaran Berhasil! Kembalian: Rp " . number_format($kembalian, 0, ',', '.') . "'); window.location.href='../views/struk.php?id=$id_transaksi';</script>";

    } catch (Exception $e) {
        $pdo->rollBack(); // Batalkan semua proses jika ada error
        die("Error Transaksi: " . $e->getMessage());
    }
}
elseif ($action == 'delete') {
    $id_barang = $_GET['id_barang'] ?? '';
    if (isset($_SESSION['keranjang'][$id_barang])) {
        unset($_SESSION['keranjang'][$id_barang]);
    }
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => true, 'cart' => $_SESSION['keranjang']]);
        exit;
    }
    header("Location: ../views/kasir.php");
    exit;
}
elseif ($action == 'clear') {
    unset($_SESSION['keranjang']);
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => true, 'cart' => []]);
        exit;
    }
    header("Location: ../views/kasir.php");
    exit;
}
?>