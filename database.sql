-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: bengkel_db
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `detail_pembelian_sparepart`
--

DROP TABLE IF EXISTS `detail_pembelian_sparepart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pembelian_sparepart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transaksi_pembelian_id` int NOT NULL,
  `sparepart_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transaksi_pembelian_id` (`transaksi_pembelian_id`),
  KEY `sparepart_id` (`sparepart_id`),
  CONSTRAINT `detail_pembelian_sparepart_ibfk_1` FOREIGN KEY (`transaksi_pembelian_id`) REFERENCES `transaksi_pembelian_sparepart` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detail_pembelian_sparepart_ibfk_2` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pembelian_sparepart`
--

LOCK TABLES `detail_pembelian_sparepart` WRITE;
/*!40000 ALTER TABLE `detail_pembelian_sparepart` DISABLE KEYS */;
INSERT INTO `detail_pembelian_sparepart` VALUES (1,1,1,1,95000.00,95000.00),(2,1,1,1,95000.00,95000.00);
/*!40000 ALTER TABLE `detail_pembelian_sparepart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_servis_layanan`
--

DROP TABLE IF EXISTS `detail_servis_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_servis_layanan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transaksi_servis_id` int NOT NULL,
  `layanan_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transaksi_servis_id` (`transaksi_servis_id`),
  KEY `layanan_id` (`layanan_id`),
  CONSTRAINT `detail_servis_layanan_ibfk_1` FOREIGN KEY (`transaksi_servis_id`) REFERENCES `transaksi_servis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detail_servis_layanan_ibfk_2` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_servis_layanan`
--

LOCK TABLES `detail_servis_layanan` WRITE;
/*!40000 ALTER TABLE `detail_servis_layanan` DISABLE KEYS */;
INSERT INTO `detail_servis_layanan` VALUES (1,1,1,1,75000.00,75000.00),(2,1,1,1,75000.00,75000.00);
/*!40000 ALTER TABLE `detail_servis_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_servis_sparepart`
--

DROP TABLE IF EXISTS `detail_servis_sparepart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_servis_sparepart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transaksi_servis_id` int NOT NULL,
  `sparepart_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `transaksi_servis_id` (`transaksi_servis_id`),
  KEY `sparepart_id` (`sparepart_id`),
  CONSTRAINT `detail_servis_sparepart_ibfk_1` FOREIGN KEY (`transaksi_servis_id`) REFERENCES `transaksi_servis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detail_servis_sparepart_ibfk_2` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_servis_sparepart`
--

LOCK TABLES `detail_servis_sparepart` WRITE;
/*!40000 ALTER TABLE `detail_servis_sparepart` DISABLE KEYS */;
INSERT INTO `detail_servis_sparepart` VALUES (1,1,1,1,95000.00,95000.00),(2,1,1,1,95000.00,95000.00);
/*!40000 ALTER TABLE `detail_servis_sparepart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kendaraan`
--

DROP TABLE IF EXISTS `kendaraan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kendaraan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `plat_nomor` varchar(20) NOT NULL,
  `merek` varchar(50) NOT NULL,
  `tipe` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plat_nomor` (`plat_nomor`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `kendaraan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kendaraan`
--

LOCK TABLES `kendaraan` WRITE;
/*!40000 ALTER TABLE `kendaraan` DISABLE KEYS */;
INSERT INTO `kendaraan` VALUES (1,4,'B 1234 ABC','Honda Beat','2020','2026-11-30 11:59:44'),(2,4,'B 5678 XYZ','Toyota Avanza','2019','2026-11-30 11:59:44');
/*!40000 ALTER TABLE `kendaraan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keranjang_sparepart`
--

DROP TABLE IF EXISTS `keranjang_sparepart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `keranjang_sparepart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL,
  `sparepart_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sparepart_id` (`sparepart_id`),
  CONSTRAINT `keranjang_sparepart_ibfk_1` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keranjang_sparepart`
--

LOCK TABLES `keranjang_sparepart` WRITE;
/*!40000 ALTER TABLE `keranjang_sparepart` DISABLE KEYS */;
/*!40000 ALTER TABLE `keranjang_sparepart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `layanan`
--

DROP TABLE IF EXISTS `layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `layanan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text,
  `harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `layanan`
--

LOCK TABLES `layanan` WRITE;
/*!40000 ALTER TABLE `layanan` DISABLE KEYS */;
INSERT INTO `layanan` VALUES (1,'LY-01','Ganti Oli & Filter','Penggantian oli mesin dan filter oli standar bengkel.',75000.00,'2026-11-30 11:59:44'),(2,'LY-02','Tune Up Mesin','Pengecekan menyeluruh mesin, klep, dan pengaturan karburator/injeksi.',150000.00,'2026-11-30 11:59:44'),(3,'LY-03','Servis Komplet Rem','Pembersihan dan penggantian kampas rem depan/belakang.',120000.00,'2026-11-30 11:59:44'),(4,'LY-04','Servis & Isi Freon AC','Pengecekan kebocoran, isi freon, dan pembersihan kabin.',200000.00,'2026-11-30 11:59:44'),(5,'LY-05','Balancing & Spooring','Perataan ban dan pengukuran sudut kemudi.',60000.00,'2026-11-30 11:59:44'),(6,'LY-06','Perawatan Lengkap','Cuci menyeluruh, lubrikasi rantai, dan cek 20 titik kendaraan.',50000.00,'2026-11-30 11:59:44'),(13,'SRV-001','Servis Ringan & Tune-Up','Pembersihan throttle body/karburator, cek busi, filter udara, setel klep, dan penyetelan standar mesin.',85000.00,'2026-11-30 12:07:52'),(14,'SRV-002','Ganti Oli & Cek 15 Titik','Jasa penggantian oli mesin & gardan disertai pengecekan tekanan ban, rem, rantai/CVT, dan kelistrikan.',35000.00,'2026-11-30 12:07:52'),(15,'SRV-003','Servis CVT Lengkap','Bongkar dan pembersihan area CVT, pelumasan pulley, pengecekan roller, v-belt, serta kampas ganda.',75000.00,'2026-11-30 12:07:52'),(16,'SRV-004','Kuras & Servis Sistem Rem','Pembersihan kaliper, pengecekan ketebalan kampas rem depan-belakang, serta penggantian minyak rem.',55000.00,'2026-11-30 12:07:52'),(17,'SRV-005','Overhaul / Turun Mesin Ringan','Pembersihan kerak ruang bakar, skir klep, penggantian paking silinder, dan penyetelan kompresi mesin.',350000.00,'2026-11-30 12:07:52'),(18,'SRV-006','Injeksi Cleaner & Reset ECU','Pembersihan injektor menggunakan cairan khusus dan reset pembacaan sensor ECU menggunakan scanner.',95000.00,'2026-11-30 12:07:52');
/*!40000 ALTER TABLE `layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sparepart`
--

DROP TABLE IF EXISTS `sparepart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sparepart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stok` int NOT NULL DEFAULT '0',
  `stok_minimal` int NOT NULL DEFAULT '5',
  `satuan` varchar(20) DEFAULT 'pcs',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sparepart`
--

LOCK TABLES `sparepart` WRITE;
/*!40000 ALTER TABLE `sparepart` DISABLE KEYS */;
INSERT INTO `sparepart` VALUES (1,'SPR-001','Oli Mesin Full Synthetic 4T 1L','Pelumas',95000.00,40,10,'botol','2026-11-30 11:59:44'),(2,'SPR-002','Filter Oli Honda Beat','Filter',45000.00,25,5,'pcs','2026-11-30 11:59:44'),(3,'SPR-003','Filter Udara Yamaha Aerox','Filter',55000.00,3,5,'pcs','2026-11-30 11:59:44'),(4,'SPR-004','Busi NGK Iridium','Busi',85000.00,30,8,'pcs','2026-11-30 11:59:44'),(5,'SPR-005','Kampas Rem Depan Vario 125','Rem',65000.00,2,5,'set','2026-11-30 11:59:44'),(6,'SPR-006','Aki GS 12V 5Ah','Kelistrikan',320000.00,12,4,'pcs','2026-11-30 11:59:44'),(7,'SPR-007','Ban Tubeless 90/80-14','Ban',210000.00,8,3,'pcs','2026-11-30 11:59:44'),(8,'SPR-008','Lampu Depan LED Vario','Lampu',120000.00,15,5,'pcs','2026-11-30 11:59:44'),(9,'SPR-009','Minyak Rem DOT 3','Oli',25000.00,20,5,'botol','2026-11-30 11:59:44'),(10,'SPR-010','Wiper Fluid 500ml','Cairan',18000.00,50,10,'botol','2026-11-30 11:59:44'),(21,'PRT-001','Oli Mesin Yamalube Super Matic 1L','Oli & Pelumas',68000.00,24,5,'botol','2026-11-30 12:07:52'),(22,'PRT-002','Oli Mesin Shell Advance AX7 1L','Oli & Pelumas',72000.00,18,5,'botol','2026-11-30 12:07:52'),(23,'PRT-003','Oli Gardan / Gear Oil 120ml','Oli & Pelumas',18000.00,30,8,'botol','2026-11-30 12:07:52'),(24,'PRT-004','Kampas Rem Depan Cakram Original','Sistem Rem',55000.00,12,4,'set','2026-11-30 12:07:52'),(25,'PRT-005','Kampas Rem Belakang Tromol','Sistem Rem',48000.00,4,5,'set','2026-11-30 12:07:52'),(26,'PRT-006','V-Belt & Roller Set CVT','Transmisi & CVT',165000.00,8,3,'set','2026-11-30 12:07:52'),(27,'PRT-007','Filter Udara Saringan Hawa','Filter & Mesin',45000.00,15,5,'pcs','2026-11-30 12:07:52'),(28,'PRT-008','Busi Iridium High Performance','Kelistrikan',95000.00,10,4,'pcs','2026-11-30 12:07:52'),(29,'PRT-009','Aki Kering MF 12V 5Ah','Kelistrikan',245000.00,6,3,'unit','2026-11-30 12:07:52'),(30,'PRT-010','Minyak Rem DOT 4 300ml','Sistem Rem',32000.00,14,5,'botol','2026-11-30 12:07:52');
/*!40000 ALTER TABLE `sparepart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi_pembelian_sparepart`
--

DROP TABLE IF EXISTS `transaksi_pembelian_sparepart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi_pembelian_sparepart` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_transaksi` varchar(20) NOT NULL,
  `user_id` int DEFAULT NULL,
  `nama_pemesan` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text,
  `metode` enum('dikirim','ambil') DEFAULT 'ambil',
  `metode_pembayaran` enum('transfer','cod','qris') DEFAULT 'cod',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('menunggu','diproses','dikirim','selesai','batal') DEFAULT 'menunggu',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `transaksi_pembelian_sparepart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi_pembelian_sparepart`
--

LOCK TABLES `transaksi_pembelian_sparepart` WRITE;
/*!40000 ALTER TABLE `transaksi_pembelian_sparepart` DISABLE KEYS */;
INSERT INTO `transaksi_pembelian_sparepart` VALUES (1,'BYS-DEMO0001',4,'Sinta Dewi','081311112223','Jl. Kenanga No. 5, Jakarta','dikirim','transfer',95000.00,'selesai','2026-11-30 11:59:44');
/*!40000 ALTER TABLE `transaksi_pembelian_sparepart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi_servis`
--

DROP TABLE IF EXISTS `transaksi_servis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi_servis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_transaksi` varchar(20) NOT NULL,
  `user_id` int NOT NULL,
  `kendaraan_id` int NOT NULL,
  `mekanik_id` int DEFAULT NULL,
  `tanggal_booking` date NOT NULL,
  `jam_booking` time NOT NULL,
  `keluhan` text,
  `status` enum('booking','proses','selesai','batal') DEFAULT 'booking',
  `total_biaya` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  KEY `user_id` (`user_id`),
  KEY `kendaraan_id` (`kendaraan_id`),
  KEY `mekanik_id` (`mekanik_id`),
  CONSTRAINT `transaksi_servis_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `transaksi_servis_ibfk_2` FOREIGN KEY (`kendaraan_id`) REFERENCES `kendaraan` (`id`),
  CONSTRAINT `transaksi_servis_ibfk_3` FOREIGN KEY (`mekanik_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi_servis`
--

LOCK TABLES `transaksi_servis` WRITE;
/*!40000 ALTER TABLE `transaksi_servis` DISABLE KEYS */;
INSERT INTO `transaksi_servis` VALUES (1,'SRV-DEMO0001',4,1,2,'2026-11-30','09:00:00','Oli perlu diganti, suara mesin agak kasar','selesai',170000.00,'2026-11-30 11:59:44','2026-11-30 11:59:44'),(2,'SRV-DEMO0002',4,2,NULL,'2026-12-01','13:00:00','Rem depan terasa blong saat hujan','booking',0.00,'2026-11-30 11:59:44','2026-11-30 11:59:44');
/*!40000 ALTER TABLE `transaksi_servis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('pelanggan','mekanik','admin') DEFAULT 'pelanggan',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_hp` (`no_hp`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator','admin','081200000001','Jl. Merdeka No. 45, Jakarta',NULL,'$2y$10$3Cy4WaNyIsXJ1DdOEfqNHuuMmOQ3YUJj8Q2btjOD.iu30Ey2nmvPe','admin','2026-11-30 11:59:44'),(2,'Budi Santoso','budi','081200000002',NULL,NULL,'mekanik123','mekanik','2026-11-30 11:59:44'),(3,'Andi Wijaya','andi','081200000003',NULL,NULL,'mekanik123','mekanik','2026-11-30 11:59:44'),(4,'Sinta Dewi',NULL,'081311112223','Jl. Kenanga No. 5, Jakarta',NULL,NULL,'pelanggan','2026-11-30 11:59:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-30 12:27:54
