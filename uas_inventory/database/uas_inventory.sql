-- UAS Pemrograman Web - Inventory Management
-- Perlu MySQL 8.0.16+ atau MariaDB 10.2+ (CHECK constraint ditegakkan).
-- Aman diimpor ulang: tabel lama dihapus dulu (data lama hilang).
-- Tabel users sengaja kosong: buat admin lewat seed_admin.php.

CREATE DATABASE IF NOT EXISTS uas_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE uas_inventory;

DROP TABLE IF EXISTS transaksi_stok;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS supplier;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE,
  keterangan VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE supplier (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  email VARCHAR(100) NULL,
  alamat VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tidak ada kolom stok: stok = SUM(masuk) - SUM(keluar) dari transaksi_stok.
CREATE TABLE barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  kategori_id INT NOT NULL,
  supplier_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_barang_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_barang_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi_stok (
  id INT AUTO_INCREMENT PRIMARY KEY,
  barang_id INT NOT NULL,
  jenis ENUM('masuk','keluar') NOT NULL,
  jumlah INT NOT NULL,
  tanggal DATE NOT NULL,
  keterangan VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_jumlah_positif CHECK (jumlah > 0),
  CONSTRAINT fk_transaksi_barang FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== Data contoh =====
INSERT INTO kategori (id, nama, keterangan) VALUES
  (1, 'Alat Tulis', 'Perlengkapan menulis dan kertas'),
  (2, 'Elektronik', 'Perangkat dan aksesori komputer'),
  (3, 'Konsumsi', 'Makanan dan minuman kantor');

INSERT INTO supplier (id, nama, telepon, email, alamat) VALUES
  (1, 'PT Sinar Kertas', '0315551001', 'sales@sinarkertas.example', 'Jl. Rungkut Industri 12, Surabaya'),
  (2, 'CV Digital Makmur', '0315551002', 'order@digitalmakmur.example', 'Jl. Raya Darmo 45, Surabaya'),
  (3, 'UD Sumber Segar', '0315551003', NULL, 'Jl. Keputih Tegal 7, Surabaya');

INSERT INTO barang (id, kode, nama, satuan, kategori_id, supplier_id) VALUES
  (1, 'BRG001', 'Pulpen Hitam', 'pcs', 1, 1),
  (2, 'BRG002', 'Kertas A4 80gr', 'rim', 1, 1),
  (3, 'BRG003', 'Spidol Whiteboard', 'pcs', 1, 1),
  (4, 'BRG004', 'Mouse Wireless', 'unit', 2, 2),
  (5, 'BRG005', 'Kabel HDMI 2m', 'pcs', 2, 2),
  (6, 'BRG006', 'Flashdisk 32GB', 'pcs', 2, 2),
  (7, 'BRG007', 'Air Mineral 600ml', 'dus', 3, 3),
  (8, 'BRG008', 'Kopi Sachet', 'box', 3, 3);

-- Tanggal relatif terhadap hari impor: bulan lalu (awal bulan - k hari) dan bulan ini (tidak melewati hari ini).
SET @awal := DATE_FORMAT(CURDATE(), '%Y-%m-01');

INSERT INTO transaksi_stok (barang_id, jenis, jumlah, tanggal, keterangan) VALUES
  -- bulan lalu
  (1, 'masuk', 100, @awal - INTERVAL 20 DAY, 'Stok awal'),
  (2, 'masuk',  20, @awal - INTERVAL 20 DAY, 'Stok awal'),
  (3, 'masuk',  24, @awal - INTERVAL 19 DAY, 'Stok awal'),
  (4, 'masuk',  15, @awal - INTERVAL 18 DAY, 'Pembelian awal'),
  (5, 'masuk',  12, @awal - INTERVAL 18 DAY, 'Pembelian awal'),
  (6, 'masuk',  10, @awal - INTERVAL 17 DAY, 'Pembelian awal'),
  (7, 'masuk',  30, @awal - INTERVAL 15 DAY, 'Stok awal'),
  (8, 'masuk',  10, @awal - INTERVAL 15 DAY, 'Stok awal'),
  (1, 'keluar', 40, @awal - INTERVAL 8 DAY,  'Dipakai kantor'),
  (4, 'keluar',  5, @awal - INTERVAL 5 DAY,  'Diserahkan ke staf baru'),
  -- bulan ini
  (1, 'masuk',  50, LEAST(CURDATE(), @awal), 'Restock'),
  (2, 'keluar', 16, LEAST(CURDATE(), @awal + INTERVAL 1 DAY), 'Kebutuhan cetak ujian'),
  (7, 'keluar', 12, LEAST(CURDATE(), @awal + INTERVAL 2 DAY), 'Rapat bulanan'),
  (6, 'keluar',  8, LEAST(CURDATE(), @awal + INTERVAL 3 DAY), 'Dibagikan ke dosen'),
  (8, 'keluar',  5, LEAST(CURDATE(), @awal + INTERVAL 4 DAY), 'Pantry'),
  (3, 'keluar', 10, LEAST(CURDATE(), @awal + INTERVAL 5 DAY), 'Ruang kelas');
