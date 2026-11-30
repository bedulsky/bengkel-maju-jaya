-- ============================================================
-- DATABASE APLIKASI BENGKEL KENDARAAN
-- ============================================================
CREATE DATABASE IF NOT EXISTS bengkel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bengkel_db;

-- ============================================================
-- TABEL PENGGUNA (pelanggan, mekanik, admin)
-- ============================================================
CREATE TABLE users (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nama      VARCHAR(100) NOT NULL,
  username  VARCHAR(50)  NULL UNIQUE,          -- khusus login admin
  no_hp     VARCHAR(20)  NOT NULL UNIQUE,      -- identitas pelanggan saat booking
  alamat    TEXT NULL,
  email     VARCHAR(100) NULL,
  password  VARCHAR(255) NULL,                 -- hash password (admin)
  role      ENUM('pelanggan','mekanik','admin') DEFAULT 'pelanggan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL KENDARAAN MILIK PELANGGAN
-- ============================================================
CREATE TABLE kendaraan (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  plat_nomor VARCHAR(20) NOT NULL UNIQUE,
  merek      VARCHAR(50) NOT NULL,
  tipe       VARCHAR(50) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABEL SPAREPART (stok toko)
-- ============================================================
CREATE TABLE sparepart (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(20)  NOT NULL UNIQUE,
  nama        VARCHAR(100) NOT NULL,
  kategori    VARCHAR(50)  NULL,
  harga       DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok        INT NOT NULL DEFAULT 0,
  stok_minimal INT NOT NULL DEFAULT 5,         -- ambang batas stok menipis
  satuan      VARCHAR(20) DEFAULT 'pcs',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL JASA LAYANAN BENGKEL
-- ============================================================
CREATE TABLE layanan (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  kode       VARCHAR(20)  NOT NULL UNIQUE,
  nama       VARCHAR(100) NOT NULL,
  deskripsi  TEXT NULL,
  harga      DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABEL TRANSAKSI SERVIS (booking servis)
-- ============================================================
CREATE TABLE transaksi_servis (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi  VARCHAR(20) NOT NULL UNIQUE,         -- format: SRV-XXXXXXXX
  user_id         INT NOT NULL,
  kendaraan_id    INT NOT NULL,
  mekanik_id      INT NULL,
  tanggal_booking DATE NOT NULL,
  jam_booking     TIME NOT NULL,
  keluhan         TEXT NULL,
  status          ENUM('booking','proses','selesai','batal') DEFAULT 'booking',
  total_biaya     DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)      REFERENCES users(id),
  FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id),
  FOREIGN KEY (mekanik_id)  REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- RINCIAN JASA LAYANAN PER TRANSAKSI SERVIS
-- ============================================================
CREATE TABLE detail_servis_layanan (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_servis_id INT NOT NULL,
  layanan_id         INT NOT NULL,
  qty                INT NOT NULL DEFAULT 1,
  harga_satuan       DECIMAL(12,2) NOT NULL,   -- snapshot harga saat transaksi
  subtotal           DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (transaksi_servis_id) REFERENCES transaksi_servis(id) ON DELETE CASCADE,
  FOREIGN KEY (layanan_id)         REFERENCES layanan(id)
) ENGINE=InnoDB;

-- ============================================================
-- RINCIAN SPAREPART PER TRANSAKSI SERVIS
-- ============================================================
CREATE TABLE detail_servis_sparepart (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_servis_id INT NOT NULL,
  sparepart_id       INT NOT NULL,
  qty                INT NOT NULL DEFAULT 1,
  harga_satuan       DECIMAL(12,2) NOT NULL,
  subtotal           DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (transaksi_servis_id) REFERENCES transaksi_servis(id) ON DELETE CASCADE,
  FOREIGN KEY (sparepart_id)        REFERENCES sparepart(id)
) ENGINE=InnoDB;

-- ============================================================
-- KERANJANG BELANJA SPAREPART (guest, berbasis session)
-- ============================================================
CREATE TABLE keranjang_sparepart (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  session_id   VARCHAR(64) NOT NULL,
  sparepart_id INT NOT NULL,
  qty          INT NOT NULL DEFAULT 1,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TRANSAKSI PEMBELIAN SPAREPART (hasil checkout)
-- ============================================================
CREATE TABLE transaksi_pembelian_sparepart (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi   VARCHAR(20) NOT NULL UNIQUE,       -- format: BYS-XXXXXXXX
  user_id          INT NULL,                          -- diisi bila no_hp terdaftar
  nama_pemesan     VARCHAR(100) NOT NULL,
  no_hp            VARCHAR(20) NOT NULL,
  alamat           TEXT NULL,                         -- wajib bila metode = dikirim
  metode           ENUM('dikirim','ambil') DEFAULT 'ambil',
  metode_pembayaran ENUM('transfer','cod','qris') DEFAULT 'cod',
  total            DECIMAL(12,2) NOT NULL DEFAULT 0,
  status           ENUM('menunggu','diproses','dikirim','selesai','batal') DEFAULT 'menunggu',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- RINCIAN ITEM PEMBELIAN SPAREPART
-- ============================================================
CREATE TABLE detail_pembelian_sparepart (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_pembelian_id INT NOT NULL,
  sparepart_id          INT NOT NULL,
  qty                   INT NOT NULL DEFAULT 1,
  harga_satuan          DECIMAL(12,2) NOT NULL,
  subtotal              DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (transaksi_pembelian_id) REFERENCES transaksi_pembelian_sparepart(id) ON DELETE CASCADE,
  FOREIGN KEY (sparepart_id)          REFERENCES sparepart(id)
) ENGINE=InnoDB;

-- ============================================================
-- DATA AWAL (SEED)
-- ============================================================
INSERT INTO users (nama, username, no_hp, alamat, password, role) VALUES
('Administrator', 'admin', '081200000001', 'Jl. Merdeka No. 45, Jakarta', 'admin123', 'admin'),
('Budi Santoso',  'budi',  '081200000002', NULL, 'mekanik123', 'mekanik'),
('Andi Wijaya',   'andi',  '081200000003', NULL, 'mekanik123', 'mekanik'),
('Sinta Dewi',    NULL,    '081311112223', 'Jl. Kenanga No. 5, Jakarta', NULL, 'pelanggan');

INSERT INTO kendaraan (user_id, plat_nomor, merek, tipe) VALUES
(4, 'B 1234 ABC', 'Honda Beat', '2020'),
(4, 'B 5678 XYZ', 'Toyota Avanza', '2019');

INSERT INTO sparepart (kode, nama, kategori, harga, stok, stok_minimal, satuan) VALUES
('SPR-001', 'Oli Mesin Full Synthetic 4T 1L', 'Pelumas',       95000,  40, 10, 'botol'),
('SPR-002', 'Filter Oli Honda Beat',           'Filter',        45000,  25,  5, 'pcs'),
('SPR-003', 'Filter Udara Yamaha Aerox',       'Filter',        55000,   3,  5, 'pcs'),
('SPR-004', 'Busi NGK Iridium',                'Busi',          85000,  30,  8, 'pcs'),
('SPR-005', 'Kampas Rem Depan Vario 125',      'Rem',           65000,   2,  5, 'set'),
('SPR-006', 'Aki GS 12V 5Ah',                  'Kelistrikan', 320000,  12,  4, 'pcs'),
('SPR-007', 'Ban Tubeless 90/80-14',           'Ban',          210000,   8,  3, 'pcs'),
('SPR-008', 'Lampu Depan LED Vario',           'Lampu',        120000,  15,  5, 'pcs'),
('SPR-009', 'Minyak Rem DOT 3',                'Oli',           25000,  20,  5, 'botol'),
('SPR-010', 'Wiper Fluid 500ml',               'Cairan',        18000,  50, 10, 'botol');

INSERT INTO layanan (kode, nama, deskripsi, harga) VALUES
('LY-01', 'Ganti Oli & Filter',   'Penggantian oli mesin dan filter oli standar bengkel.', 75000),
('LY-02', 'Tune Up Mesin',        'Pengecekan menyeluruh mesin, klep, dan pengaturan karburator/injeksi.', 150000),
('LY-03', 'Servis Komplet Rem',   'Pembersihan dan penggantian kampas rem depan/belakang.', 120000),
('LY-04', 'Servis & Isi Freon AC','Pengecekan kebocoran, isi freon, dan pembersihan kabin.', 200000),
('LY-05', 'Balancing & Spooring', 'Perataan ban dan pengukuran sudut kemudi.', 60000),
('LY-06', 'Perawatan Lengkap',    'Cuci menyeluruh, lubrikasi rantai, dan cek 20 titik kendaraan.', 50000);

-- Contoh transaksi servis (untuk demo dashboard)
INSERT INTO transaksi_servis
(kode_transaksi, user_id, kendaraan_id, mekanik_id, tanggal_booking, jam_booking, keluhan, status, total_biaya) VALUES
('SRV-DEMO0001', 4, 1, 2, CURDATE(), '09:00:00', 'Oli perlu diganti, suara mesin agak kasar', 'selesai', 170000),
('SRV-DEMO0002', 4, 2, NULL, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '13:00:00', 'Rem depan terasa blong saat hujan', 'booking', 0);

INSERT INTO detail_servis_layanan (transaksi_servis_id, layanan_id, qty, harga_satuan, subtotal) VALUES
(1, 1, 1, 75000, 75000);

INSERT INTO detail_servis_sparepart (transaksi_servis_id, sparepart_id, qty, harga_satuan, subtotal) VALUES
(1, 1, 1, 95000, 95000);

-- Contoh transaksi pembelian sparepart (untuk demo dashboard)
INSERT INTO transaksi_pembelian_sparepart
(kode_transaksi, user_id, nama_pemesan, no_hp, alamat, metode, metode_pembayaran, total, status) VALUES
('BYS-DEMO0001', 4, 'Sinta Dewi', '081311112223', 'Jl. Kenanga No. 5, Jakarta', 'dikirim', 'transfer', 95000, 'selesai');

INSERT INTO detail_pembelian_sparepart (transaksi_pembelian_id, sparepart_id, qty, harga_satuan, subtotal) VALUES
(1, 1, 1, 95000, 95000);


DROP DATABASE dbsiakad;
CREATE DATABASE dbsiakad;
USE dbsiakad;

CREATE TABLE students (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dokumen VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE students
ADD COLUMN registration_number VARCHAR(20) NULL;

UPDATE students
SET registration_number = CASE id
    WHEN 1 THEN '261234001'
    WHEN 2 THEN '261234002'
    ELSE registration_number
END
WHERE id IN (1, 2);

SELECT MAX(
    CAST(RIGHT(registration_number, 3) AS UNSIGNED)
) AS last_sequence
FROM students
WHERE registration_number LIKE '26%';


SELECT * FROM students;
SELECT * from students;