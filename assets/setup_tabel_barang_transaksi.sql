-- Jalankan script ini di phpMyAdmin / MySQL untuk membuat tabel barang dan transaksi
-- Database: db_inventory

-- Tabel untuk menyimpan data induk barang
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(20) UNIQUE,
    nama_barang VARCHAR(100),
    kategori VARCHAR(50),
    isi_kemasan VARCHAR(50) NULL,
    harga DECIMAL(10,2),
    stok INT DEFAULT 0
);

-- Tabel untuk mencatat histori barang masuk/keluar dan perubahan harga
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT,
    jenis_transaksi ENUM('Masuk', 'Keluar', 'Penyesuaian Harga'),
    jumlah INT,
    harga_baru DECIMAL(10,2) NULL, -- Diisi jika ada kenaikan/penurunan harga
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id)
);

