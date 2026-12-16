CREATE DATABASE IF NOT EXISTS db_kopi_senja;
USE db_kopi_senja;

CREATE TABLE karyawan (
    id_karyawan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(60) NOT NULL,
    jabatan VARCHAR(40) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(40) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(60) NOT NULL,
    role ENUM('owner','kasir') NOT NULL DEFAULT 'kasir',
    id_karyawan INT NULL,
    FOREIGN KEY (id_karyawan) REFERENCES karyawan(id_karyawan) ON DELETE SET NULL
);

CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(60) NOT NULL,
    kategori VARCHAR(30) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(20) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    nama_pelanggan VARCHAR(60) NOT NULL DEFAULT 'Pelanggan',
    metode_bayar ENUM('tunai','qris') NOT NULL DEFAULT 'tunai',
    total INT NOT NULL,
    bayar INT NOT NULL DEFAULT 0,
    kembalian INT NOT NULL DEFAULT 0,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
);

CREATE TABLE detail_transaksi (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_menu INT NOT NULL,
    nama_menu VARCHAR(60) NOT NULL,
    harga INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu)
);

CREATE TABLE absensi (
    id_absensi INT AUTO_INCREMENT PRIMARY KEY,
    id_karyawan INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME NULL,
    jam_pulang TIME NULL,
    keterangan VARCHAR(100) NOT NULL DEFAULT '',
    UNIQUE KEY unik_absensi (id_karyawan, tanggal),
    FOREIGN KEY (id_karyawan) REFERENCES karyawan(id_karyawan) ON DELETE CASCADE
);

CREATE TABLE stok_log (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_menu INT NOT NULL,
    perubahan INT NOT NULL,
    stok_akhir INT NOT NULL,
    keterangan VARCHAR(100) NOT NULL DEFAULT '',
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON DELETE CASCADE
);

INSERT INTO karyawan (nama, jabatan, no_hp) VALUES
('Rina Amelia', 'Kasir', '081234567801'),
('Dimas Prasetyo', 'Barista', '081234567802'),
('Salsa Nabila', 'Kasir', '081234567803'),
('Fajar Ramadhan', 'Dapur', '081234567804'),
('Putri Ayu Lestari', 'Pramusaji', '081234567805');

INSERT INTO users (username, password, nama, role, id_karyawan) VALUES
('owner', '$2y$10$myay2lSVonktRfkVcIbFFOqk3KQxcdKrE/zp9JGi26A2V90vM4fC6', 'Ratna Wijaya', 'owner', NULL),
('kasir', '$2y$10$KQW9.cOoO43OI/jIeXX0n.grQD5YWIZV1/nQpIz5LTftPMcXjn6oa', 'Rina Amelia', 'kasir', 1);

INSERT INTO menu (nama_menu, kategori, harga, stok) VALUES
('Es Kopi Senja', 'Kopi', 18000, 40),
('Kopi Susu Gula Aren', 'Kopi', 20000, 35),
('Americano', 'Kopi', 15000, 50),
('Cafe Latte', 'Kopi', 22000, 30),
('Matcha Latte', 'Non Kopi', 23000, 25),
('Red Velvet Latte', 'Non Kopi', 23000, 8),
('Coklat Klasik', 'Non Kopi', 20000, 28),
('Teh Melati', 'Non Kopi', 10000, 60),
('Croissant Mentega', 'Makanan', 18000, 12),
('Roti Bakar Coklat Keju', 'Makanan', 16000, 20),
('Kentang Goreng', 'Makanan', 17000, 7),
('Nasi Ayam Geprek', 'Makanan', 25000, 15);

INSERT INTO transaksi (kode_transaksi, id_user, nama_pelanggan, metode_bayar, total, bayar, kembalian, tanggal) VALUES
('KS-1001', 2, 'Budi', 'tunai', 36000, 50000, 14000, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 9 HOUR + INTERVAL 12 MINUTE),
('KS-1002', 2, 'Sari', 'qris', 43000, 43000, 0, DATE_SUB(CURDATE(), INTERVAL 6 DAY) + INTERVAL 13 HOUR + INTERVAL 5 MINUTE),
('KS-1003', 2, 'Andi', 'tunai', 25000, 25000, 0, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 10 HOUR + INTERVAL 40 MINUTE),
('KS-1004', 2, 'Maya', 'qris', 64000, 64000, 0, DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 16 HOUR + INTERVAL 22 MINUTE),
('KS-1005', 2, 'Rudi', 'tunai', 30000, 100000, 70000, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 8 HOUR + INTERVAL 55 MINUTE),
('KS-1006', 2, 'Dewi', 'qris', 41000, 41000, 0, DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 15 HOUR + INTERVAL 18 MINUTE),
('KS-1007', 2, 'Fikri', 'tunai', 68000, 100000, 32000, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 12 HOUR + INTERVAL 30 MINUTE),
('KS-1008', 2, 'Nia', 'qris', 40000, 40000, 0, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 19 HOUR + INTERVAL 7 MINUTE),
('KS-1009', 2, 'Hendra', 'tunai', 45000, 50000, 5000, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 9 HOUR + INTERVAL 48 MINUTE),
('KS-1010', 2, 'Lilis', 'qris', 82000, 82000, 0, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 17 HOUR + INTERVAL 26 MINUTE),
('KS-1011', 2, 'Yoga', 'tunai', 28000, 50000, 22000, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 11 HOUR + INTERVAL 15 MINUTE),
('KS-1012', 2, 'Tania', 'qris', 49000, 49000, 0, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 18 HOUR + INTERVAL 41 MINUTE),
('KS-1013', 2, 'Bagus', 'tunai', 38000, 50000, 12000, CURDATE() + INTERVAL 8 HOUR + INTERVAL 32 MINUTE),
('KS-1014', 2, 'Intan', 'qris', 61000, 61000, 0, CURDATE() + INTERVAL 10 HOUR + INTERVAL 9 MINUTE),
('KS-1015', 2, 'Pelanggan', 'tunai', 18000, 20000, 2000, CURDATE() + INTERVAL 12 HOUR + INTERVAL 47 MINUTE);

