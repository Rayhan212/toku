<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar SaaS Kasir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">

<div class="card shadow p-4" style="width: 450px;">
    <h3 class="text-center mb-4">Daftar Toko Baru</h3>
    <form action="actions/auth_proses.php?action=register" method="POST">
        <div class="mb-3">
            <label>Nama Toko</label>
            <input type="text" name="nama_toko" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email (Untuk Login)</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Alamat Toko</label>
            <textarea name="alamat" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-success w-100">Daftar Sekarang</button>
    </form>
    <div class="text-center mt-3">
        Sudah punya akun? <a href="index.php">Kembali ke Login</a>
    </div>
</div>

</body>
</html>