<?php
session_start();
require_once '../config/database.php';
$midtrans = require '../config/midtrans.php';

// Atur header agar merespons JSON
header('Content-Type: application/json');

if (!isset($_SESSION['id_toko'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi berakhir, silakan login kembali.']);
    exit;
}

$id_toko = $_SESSION['id_toko'];
$action = $_GET['action'] ?? '';

if ($action !== 'checkout') {
    echo json_encode(['status' => 'error', 'message' => 'Action tidak valid.']);
    exit;
}

$amount = (int) ($_POST['amount'] ?? 0);

if ($amount !== 50000) {
    echo json_encode(['status' => 'error', 'message' => 'Jumlah pembayaran tidak valid.']);
    exit;
}

if (empty($midtrans['server_key']) || $midtrans['server_key'] === 'YOUR_SANDBOX_SERVER_KEY' || $midtrans['server_key'] === 'SB-Mid-server-') {
    echo json_encode(['status' => 'error', 'message' => 'Midtrans Server Key belum diset. Silakan konfigurasi file config/midtrans.php.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT nama_toko, email FROM toko WHERE id_toko = ?");
    $stmt->execute([$id_toko]);
    $user = $stmt->fetch();

    $orderId = 'PREMIUM-' . $id_toko . '-' . time();
    $transactionDetails = [
        'order_id' => $orderId,
        'gross_amount' => $amount,
    ];

    $itemDetails = [[
        'id' => 'PREMIUM_30_HARI',
        'price' => $amount,
        'quantity' => 1,
        'name' => 'Langganan Premium 30 Hari',
    ]];

    $customerDetails = [
        'first_name' => $user['nama_toko'] ?? 'Pelanggan',
        'email' => $user['email'] ?? 'no-reply@contoh.com',
        'phone' => '081234567890',
    ];

    $chargePayload = [
        'transaction_details' => $transactionDetails,
        'item_details' => $itemDetails,
        'customer_details' => $customerDetails,
    ];

    // Deteksi mode sandbox vs production dari server key
    $isProduction = (strpos($midtrans['server_key'], 'SB-') === false);
    $snapUrl = $isProduction 
        ? 'https://app.midtrans.com/snap/v1/transactions' 
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $snapUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($midtrans['server_key'] . ':'),
        ],
        CURLOPT_POSTFIELDS => json_encode($chargePayload),
    ]);

    $responseBody = curl_exec($curl);
    $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($curlError) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menghubungi Midtrans: ' . $curlError]);
        exit;
    }

    $response = json_decode($responseBody, true);
    if (!is_array($response)) {
        echo json_encode(['status' => 'error', 'message' => 'Respons Midtrans tidak valid.']);
        exit;
    }

    if ($httpStatus !== 201 && $httpStatus !== 200) {
        $message = $response['status_message'] ?? $response['message'] ?? 'Gagal membuat transaksi Midtrans.';
        echo json_encode(['status' => 'error', 'message' => 'Midtrans error: ' . $message]);
        exit;
    }

    $token = $response['token'] ?? null;
    if (empty($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Tidak ditemukan token pembayaran Midtrans pada respons.']);
        exit;
    }

    // Simpan detail pesanan sementara agar status bisa diverifikasi nanti
    try {
        $stmt_insert = $pdo->prepare("INSERT INTO midtrans_payments (order_id, id_toko, amount, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt_insert->execute([$orderId, $id_toko, $amount, 'snap_popup', 'pending']);
    } catch (PDOException $ignored) {
        // Abaikan jika tabel belum dibuat atau logging tidak diperlukan.
    }

    echo json_encode([
        'status' => 'success',
        'token' => $token,
        'redirect_url' => $response['redirect_url'] ?? null
    ]);
    exit;
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error Database: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    exit;
}