INSERT INTO detail_transaksi (id_transaksi, id_menu, nama_menu, harga, jumlah, subtotal) VALUES
(1, 1, 'Es Kopi Senja', 18000, 2, 36000),
(2, 2, 'Kopi Susu Gula Aren', 20000, 1, 20000),
(2, 5, 'Matcha Latte', 23000, 1, 23000),
(3, 12, 'Nasi Ayam Geprek', 25000, 1, 25000),
(4, 4, 'Cafe Latte', 22000, 2, 44000),
(4, 8, 'Teh Melati', 10000, 2, 20000),
(5, 3, 'Americano', 15000, 2, 30000),
(6, 1, 'Es Kopi Senja', 18000, 1, 18000),
(6, 6, 'Red Velvet Latte', 23000, 1, 23000),
(7, 12, 'Nasi Ayam Geprek', 25000, 2, 50000),
(7, 9, 'Croissant Mentega', 18000, 1, 18000),
(8, 7, 'Coklat Klasik', 20000, 1, 20000),
(8, 8, 'Teh Melati', 10000, 2, 20000),
(9, 2, 'Kopi Susu Gula Aren', 20000, 1, 20000),
(9, 12, 'Nasi Ayam Geprek', 25000, 1, 25000),
(10, 5, 'Matcha Latte', 23000, 2, 46000),
(10, 10, 'Roti Bakar Coklat Keju', 16000, 1, 16000),
(10, 8, 'Teh Melati', 10000, 2, 20000),
(11, 1, 'Es Kopi Senja', 18000, 1, 18000),
(11, 8, 'Teh Melati', 10000, 1, 10000),
(12, 4, 'Cafe Latte', 22000, 1, 22000),
(12, 11, 'Kentang Goreng', 17000, 1, 17000),
(12, 8, 'Teh Melati', 10000, 1, 10000),
(13, 1, 'Es Kopi Senja', 18000, 1, 18000),
(13, 2, 'Kopi Susu Gula Aren', 20000, 1, 20000),
(14, 12, 'Nasi Ayam Geprek', 25000, 1, 25000),
(14, 1, 'Es Kopi Senja', 18000, 2, 36000),
(15, 1, 'Es Kopi Senja', 18000, 1, 18000);

INSERT INTO absensi (id_karyawan, tanggal, jam_masuk, jam_pulang) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '07:55:00', '16:05:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '08:02:00', '16:10:00'),
(3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '15:58:00', '22:04:00'),
(4, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:01:00', '17:03:00'),
(5, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:00:00', '18:02:00'),
(1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '07:58:00', '16:01:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:05:00', '16:08:00'),
(3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '16:03:00', '22:01:00'),
(4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:57:00', '17:00:00'),
(1, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '07:52:00', '16:06:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:00:00', '16:04:00'),
(5, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '09:58:00', '18:05:00'),
(3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '15:55:00', '22:06:00'),
(4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:04:00', '17:02:00'),
(1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:59:00', '16:03:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:07:00', '16:12:00'),
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '16:01:00', '22:03:00'),
(5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:03:00', '18:00:00'),
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '07:56:00', '16:02:00'),
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:01:00', '16:07:00'),
(4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '08:59:00', '17:04:00'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:57:00', '18:03:00'),
(1, CURDATE(), '07:54:00', NULL),
(2, CURDATE(), '08:03:00', NULL),
(4, CURDATE(), '09:02:00', NULL);

INSERT INTO stok_log (id_menu, perubahan, stok_akhir, keterangan, tanggal) VALUES
(1, 50, 50, 'Stok awal pembukaan', DATE_SUB(CURDATE(), INTERVAL 7 DAY) + INTERVAL 7 HOUR),
(6, 10, 10, 'Restock dari supplier', DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 7 HOUR + INTERVAL 30 MINUTE),
(11, 10, 10, 'Restock dari supplier', DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 7 HOUR + INTERVAL 15 MINUTE);
