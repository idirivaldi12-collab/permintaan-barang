-- =====================================================
-- Database : db_permintaan_barang
-- Aplikasi : Sistem Permohonan Permintaan Barang Bidang Adminduk (DISDUKCAPIL)
-- Cara pakai: import via HeidiSQL / phpMyAdmin (Laragon)
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_permintaan_barang
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_permintaan_barang;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_permohonan, permohonan, barang_masuk, barang, kategori_barang, admin, lokasi;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- 1. LOKASI
-- -----------------------------------------------------
CREATE TABLE lokasi (
  id_lokasi      INT AUTO_INCREMENT PRIMARY KEY,
  kode_lokasi    VARCHAR(20) NOT NULL UNIQUE,
  nama_lokasi    VARCHAR(100) NOT NULL,
  jenis_lokasi   ENUM('gedung','kecamatan','mpp','rsud','gerai') NOT NULL,
  jumlah_posisi  INT NULL COMMENT 'jumlah loket/meja; NULL jika tidak ditentukan'
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. KATEGORI BARANG
-- -----------------------------------------------------
CREATE TABLE kategori_barang (
  id_kategori    INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori  VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. BARANG
-- -----------------------------------------------------
CREATE TABLE barang (
  id_barang    INT AUTO_INCREMENT PRIMARY KEY,
  id_kategori  INT NOT NULL,
  nama_barang  VARCHAR(100) NOT NULL,
  satuan       VARCHAR(20) NOT NULL DEFAULT 'pcs',
  stok         INT NOT NULL DEFAULT 0,
  FOREIGN KEY (id_kategori) REFERENCES kategori_barang(id_kategori)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. ADMIN (1 super_admin + 3 admin)
-- -----------------------------------------------------
CREATE TABLE admin (
  id_admin      INT AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL COMMENT 'hash dari password_hash()',
  role          ENUM('super_admin','admin') NOT NULL DEFAULT 'admin',
  status_aktif  ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. BARANG MASUK (suplai ke gudang)
-- -----------------------------------------------------
CREATE TABLE barang_masuk (
  id_masuk       INT AUTO_INCREMENT PRIMARY KEY,
  id_barang      INT NOT NULL,
  id_admin       INT NOT NULL,
  jumlah         INT NOT NULL,
  tanggal_masuk  DATE NOT NULL,
  keterangan     VARCHAR(255) NULL,
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang),
  FOREIGN KEY (id_admin)  REFERENCES admin(id_admin)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 6. PERMOHONAN
-- -----------------------------------------------------
CREATE TABLE permohonan (
  id_permohonan      INT AUTO_INCREMENT PRIMARY KEY,
  kode_permohonan    VARCHAR(20) NOT NULL UNIQUE COMMENT 'contoh: REQ-20261112-001',
  nama_pemohon       VARCHAR(100) NOT NULL,
  email              VARCHAR(100) NOT NULL,
  no_hp              VARCHAR(20) NOT NULL,
  id_lokasi          INT NOT NULL,
  posisi_kerja       VARCHAR(50) NOT NULL COMMENT 'contoh: Loket 5 / Meja 12',
  status             ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  status_pengambilan ENUM('belum_diambil','sudah_diambil') NOT NULL DEFAULT 'belum_diambil',
  id_admin           INT NULL COMMENT 'admin yang memproses',
  tanggal_pengajuan  DATETIME DEFAULT CURRENT_TIMESTAMP,
  tanggal_diproses   DATETIME NULL,
  tanggal_diambil    DATETIME NULL,
  FOREIGN KEY (id_lokasi) REFERENCES lokasi(id_lokasi),
  FOREIGN KEY (id_admin)  REFERENCES admin(id_admin)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 7. DETAIL PERMOHONAN
-- -----------------------------------------------------
CREATE TABLE detail_permohonan (
  id_detail      INT AUTO_INCREMENT PRIMARY KEY,
  id_permohonan  INT NOT NULL,
  id_barang      INT NOT NULL,
  jumlah         INT NOT NULL,
  FOREIGN KEY (id_permohonan) REFERENCES permohonan(id_permohonan) ON DELETE CASCADE,
  FOREIGN KEY (id_barang)     REFERENCES barang(id_barang)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL
-- =====================================================

-- LOKASI -------------------------------------------------
INSERT INTO lokasi (kode_lokasi, nama_lokasi, jenis_lokasi, jumlah_posisi) VALUES
('GD-A',  'Gedung A',                 'gedung', 15),
('GD-B',  'Gedung B',           'gedung', 50),
('GD-G',  'Gedung G',    'gedung', 28),
('MPP-TK','MPP Tekno',                        'mpp',    7),
('MPP-CK','MPP Cikampek',                     'mpp',    4),
('RSUD-RD','RSUD Rengasdengklok',             'rsud',   3),
('GR-MCK','Gerai Mall Cikampek',              'gerai',  2);

-- 30 kecamatan (kode wilayah 01-30)
INSERT INTO lokasi (kode_lokasi, nama_lokasi, jenis_lokasi, jumlah_posisi) VALUES
('KEC-01','Kecamatan Karawang Barat','kecamatan',NULL),
('KEC-02','Kecamatan Pangkalan','kecamatan',NULL),
('KEC-03','Kecamatan Telukjambe Timur','kecamatan',NULL),
('KEC-04','Kecamatan Ciampel','kecamatan',NULL),
('KEC-05','Kecamatan Klari','kecamatan',NULL),
('KEC-06','Kecamatan Rengasdengklok','kecamatan',NULL),
('KEC-07','Kecamatan Kutawaluya','kecamatan',NULL),
('KEC-08','Kecamatan Batujaya','kecamatan',NULL),
('KEC-09','Kecamatan Tirtajaya','kecamatan',NULL),
('KEC-10','Kecamatan Pedes','kecamatan',NULL),
('KEC-11','Kecamatan Cibuaya','kecamatan',NULL),
('KEC-12','Kecamatan Pakisjaya','kecamatan',NULL),
('KEC-13','Kecamatan Cikampek','kecamatan',NULL),
('KEC-14','Kecamatan Jatisari','kecamatan',NULL),
('KEC-15','Kecamatan Cilamaya Wetan','kecamatan',NULL),
('KEC-16','Kecamatan Tirtamulya','kecamatan',NULL),
('KEC-17','Kecamatan Telagasari','kecamatan',NULL),
('KEC-18','Kecamatan Rawamerta','kecamatan',NULL),
('KEC-19','Kecamatan Lemahabang','kecamatan',NULL),
('KEC-20','Kecamatan Tempuran','kecamatan',NULL),
('KEC-21','Kecamatan Majalaya','kecamatan',NULL),
('KEC-22','Kecamatan Jayakerta','kecamatan',NULL),
('KEC-23','Kecamatan Cilamaya Kulon','kecamatan',NULL),
('KEC-24','Kecamatan Banyusari','kecamatan',NULL),
('KEC-25','Kecamatan Kotabaru','kecamatan',NULL),
('KEC-26','Kecamatan Karawang Timur','kecamatan',NULL),
('KEC-27','Kecamatan Telukjambe Barat','kecamatan',NULL),
('KEC-28','Kecamatan Tegalwaru','kecamatan',NULL),
('KEC-29','Kecamatan Purwasari','kecamatan',NULL),
('KEC-30','Kecamatan Cilebar','kecamatan',NULL);

-- KATEGORI -----------------------------------------------
INSERT INTO kategori_barang (id_kategori, nama_kategori) VALUES
(1,'Alat Tulis'),
(2,'Kertas'),
(3,'Amplop, Map & Arsip'),
(4,'Perekat & Lakban'),
(5,'Penjepit & Staples'),
(6,'Tinta & Toner'),
(7,'Elektronik & Baterai'),
(8,'Perlengkapan Lain');

-- BARANG (71 jenis; stok awal 0, isi lewat menu Barang Masuk) ---
INSERT INTO barang (id_kategori, nama_barang, satuan, stok) VALUES
-- Amplop, Map & Arsip
(3,'Amplop Coklat Panjang','pak',0),
(3,'Amplop Putih Panjang','pak',0),
(3,'Bindex','pcs',0),
(3,'Box Arsip','pcs',0),
(3,'Map Kertas Polos','pcs',0),
(3,'Map Plastik Kancing','pcs',0),
(3,'Map Plastik Transparan','pcs',0),
(3,'Plastik Bindex','pak',0),
-- Alat Tulis
(1,'Ballpoint Balliner','pcs',0),
(1,'Ballpoint Gel','pcs',0),
(1,'Ballpoint Gel Liner Biru','pcs',0),
(1,'Ballpoint Picollo','pcs',0),
(1,'Ballpoint Standard','pcs',0),
(1,'Correction Tape','pcs',0),
(1,'Isi Ballpoint Gel','pcs',0),
(1,'Spidol Marker Snowman','pcs',0),
(1,'Spidol Snowman Biru Kecil','pcs',0),
(1,'Stabillo','pcs',0),
(1,'Stand Pen Gel','pcs',0),
(1,'Tipe X','pcs',0),
-- Elektronik & Baterai
(7,'Baterai AA','pcs',0),
(7,'Baterai AAA','pcs',0),
(7,'Keyboard Kabel','unit',0),
(7,'Mouse Wireless','unit',0),
-- Penjepit & Staples
(5,'Binder Clip No 105','kotak',0),
(5,'Binder Clip No 107','kotak',0),
(5,'Binder Clip No 155','kotak',0),
(5,'Binder Clip No 200','kotak',0),
(5,'Binder Clip No 260','kotak',0),
(5,'Isi Staples No 10','kotak',0),
(5,'Isi Staples No 3','kotak',0),
(5,'Isi Staples No 50','kotak',0),
(5,'Staples No 10','pcs',0),
(5,'Trigonal Clip','kotak',0),
-- Perlengkapan Lain
(8,'Cutter','pcs',0),
(8,'Gunting','pcs',0),
(8,'Isi Cutter','pak',0),
(8,'Karung','pcs',0),
(8,'Plastik Roll','roll',0),
(8,'Tissue Kering','pak',0),
-- Perekat & Lakban
(4,'Double Tip 2M','roll',0),
(4,'Lakban Bening','roll',0),
(4,'Lakban Coklat','roll',0),
(4,'Lakban Hitam','roll',0),
(4,'Post It Sign Here (tandatangan)','pak',0),
(4,'Post It Sticky Notes','pak',0),
-- Kertas
(2,'Kertas Buffalo F4 Biru','rim',0),
(2,'Kertas Buffalo F4 Putih','rim',0),
(2,'Kertas F4 70gram','rim',0),
(2,'Kertas F4 80gram','rim',0),
(2,'Kertas Foto Glossy','pak',0),
(2,'Kertas HVS A4 70gram','rim',0),
(2,'Kertas HVS A4 80gram','rim',0),
-- Tinta & Toner
(6,'Tinta Brother Black','botol',0),
(6,'Tinta Brother Cyan (Blue)','botol',0),
(6,'Tinta Brother Magenta (Pink)','botol',0),
(6,'Tinta Brother Yellow','botol',0),
(6,'Tinta Epson 001 Black','botol',0),
(6,'Tinta Epson 001 Cyan (Blue)','botol',0),
(6,'Tinta Epson 001 Magenta (Pink)','botol',0),
(6,'Tinta Epson 001 Yellow','botol',0),
(6,'Tinta Epson 003 Black','botol',0),
(6,'Tinta Epson 003 Cyan (Blue)','botol',0),
(6,'Tinta Epson 003 Magenta (Pink)','botol',0),
(6,'Tinta Epson 003 Yellow','botol',0),
(6,'Tinta Epson 664 Black','botol',0),
(6,'Tinta Epson 664 Cyan (Blue)','botol',0),
(6,'Tinta Epson 664 Magenta (Pink)','botol',0),
(6,'Tinta Epson 664 Yellow','botol',0),
(6,'Tinta Epson 774 Black','botol',0),
(6,'Toner Printer HP','pcs',0);

-- Catatan: akun admin (1 super_admin + 3 admin) dibuat lewat file
-- setup_admin.php agar password di-hash dengan password_hash() PHP.
