-- Safe run: Hapus tabel lama jika sudah ada sebelum membuat ulang skema
DROP TABLE IF EXISTS midtrans_payments;
DROP TABLE IF EXISTS expired_akun_premium;
DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS supplier;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS toko;
DROP TABLE IF EXISTS super_admin;

-- 1. Tabel Super Admin (Pemilik Aplikasi SaaS)
CREATE TABLE super_admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- 2. Tabel Toko (Tenant / Pengguna SaaS)
CREATE TABLE toko (
    id_toko INT AUTO_INCREMENT PRIMARY KEY,
    nama_toko VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    alamat TEXT,
    logo_toko VARCHAR(255) NULL, -- Khusus akun Premium
    status_langganan TINYINT(1) DEFAULT 0, -- 0 = Free, 1 = Premium
    premium_expired_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabel Kategori Barang
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    nama_kategori VARCHAR(100) NOT NULL,
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE
);

-- 4. Tabel Supplier
CREATE TABLE supplier (
    id_supplier INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    nama_supplier VARCHAR(100) NOT NULL,
    kontak VARCHAR(50),
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE
);

-- 5. Tabel Master Barang
CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    id_kategori INT NOT NULL,
    id_supplier INT,
    sku VARCHAR(100) NOT NULL,
    nama_barang VARCHAR(150) NOT NULL,
    harga_beli DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE,
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE SET NULL,
    UNIQUE KEY unique_sku_per_toko (id_toko, sku)
);

-- 6. Tabel Transaksi (Header Kasir)
CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    no_invoice VARCHAR(50) NOT NULL,
    tanggal_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_belanja DECIMAL(10,2) NOT NULL,
    uang_bayar DECIMAL(10,2) NOT NULL,
    kembalian DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE
);

-- 7. Tabel Detail Transaksi (Isi Keranjang Kasir)
CREATE TABLE detail_transaksi (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_barang INT NOT NULL,
    qty INT NOT NULL,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE
);

-- 8. Tabel Log Expired Akun Premium
CREATE TABLE expired_akun_premium (
    id_expired INT AUTO_INCREMENT PRIMARY KEY,
    id_toko INT NOT NULL,
    expired_at DATETIME NOT NULL,
    reason VARCHAR(255) DEFAULT 'Manual/Expired',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE
);

-- 9. Tabel Log Pembayaran Midtrans Sandbox
CREATE TABLE midtrans_payments (
    id_payment INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(100) NOT NULL,
    id_toko INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE
);