<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login SaaS Kasir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">

    <div class="card shadow p-4" style="width: 400px;">
        <h3 class="text-center mb-4">Login Kasir Mini</h3>
        <form action="actions/auth_proses.php?action=login" method="POST">
            <div class="mb-3">
                <label>Email Toko / Username Kasir</label>

                <input type="text" name="email" class="form-control" placeholder="Masukkan email toko atau username kasir" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </form>
        <div class="text-center mt-3">
            Belum punya akun toko? <a href="register.php">Daftar di sini</a>
        </div>
    </div>

</body>

</html>