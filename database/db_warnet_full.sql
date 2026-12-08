-- Database: `db_warnet` (Skema Ternormalisasi 3NF + Data Awal)
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `db_warnet` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_warnet`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `laporan_kendala`;
DROP TABLE IF EXISTS `detail_pesanan_makanan`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `transaksi_sesi`;
DROP TABLE IF EXISTS `menu_makanan`;
DROP TABLE IF EXISTS `komputer`;
DROP TABLE IF EXISTS `ruangan`;
DROP TABLE IF EXISTS `user`;
-- Bersihkan tabel redundan dari PDM versi awal bila ada
DROP TABLE IF EXISTS `riwayat_sesi`;
DROP TABLE IF EXISTS `no_member`;
DROP TABLE IF EXISTS `booking_member`;
DROP TABLE IF EXISTS `member`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `user` (
  `id_user` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ruangan` (
  `nama_ruangan` varchar(30) NOT NULL,
  `harga_per_jam` int(11) NOT NULL,
  PRIMARY KEY (`nama_ruangan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `komputer` (
  `no_pc` int(11) NOT NULL,
  `nama_ruangan` varchar(30) NOT NULL,
  `status` enum('digunakan','kosong') NOT NULL DEFAULT 'kosong',
  `kondisi` enum('baik','rusak') NOT NULL DEFAULT 'baik',
  PRIMARY KEY (`no_pc`),
  KEY `fk_komputer_ruangan` (`nama_ruangan`),
  CONSTRAINT `fk_komputer_ruangan` FOREIGN KEY (`nama_ruangan`) REFERENCES `ruangan` (`nama_ruangan`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `menu_makanan` (
  `id_makanan` varchar(10) NOT NULL,
  `nama_makanan` varchar(50) NOT NULL,
  `harga` int(11) NOT NULL,
  PRIMARY KEY (`id_makanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaksi_sesi` (
  `id_sesi` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `jenis_pemesanan` enum('booking','walk-in') NOT NULL,
  `tipe_pelanggan` enum('member','non-member') NOT NULL,
  `id_user` varchar(20) DEFAULT NULL,
  `nama_tamu` varchar(100) DEFAULT NULL,
  `no_pc` int(11) NOT NULL,
  `jam_mulai_main` datetime NOT NULL,
  `total_jam` decimal(5,2) NOT NULL,
  `tarif_per_jam` int(11) NOT NULL,
  `diskon_persen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status_sesi` enum('booking','aktif','selesai','dibatalkan') NOT NULL DEFAULT 'aktif',
  `waktu_selesai_aktual` datetime DEFAULT NULL,
  PRIMARY KEY (`id_sesi`),
  KEY `idx_sesi_jadwal` (`no_pc`, `status_sesi`, `jam_mulai_main`),
  KEY `fk_sesi_user` (`id_user`),
  CONSTRAINT `fk_sesi_komputer` FOREIGN KEY (`no_pc`) REFERENCES `komputer` (`no_pc`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sesi_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `jenis` enum('Billing PC','Makanan') NOT NULL,
  `id_sesi` int(10) unsigned DEFAULT NULL,
  `no_pc` int(11) DEFAULT NULL,
  `total_bayar` int(11) NOT NULL,
  `waktu_bayar` datetime NOT NULL DEFAULT current_timestamp(),
  `status_penyajian` enum('disiapkan','diantar','selesai') DEFAULT NULL,
  PRIMARY KEY (`id_pembayaran`),
  KEY `fk_pembayaran_sesi` (`id_sesi`),
  KEY `fk_pembayaran_komputer` (`no_pc`),
  CONSTRAINT `fk_pembayaran_komputer` FOREIGN KEY (`no_pc`) REFERENCES `komputer` (`no_pc`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_sesi` FOREIGN KEY (`id_sesi`) REFERENCES `transaksi_sesi` (`id_sesi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detail_pesanan_makanan` (
  `id_detail` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pembayaran` int(10) unsigned NOT NULL,
  `id_makanan` varchar(10) NOT NULL,
  `qty` int(10) unsigned NOT NULL,
  `harga_satuan` int(11) NOT NULL,
  PRIMARY KEY (`id_detail`),
  UNIQUE KEY `uq_detail_pembayaran_makanan` (`id_pembayaran`, `id_makanan`),
  KEY `fk_detail_makanan` (`id_makanan`),
  CONSTRAINT `fk_detail_pembayaran` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_makanan` FOREIGN KEY (`id_makanan`) REFERENCES `menu_makanan` (`id_makanan`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `laporan_kendala` (
  `id_laporan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_user` varchar(20) NOT NULL,
  `no_pc` int(11) NOT NULL,
  `kategori` enum('hardware','software') NOT NULL,
  `deskripsi` text NOT NULL,
  `status` enum('menunggu','diproses','selesai') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_laporan`),
  KEY `fk_kendala_user` (`id_user`),
  KEY `fk_kendala_komputer` (`no_pc`),
  CONSTRAINT `fk_kendala_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kendala_komputer` FOREIGN KEY (`no_pc`) REFERENCES `komputer` (`no_pc`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password demo di-hash bcrypt:
-- ADM01 => admin123, MBR01 => member123, MBR02 => member456, MBR03 => member789
INSERT INTO `user` (`id_user`, `nama`, `password`, `role`) VALUES
('ADM01', 'Admin Warnet', '$2y$12$QoWVvaMk4/y3/nuRUTtxGe3TIQbH/UCV7k2Xyoecwr0N8hLkCJHHe', 'admin'),
('MBR01', 'Teq Dusit Anggoro', '$2y$12$6STyqrpNCptz8CLjqUQOAOWRZoVfWKIrien86Le/cY/CLrohxwa3O', 'member'),
('MBR02', 'Mochammad Daffa Atha Richo', '$2y$12$q8EFLOQ2aaGnMT3ZOCWNy.pqTg6xt9XmEcp9EAN8l1vmiksIpHRey', 'member'),
('MBR03', 'Rizki Gunawan', '$2y$12$otGKSKvJugur4SMuXCUUb.Dk.QiJzM8mhiw19S/.VYcNi2ETn/kXO', 'member');

INSERT INTO `ruangan` (`nama_ruangan`, `harga_per_jam`) VALUES
('VIP', 10000),
('Non-VIP', 5000);

INSERT INTO `komputer` (`no_pc`, `nama_ruangan`, `status`, `kondisi`) VALUES
(1, 'VIP', 'kosong', 'baik'),
(2, 'VIP', 'kosong', 'baik'),
(3, 'Non-VIP', 'kosong', 'baik'),
(4, 'Non-VIP', 'kosong', 'baik'),
(5, 'Non-VIP', 'kosong', 'baik');

INSERT INTO `menu_makanan` (`id_makanan`, `nama_makanan`, `harga`) VALUES
('MK01', 'Indomie Goreng', 8000),
('MK02', 'Nasi Goreng', 12000),
('MK03', 'Es Teh', 3000),
('MK04', 'Kopi', 5000);

COMMIT;
